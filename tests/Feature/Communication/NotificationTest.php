<?php

namespace Tests\Feature\Communication;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Jobs\SendCommunication;
use App\Mail\TemplatedMail;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Parcel;
use App\Models\User;
use App\Services\Communication\Notifications\NotificationDispatcher;
use App\Services\ParcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\ConfiguresMessaging;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use ConfiguresMessaging, RefreshDatabase;

    private User $admin;

    private User $rider;

    private Merchant $merchant;

    private ParcelService $parcels;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableMessaging();
        $branch = Branch::create(['name' => 'Lagos Hub', 'code' => 'LAG']);
        $this->merchant = Merchant::create(['business_name' => 'Acme Stores', 'contact_name' => 'Sam', 'email' => 'acme@test.test', 'phone' => '08020000000', 'branch_id' => $branch->id]);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@t.test', 'password' => 'password', 'role' => Role::Admin]);
        $this->rider = User::create(['name' => 'Rider', 'email' => 'r@t.test', 'password' => 'password', 'role' => Role::Rider, 'branch_id' => $branch->id]);
        $this->parcels = app(ParcelService::class);
    }

    private function parcel(): Parcel
    {
        return $this->parcels->create($this->merchant, [
            'recipient_name' => 'Ada <Okafor>', 'recipient_phone' => '08031234567', 'recipient_email' => 'ada@test.test',
            'recipient_address' => '1 Road', 'recipient_city' => 'Abuja', 'category' => 'package', 'weight' => 1, 'description' => 'Shoes',
        ], $this->admin);
    }

    public function test_creation_sends_registered_to_sender_and_tracking_number_to_receiver(): void
    {
        $parcel = $this->parcel();

        $this->assertSame(['acme@test.test'], NotificationLog::where('event', 'parcel_registered')->pluck('recipient')->all());
        $tracking = NotificationLog::where('event', 'tracking_generated')->get();
        $this->assertEqualsCanonicalizing(['ada@test.test', '+2348031234567'], $tracking->pluck('recipient')->all());
        $this->assertTrue($tracking->every(fn ($l) => $l->status === 'accepted' && $l->attempts === 1 && $l->sent_at));

        $sms = $tracking->firstWhere('channel', 'sms');
        $this->assertSame('tm-123', $sms->provider_message_id);
        $this->assertStringContainsString($parcel->tracking_code, $sms->message);
        $this->assertStringContainsString(route('track.show', $parcel->tracking_code), $sms->message);

        // HTML email escapes parcel data.
        $email = $tracking->firstWhere('channel', 'email');
        $this->assertStringContainsString('Ada &lt;Okafor&gt;', $email->message);
        Mail::assertSent(TemplatedMail::class, fn ($m) => $m->hasTo('ada@test.test') && str_contains($m->mailSubject, $parcel->tracking_code));
    }

    public function test_status_flow_maps_to_facility_events(): void
    {
        $parcel = $this->parcel();
        foreach ([ParcelStatus::PickedUp, ParcelStatus::AtBranch, ParcelStatus::InTransit, ParcelStatus::AtBranch, ParcelStatus::InTransit] as $status) {
            $this->parcels->transition($parcel, $status, $this->admin);
        }
        $parcel->update(['rider_id' => $this->rider->id]);
        $this->parcels->transition($parcel, ParcelStatus::OutForDelivery, $this->admin);
        $this->parcels->transition($parcel, ParcelStatus::Delivered, $this->admin);

        $events = NotificationLog::where('channel', 'email')->where('recipient', 'ada@test.test')->orderBy('id')->pluck('event')->all();
        $this->assertSame(['tracking_generated', 'picked_up', 'arrived_origin_facility', 'departed_origin_facility',
            'arrived_destination_facility', 'in_transit', 'out_for_delivery', 'delivered'], $events);
    }

    public function test_failed_and_returned_events(): void
    {
        $parcel = $this->parcel();
        $parcel->update(['status' => ParcelStatus::OutForDelivery, 'rider_id' => $this->rider->id]);
        $this->parcels->transition($parcel, ParcelStatus::FailedDelivery, $this->admin);
        $this->parcels->transition($parcel, ParcelStatus::Returned, $this->admin);

        $this->assertTrue(NotificationLog::where('event', 'delivery_failed')->where('recipient', '+2348031234567')->exists());
        $this->assertTrue(NotificationLog::where('event', 'returned')->where('recipient', 'acme@test.test')->exists());
    }

    public function test_the_same_event_is_never_sent_twice(): void
    {
        $parcel = $this->parcel();
        $event = $parcel->events()->first();
        $before = NotificationLog::count();

        app(NotificationDispatcher::class)->dispatch($parcel, 'tracking_generated', $event);
        app(NotificationDispatcher::class)->dispatch($parcel, 'tracking_generated', $event);

        $this->assertSame($before, NotificationLog::count());
        Http::assertSentCount(1);
    }

    public function test_messages_are_queued_not_sent_inline(): void
    {
        Queue::fake();
        $this->parcel();

        $this->assertTrue(NotificationLog::where('event', 'tracking_generated')->get()->every(fn ($l) => $l->status === 'queued' && $l->attempts === 0));
        Queue::assertPushed(SendCommunication::class, 3);
        Http::assertNothingSent();
    }

    public function test_provider_outage_does_not_block_status_updates_and_can_be_retried(): void
    {
        $this->termiiReply = fn () => throw new ConnectionException('timed out');
        $parcel = $this->parcel();

        $this->assertSame(ParcelStatus::Pending, $parcel->fresh()->status);
        $log = NotificationLog::where('channel', 'sms')->sole();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('timeout', $log->error);
        $this->assertTrue($log->canRetry());

        $this->termiiReply = fn () => Http::response(['message_id' => 'retry-1', 'message' => 'Successfully Sent']);
        $this->actingAs($this->admin)->post("/admin/communication/logs/{$log->id}/retry")->assertSessionHas('success');

        $log->refresh();
        $this->assertSame('accepted', $log->status);
        $this->assertSame(2, $log->attempts);
        $this->assertSame('retry-1', $log->provider_message_id);
        $this->assertNotSame('delivered', $log->status);
    }

    public function test_bulk_retry_respects_filters(): void
    {
        $this->termiiReply = fn () => Http::response(['message' => 'Invalid sender'], 400);
        $this->parcel();
        $this->assertSame('rejected', NotificationLog::where('channel', 'sms')->sole()->status);

        $this->termiiReply = fn () => Http::response(['message_id' => 'ok-2']);
        $this->actingAs($this->admin)->post('/admin/communication/logs/retry?channel=email')->assertSessionHas('success', '0 notification(s) queued for another attempt.');
        $this->actingAs($this->admin)->post('/admin/communication/logs/retry?channel=sms')->assertSessionHas('success', '1 notification(s) queued for another attempt.');
        $this->assertSame('accepted', NotificationLog::where('channel', 'sms')->sole()->status);
    }

    public function test_invalid_phone_is_logged_as_rejected_without_calling_provider(): void
    {
        $parcel = $this->parcels->create($this->merchant, ['recipient_name' => 'X', 'recipient_phone' => 'n/a', 'recipient_address' => 'R', 'category' => 'package', 'weight' => 1]);

        $this->assertSame('rejected', NotificationLog::where('parcel_id', $parcel->id)->where('channel', 'sms')->sole()->status);
        Http::assertNothingSent();
    }

    public function test_disabled_template_channel_sends_nothing(): void
    {
        NotificationTemplate::forEvent('tracking_generated')->update(['email_enabled' => false, 'sms_enabled' => false]);
        $this->parcel();
        $this->assertFalse(NotificationLog::where('event', 'tracking_generated')->exists());
    }

    public function test_logs_page_filters_and_shows_accepted_not_delivered(): void
    {
        $this->parcel();
        $this->actingAs($this->admin)->get('/admin/communication/logs?channel=sms')->assertOk()
            ->assertSee('+2348031234567')->assertDontSee('ada@test.test')->assertSee('Accepted')->assertSee('not proof of delivery');
        $this->actingAs($this->admin)->get('/admin/communication/logs?status=failed')->assertOk()->assertDontSee('+2348031234567');
        $this->actingAs($this->admin)->get('/admin/communication/logs?recipient=ada')->assertOk()->assertSee('ada@test.test');

        $log = NotificationLog::where('channel', 'email')->first();
        $this->actingAs($this->admin)->get("/admin/communication/logs/{$log->id}")->assertOk()->assertSee('Final delivery is not confirmed');
    }

    public function test_old_notifications_url_redirects_to_logs(): void
    {
        $this->actingAs($this->admin)->get('/admin/notifications')->assertRedirect('/admin/communication/logs');
    }
}
