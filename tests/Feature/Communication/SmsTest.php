<?php

namespace Tests\Feature\Communication;

use App\Enums\Role;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Communication\Sms\Providers\CustomHttpProvider;
use App\Services\Communication\Sms\SmsManager;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@t.test', 'password' => 'password', 'role' => Role::Admin]);
    }

    private function useProvider(string $provider, array $settings, array $secrets = []): void
    {
        Setting::set(['sms_enabled' => '1', 'sms_provider' => $provider, ...$settings]);
        foreach ($secrets as $k => $v) {
            Setting::setSecret($k, $v);
        }
    }

    public static function phones(): array
    {
        return [
            'local nigerian' => ['0803 123 4567', '234', '+2348031234567'],
            'already international' => ['+234 803-123-4567', '234', '+2348031234567'],
            '00 prefix' => ['002348031234567', '234', '+2348031234567'],
            'country code without plus' => ['2348031234567', '234', '+2348031234567'],
            'other default' => ['07911 123456', '44', '+447911123456'],
            'us number' => ['+1 (555) 000-1234', '234', '+15550001234'],
            'letters' => ['0803abc4567', '234', null],
            'too short' => ['12345', '234', null],
            'empty' => ['', '234', null],
        ];
    }

    #[DataProvider('phones')]
    public function test_phone_numbers_are_normalised_to_e164(string $input, string $cc, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input, $cc));
    }

    public function test_termii_send_is_accepted_and_credentials_stay_out_of_logs(): void
    {
        Http::fake(['v3.api.termii.com/api/sms/send' => Http::response(['message_id' => '3017', 'message' => 'Successfully Sent', 'api_key' => 'TLsecret999'])]);
        $this->useProvider('termii', ['sms_termii_sender_id' => 'Delix'], ['sms_termii_api_key' => 'TLsecret999']);

        $result = app(SmsManager::class)->send('08031234567', 'Hello');

        $this->assertTrue($result->ok());
        $this->assertSame('accepted', $result->status);
        $this->assertSame('3017', $result->messageId);
        $this->assertStringNotContainsString('TLsecret999', $result->summary);
        Http::assertSent(fn (Request $r) => $r['to'] === '2348031234567' && $r['from'] === 'Delix' && $r['api_key'] === 'TLsecret999');
    }

    public function test_rate_limits_and_server_errors_are_retryable_but_auth_errors_are_not(): void
    {
        $this->useProvider('termii', ['sms_termii_sender_id' => 'Delix'], ['sms_termii_api_key' => 'key12345']);

        Http::fake(['*' => Http::sequence()->push(['message' => 'Too many'], 429)->push([], 503)->push(['message' => 'Invalid api key'], 401)]);
        $sms = app(SmsManager::class);

        $r = $sms->send('08031234567', 'x');
        $this->assertSame('failed', $r->status);
        $this->assertTrue($r->retryable);
        $this->assertStringContainsString('429', $r->summary);

        $this->assertTrue($sms->send('08031234567', 'x')->retryable);

        $r = $sms->send('08031234567', 'x');
        $this->assertSame('rejected', $r->status);
        $this->assertFalse($r->retryable);
    }

    public function test_timeouts_become_retryable_failures(): void
    {
        $this->useProvider('termii', ['sms_termii_sender_id' => 'Delix'], ['sms_termii_api_key' => 'key12345']);
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));

        $r = app(SmsManager::class)->send('08031234567', 'x');
        $this->assertSame('failed', $r->status);
        $this->assertTrue($r->retryable);
    }

    public function test_africas_talking_twilio_and_vonage_responses_are_parsed(): void
    {
        Http::fake([
            'api.africastalking.com/*' => Http::response(['SMSMessageData' => ['Message' => 'Sent to 1/1', 'Recipients' => [['statusCode' => 101, 'status' => 'Success', 'messageId' => 'ATXid_1']]]], 201),
            'api.twilio.com/*' => Http::response(['sid' => 'SM123', 'status' => 'queued'], 201),
            'rest.nexmo.com/*' => Http::response(['messages' => [['status' => '0', 'message-id' => 'VN-9']]]),
        ]);
        $sms = app(SmsManager::class);

        $this->useProvider('africastalking', ['sms_africastalking_username' => 'delix'], ['sms_africastalking_api_key' => 'atkey12345']);
        $this->assertSame('ATXid_1', $sms->send('08031234567', 'x')->messageId);

        $this->useProvider('twilio', ['sms_twilio_account_sid' => 'AC123', 'sms_twilio_from' => '+15005550006'], ['sms_twilio_auth_token' => 'tw-token-123']);
        $this->assertSame('SM123', $sms->send('08031234567', 'x')->messageId);

        $this->useProvider('vonage', ['sms_vonage_api_key' => 'vk', 'sms_vonage_sender_id' => 'Delix'], ['sms_vonage_api_secret' => 'vsecret123']);
        $this->assertSame('VN-9', $sms->send('08031234567', 'x')->messageId);
    }

    public function test_africas_talking_rejected_recipient_is_not_reported_as_accepted(): void
    {
        Http::fake(['*' => Http::response(['SMSMessageData' => ['Recipients' => [['statusCode' => 403, 'status' => 'InvalidPhoneNumber']]]], 201)]);
        $this->useProvider('africastalking', ['sms_africastalking_username' => 'delix'], ['sms_africastalking_api_key' => 'atkey12345']);

        $this->assertFalse(app(SmsManager::class)->send('08031234567', 'x')->ok());
    }

    public function test_custom_provider_maps_body_auth_and_response(): void
    {
        Http::fake(['93.184.215.14/*' => Http::response(['data' => ['status' => 'success', 'id' => 'c-77']])]);
        $this->useProvider('custom', [
            'sms_custom_endpoint' => 'https://93.184.215.14/v1/send', 'sms_custom_method' => 'POST', 'sms_custom_body_format' => 'json',
            'sms_custom_auth_type' => 'bearer', 'sms_custom_body' => '{"recipient": "{to_digits}", "text": "{message}", "from": "{sender}"}',
            'sms_custom_success_path' => 'data.status', 'sms_custom_success_value' => 'success,ok', 'sms_custom_message_id_path' => 'data.id',
            'sms_custom_sender_id' => 'Delix',
        ], ['sms_custom_api_key' => 'custom-token-1']);

        $r = app(SmsManager::class)->send('08031234567', 'Say "hi"'."\n".'there');

        $this->assertTrue($r->ok());
        $this->assertSame('c-77', $r->messageId);
        Http::assertSent(fn (Request $req) => $req->hasHeader('Authorization', 'Bearer custom-token-1')
            && $req['recipient'] === '2348031234567' && $req['text'] === "Say \"hi\"\nthere");
    }

    public function test_custom_body_template_escapes_values(): void
    {
        $payload = CustomHttpProvider::buildPayload(CustomHttpProvider::DEFAULT_BODY, '+234803', '","injected":"1', 'S');
        $this->assertSame('","injected":"1', $payload['message']);
        $this->assertArrayNotHasKey('injected', $payload);
    }

    public function test_custom_endpoint_blocks_internal_addresses(): void
    {
        foreach (['http://127.0.0.1/send', 'http://10.0.0.5/send', 'http://169.254.169.254/latest', 'http://localhost/send', 'ftp://93.184.215.14/x', 'https://93.184.215.14:22/x', 'https://user:pw@93.184.215.14/x'] as $url) {
            $this->useProvider('custom', ['sms_custom_endpoint' => $url, 'sms_custom_body' => CustomHttpProvider::DEFAULT_BODY]);
            $r = app(SmsManager::class)->send('08031234567', 'x');
            $this->assertSame('rejected', $r->status, $url);
        }
        Http::assertNothingSent();

        $this->actingAs($this->admin)->put('/admin/communication/sms', [
            'sms_enabled' => '1', 'sms_provider' => 'custom', 'sms_default_country_code' => '234', 'sms_timeout' => 15,
            'sms_custom_endpoint' => 'http://192.168.1.10/send', 'sms_custom_method' => 'POST', 'sms_custom_body_format' => 'json',
            'sms_custom_auth_type' => 'none', 'sms_custom_body' => CustomHttpProvider::DEFAULT_BODY,
        ])->assertSessionHasErrors('sms_custom_endpoint');
    }

    public function test_settings_save_encrypts_keys_and_requires_provider_fields(): void
    {
        $this->actingAs($this->admin)->put('/admin/communication/sms', [
            'sms_enabled' => '1', 'sms_provider' => 'termii', 'sms_default_country_code' => '+234', 'sms_timeout' => 15,
        ])->assertSessionHasErrors('sms_termii_sender_id');

        $this->actingAs($this->admin)->put('/admin/communication/sms', [
            'sms_enabled' => '1', 'sms_provider' => 'termii', 'sms_default_country_code' => '+234', 'sms_timeout' => 15, 'sms_termii_sender_id' => 'Delix',
        ])->assertSessionHasErrors('sms_termii_api_key');

        $this->actingAs($this->admin)->put('/admin/communication/sms', [
            'sms_enabled' => '1', 'sms_provider' => 'termii', 'sms_default_country_code' => '+234', 'sms_timeout' => 15,
            'sms_termii_sender_id' => 'Delix', 'sms_termii_api_key' => 'TLlivekey987', 'sms_termii_channel' => 'generic',
        ])->assertSessionHas('success');

        $this->assertSame('234', Setting::get('sms_default_country_code'));
        $this->assertStringNotContainsString('TLlivekey987', (string) DB::table('settings')->where('key', 'sms_termii_api_key')->value('value'));
        $this->assertTrue(SmsManager::enabled());
        $this->actingAs($this->admin)->get('/admin/communication/sms')->assertOk()->assertDontSee('TLlivekey987')
            ->assertSee('does not make it approved');
    }

    public function test_test_sms_logs_provider_response_and_never_claims_delivery(): void
    {
        Http::fake(['*' => Http::response(['message_id' => 'm-1', 'message' => 'Successfully Sent'])]);
        $this->useProvider('termii', ['sms_termii_sender_id' => 'Delix'], ['sms_termii_api_key' => 'key12345']);

        $this->actingAs($this->admin)->post('/admin/communication/sms/send-test', ['test_phone' => '08031234567'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'accepted') && str_contains($m, 'not the same as delivered'));

        $log = NotificationLog::sole();
        $this->assertSame('accepted', $log->status);
        $this->assertSame('m-1', $log->provider_message_id);
        $this->assertSame('+2348031234567', $log->recipient);

        $this->actingAs($this->admin)->post('/admin/communication/sms/send-test', ['test_phone' => 'call me'])->assertSessionHasErrors('test_phone');
    }

    public function test_connection_test_reports_balance(): void
    {
        Http::fake(['*/api/get-balance*' => Http::response(['balance' => 120.5, 'currency' => 'NGN'])]);
        $this->useProvider('termii', ['sms_termii_sender_id' => 'Delix'], ['sms_termii_api_key' => 'key12345']);

        $this->actingAs($this->admin)->post('/admin/communication/sms/test-connection')->assertSessionHas('success', fn ($m) => str_contains($m, '120.5'));
        $this->assertNotNull(Setting::get('sms_last_success_at'));
    }

    public function test_sms_segments(): void
    {
        $this->assertSame(1, SmsManager::segments(str_repeat('a', 160))['segments']);
        $this->assertSame(2, SmsManager::segments(str_repeat('a', 161))['segments']);
        $this->assertTrue(SmsManager::segments('Ẹ káàbọ̀')['unicode']);
        $this->assertSame(2, SmsManager::segments(str_repeat('ẹ', 71))['segments']);
    }
}
