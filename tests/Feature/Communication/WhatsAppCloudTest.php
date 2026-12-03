<?php

namespace Tests\Feature\Communication;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsAppTemplate;
use App\Services\Communication\Notifications\NotificationDispatcher;
use App\Services\Communication\WhatsApp\WhatsAppCloud;
use App\Services\ParcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppCloudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ?\Closure $graph = null;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/*' => fn (Request $r) => $this->graph
            ? ($this->graph)($r)
            : Http::response(['messaging_product' => 'whatsapp', 'contacts' => [['wa_id' => '2348031234567']], 'messages' => [['id' => 'wamid.TEST1']]])]);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@t.test', 'password' => 'password', 'role' => Role::Admin]);
    }

    private function configure(): void
    {
        Setting::set(['whatsapp_api_enabled' => '1', 'whatsapp_api_phone_number_id' => '1234567890', 'whatsapp_api_business_account_id' => '9876543210']);
        Setting::setSecret('whatsapp_api_access_token', 'EAAGtoken123');
        Setting::setSecret('whatsapp_api_app_secret', 'appsecret123');
        Setting::setSecret('whatsapp_api_verify_token', 'verify-me-please');
    }

    private function template(array $attrs = []): WhatsAppTemplate
    {
        return WhatsAppTemplate::create(['name' => 'parcel_update', 'language' => 'en', 'status' => 'APPROVED',
            'body' => 'Hello {{1}}, parcel {{2}} is now {{3}}.', 'parameter_count' => 3, ...$attrs]);
    }

    public function test_settings_encrypt_and_mask_tokens(): void
    {
        $this->actingAs($this->admin)->put('/admin/communication/whatsapp/api', [
            'whatsapp_api_enabled' => '1', 'whatsapp_api_phone_number_id' => '1234567890', 'whatsapp_api_version' => 'v21.0',
            'whatsapp_api_access_token' => 'EAAGsecretTokenValue', 'whatsapp_api_app_secret' => 'abc123appsecret', 'whatsapp_api_verify_token' => 'my-verify-token-1',
        ])->assertSessionHas('success');

        $this->assertStringNotContainsString('EAAGsecretTokenValue', (string) DB::table('settings')->where('key', 'whatsapp_api_access_token')->value('value'));
        $this->assertSame('EAAGsecretTokenValue', Setting::secret('whatsapp_api_access_token'));
        $this->assertTrue(WhatsAppCloud::enabled());
        $this->actingAs($this->admin)->get('/admin/communication/whatsapp')->assertOk()
            ->assertDontSee('EAAGsecretTokenValue')->assertDontSee('abc123appsecret')->assertDontSee('my-verify-token-1')
            ->assertSee(route('webhooks.whatsapp'));
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin)->put('/admin/communication/whatsapp/api', [
            'whatsapp_api_enabled' => '1', 'whatsapp_api_phone_number_id' => '+234 803', 'whatsapp_api_version' => '21',
        ])->assertSessionHasErrors(['whatsapp_api_phone_number_id', 'whatsapp_api_version']);

        $this->actingAs($this->admin)->put('/admin/communication/whatsapp/api', [
            'whatsapp_api_enabled' => '1', 'whatsapp_api_phone_number_id' => '1234567890', 'whatsapp_api_version' => 'v21.0',
        ])->assertSessionHasErrors('whatsapp_api_access_token');
    }

    public function test_sends_approved_template_with_ordered_parameters(): void
    {
        $this->configure();
        $result = app(WhatsAppCloud::class)->sendTemplate('0803 123 4567', $this->template(), ['Ada', 'DLX-1', "Out for\ndelivery"]);

        $this->assertTrue($result->ok());
        $this->assertSame('wamid.TEST1', $result->messageId);
        Http::assertSent(function (Request $r) {
            return $r->url() === 'https://graph.facebook.com/v21.0/1234567890/messages'
                && $r->hasHeader('Authorization', 'Bearer EAAGtoken123')
                && $r['to'] === '2348031234567' && $r['type'] === 'template'
                && $r['template']['name'] === 'parcel_update' && $r['template']['language']['code'] === 'en'
                && array_column($r['template']['components'][0]['parameters'], 'text') === ['Ada', 'DLX-1', 'Out for delivery'];
        });
    }

    public function test_refuses_unapproved_or_mismatched_templates_without_calling_api(): void
    {
        $this->configure();
        $wa = app(WhatsAppCloud::class);
        $this->assertSame('rejected', $wa->sendTemplate('08031234567', $this->template(['status' => 'PENDING']), ['a', 'b', 'c'])->status);
        $this->assertSame('rejected', $wa->sendTemplate('08031234567', $this->template(['name' => 'other']), ['only one'])->status);
        $this->assertSame('rejected', $wa->sendTemplate('not-a-phone', $this->template(['name' => 'third']), ['a', 'b', 'c'])->status);
        Http::assertNothingSent();
    }

    public function test_errors_are_classified_and_token_is_never_echoed(): void
    {
        $this->configure();
        $tpl = $this->template();
        $wa = app(WhatsAppCloud::class);

        $this->graph = fn () => Http::response(['error' => ['message' => 'Rate limit hit', 'code' => 130429]], 400);
        $r = $wa->sendTemplate('08031234567', $tpl, ['a', 'b', 'c']);
        $this->assertSame('failed', $r->status);
        $this->assertTrue($r->retryable);

        $this->graph = fn () => Http::response(['error' => ['message' => 'Invalid OAuth access token EAAGtoken123', 'code' => 190]], 401);
        $r = $wa->sendTemplate('08031234567', $tpl, ['a', 'b', 'c']);
        $this->assertSame('rejected', $r->status);
        $this->assertStringNotContainsString('EAAGtoken123', $r->summary);

        $this->graph = fn () => Http::response(['error' => ['message' => 'Template name does not exist', 'code' => 132001]], 404);
        $this->assertFalse($wa->sendTemplate('08031234567', $tpl, ['a', 'b', 'c'])->retryable);
    }

    public function test_connection_test_and_template_sync(): void
    {
        $this->configure();
        $this->graph = fn (Request $r) => str_contains($r->url(), 'message_templates')
            ? Http::response(['data' => [
                ['name' => 'parcel_update', 'language' => 'en', 'status' => 'APPROVED', 'category' => 'UTILITY', 'components' => [['type' => 'BODY', 'text' => 'Hi {{1}}, parcel {{2}}']]],
                ['name' => 'promo', 'language' => 'en', 'status' => 'REJECTED', 'category' => 'MARKETING', 'components' => [['type' => 'BODY', 'text' => 'Sale']]],
                ['name' => 'with_image', 'language' => 'en', 'status' => 'APPROVED', 'components' => [['type' => 'HEADER', 'format' => 'IMAGE'], ['type' => 'BODY', 'text' => 'Hi']]],
            ]])
            : Http::response(['display_phone_number' => '+234 803 000 0000', 'verified_name' => 'Delix', 'quality_rating' => 'GREEN']);

        $this->actingAs($this->admin)->post('/admin/communication/whatsapp/api/test-connection')->assertSessionHas('success', fn ($m) => str_contains($m, 'Delix'));
        $this->assertNotNull(Setting::get('whatsapp_api_last_success_at'));

        $this->actingAs($this->admin)->post('/admin/communication/whatsapp/templates/sync')->assertSessionHas('success', 'Synced 3 template(s) from WhatsApp Manager.');
        $this->assertSame(2, WhatsAppTemplate::where('name', 'parcel_update')->value('parameter_count'));
        $this->assertFalse(WhatsAppTemplate::where('name', 'promo')->first()->usable());
        $this->assertNotNull(WhatsAppTemplate::where('name', 'with_image')->value('unsupported_reason'));
    }

    public function test_webhook_verification_handshake(): void
    {
        $this->configure();
        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=verify-me-please&hub.challenge=12345')->assertOk()->assertSeeText('12345');
        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')->assertForbidden();
    }

    private function postWebhook(array $payload, ?string $secret = 'appsecret123')
    {
        $body = json_encode($payload);
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($secret) {
            $headers['HTTP_X_HUB_SIGNATURE_256'] = 'sha256='.hash_hmac('sha256', $body, $secret);
        }

        return $this->call('POST', '/webhooks/whatsapp', [], [], [], $headers, $body);
    }

    private function statusPayload(string $id, string $status, array $extra = []): array
    {
        return ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
            'statuses' => [['id' => $id, 'status' => $status, 'timestamp' => '1764770000', 'recipient_id' => '2348031234567', ...$extra]],
        ]]]]]];
    }

    public function test_webhook_rejects_bad_or_missing_signatures(): void
    {
        $this->configure();
        $log = NotificationLog::create(['channel' => 'whatsapp', 'provider' => 'whatsapp', 'provider_message_id' => 'wamid.X', 'recipient' => '+2348031234567', 'status' => 'accepted', 'message' => '{}']);

        $this->postWebhook($this->statusPayload('wamid.X', 'delivered'), 'wrong-secret')->assertForbidden();
        $this->postWebhook($this->statusPayload('wamid.X', 'delivered'), null)->assertForbidden();
        $this->assertSame('accepted', $log->fresh()->status);

        Setting::setSecret('whatsapp_api_app_secret', null); // no secret configured: refuse everything
        $this->postWebhook($this->statusPayload('wamid.X', 'delivered'))->assertForbidden();
    }

    public function test_webhook_statuses_update_logs_forward_only(): void
    {
        $this->configure();
        $a = NotificationLog::create(['channel' => 'whatsapp', 'provider' => 'whatsapp', 'provider_message_id' => 'wamid.A', 'recipient' => '+2348031234567', 'status' => 'accepted', 'message' => '{}']);
        $b = NotificationLog::create(['channel' => 'whatsapp', 'provider' => 'whatsapp', 'provider_message_id' => 'wamid.B', 'recipient' => '+2348031234567', 'status' => 'accepted', 'message' => '{}']);

        $this->postWebhook($this->statusPayload('wamid.A', 'delivered'))->assertOk();
        $this->assertSame('delivered', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->delivered_at);

        // A late "failed" or "sent" never downgrades a confirmed delivery.
        $this->postWebhook($this->statusPayload('wamid.A', 'failed', ['errors' => [['code' => 131026, 'title' => 'Undeliverable']]]))->assertOk();
        $this->postWebhook($this->statusPayload('wamid.A', 'sent'))->assertOk();
        $this->assertSame('delivered', $a->fresh()->status);

        $this->postWebhook($this->statusPayload('wamid.B', 'failed', ['errors' => [['code' => 131026, 'title' => 'Message undeliverable']]]))->assertOk();
        $this->assertSame('failed', $b->fresh()->status);
        $this->assertStringContainsString('131026', $b->fresh()->error);
        $this->assertTrue($b->fresh()->canRetry() === false); // needs an event (not a test/legacy row) to be retried
    }

    public function test_parcel_events_send_mapped_whatsapp_template_once_and_retry(): void
    {
        $this->configure();
        $wa = $this->template();
        NotificationTemplate::forEvent('out_for_delivery')->update([
            'whatsapp_enabled' => true, 'whatsapp_template_id' => $wa->id,
            'whatsapp_parameters' => ['recipient_name', 'tracking_number', 'current_status'],
        ]);
        $branch = Branch::create(['name' => 'Lagos', 'code' => 'LAG']);
        $merchant = Merchant::create(['business_name' => 'Acme', 'contact_name' => 'S', 'branch_id' => $branch->id]);
        $rider = User::create(['name' => 'R', 'email' => 'r@t.test', 'password' => 'password', 'role' => Role::Rider, 'branch_id' => $branch->id]);
        $service = app(ParcelService::class);
        $parcel = $service->create($merchant, ['recipient_name' => 'Ada', 'recipient_phone' => '08031234567', 'recipient_address' => 'R', 'category' => 'package', 'weight' => 1]);
        $parcel->update(['status' => ParcelStatus::AtBranch, 'rider_id' => $rider->id]);

        $this->graph = fn () => Http::response(['error' => ['message' => 'Service unavailable', 'code' => 131000]], 503);
        $service->transition($parcel, ParcelStatus::OutForDelivery, $this->admin);

        $log = NotificationLog::where('channel', 'whatsapp')->sole(); // only the mapped event sends WhatsApp
        $this->assertSame('out_for_delivery', $log->event);
        $this->assertSame('failed', $log->status);
        $this->assertSame('Hello Ada, parcel '.$parcel->tracking_code.' is now Out for Delivery.', $log->displayMessage());
        $this->assertSame(ParcelStatus::OutForDelivery, $parcel->fresh()->status);

        $this->graph = null;
        $this->actingAs($this->admin)->post("/admin/communication/logs/{$log->id}/retry")->assertSessionHas('success');
        $this->assertSame('accepted', $log->fresh()->status);
        $this->assertSame('wamid.TEST1', $log->fresh()->provider_message_id);

        // Same event again: de-duplicated.
        app(NotificationDispatcher::class)->dispatch($parcel, 'out_for_delivery', $parcel->events()->latest('id')->first());
        $this->assertSame(1, NotificationLog::where('channel', 'whatsapp')->count());
    }

    public function test_template_mapping_validation(): void
    {
        $wa = $this->template();
        $pending = $this->template(['name' => 'pending_one', 'status' => 'PENDING']);
        $base = ['recipients' => 'recipient', 'email_subject' => 'S {{tracking_number}}', 'email_body' => '<p>B</p>', 'sms_body' => 'T', 'whatsapp_enabled' => '1'];

        $this->actingAs($this->admin)->put('/admin/communication/templates/delivered', $base)->assertSessionHasErrors('whatsapp_template_id');
        $this->actingAs($this->admin)->put('/admin/communication/templates/delivered', $base + ['whatsapp_template_id' => $pending->id, 'whatsapp_parameters' => ['a', 'b', 'c']])
            ->assertSessionHasErrors(['whatsapp_template_id', 'whatsapp_parameters.0']);
        $this->actingAs($this->admin)->put('/admin/communication/templates/delivered', $base + ['whatsapp_template_id' => $wa->id, 'whatsapp_parameters' => ['recipient_name']])
            ->assertSessionHasErrors('whatsapp_parameters');
        $this->actingAs($this->admin)->put('/admin/communication/templates/delivered', $base + ['whatsapp_template_id' => $wa->id, 'whatsapp_parameters' => ['recipient_name', 'tracking_number', 'current_status']])
            ->assertSessionHas('success');
        $this->assertNull(NotificationTemplate::forEvent('delivered')->whatsappProblem());
        $this->actingAs($this->admin)->get('/admin/communication/templates/delivered')->assertOk()->assertSee('does not edit or approve anything at WhatsApp');
    }

    public function test_manual_templates_are_not_marked_approved(): void
    {
        $this->actingAs($this->admin)->post('/admin/communication/whatsapp/templates', ['name' => 'parcel_status', 'language' => 'en_US', 'body' => 'Parcel {{1}}'])->assertSessionHas('success');
        $t = WhatsAppTemplate::sole();
        $this->assertSame('UNKNOWN', $t->status);
        $this->assertSame('Not verified (entered manually)', $t->statusLabel());
        $this->actingAs($this->admin)->post('/admin/communication/whatsapp/templates', ['name' => 'Bad Name', 'language' => 'english'])->assertSessionHasErrors(['name', 'language']);
    }

    public function test_only_admins_manage_whatsapp(): void
    {
        $staff = User::create(['name' => 'S', 'email' => 's@t.test', 'password' => 'password', 'role' => Role::BranchStaff]);
        $this->actingAs($staff)->put('/admin/communication/whatsapp/api', [])->assertForbidden();
        $this->actingAs($staff)->post('/admin/communication/whatsapp/templates/sync')->assertForbidden();
    }
}
