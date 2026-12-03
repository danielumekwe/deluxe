<?php

namespace Tests\Feature\Communication;

use App\Enums\Role;
use App\Mail\TemplatedMail;
use App\Models\IntegrationAudit;
use App\Models\Setting;
use App\Models\User;
use App\Services\Communication\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@t.test', 'password' => 'password', 'role' => Role::Admin]);
    }

    private function save(array $overrides = [])
    {
        return $this->actingAs($this->admin)->put('/admin/communication/email', [
            'mail_enabled' => '1', 'mail_driver' => 'smtp', 'mail_host' => 'smtp.gmail.com', 'mail_port' => 465,
            'mail_encryption' => 'ssl', 'mail_username' => 'me@gmail.com', 'mail_password' => 'super-secret-pass',
            'mail_from_address' => 'noreply@delix.test', 'mail_from_name' => 'Delix', 'mail_reply_to' => '', 'mail_timeout' => 15,
            ...$overrides,
        ]);
    }

    public function test_password_is_encrypted_masked_and_never_rendered(): void
    {
        $this->save()->assertSessionHas('success');

        $raw = DB::table('settings')->where('key', 'mail_password')->value('value');
        $this->assertNotSame('super-secret-pass', $raw);
        $this->assertStringNotContainsString('super-secret-pass', $raw);
        $this->assertSame('super-secret-pass', Setting::secret('mail_password'));
        $this->assertNull(Setting::get('mail_password'));

        $page = $this->actingAs($this->admin)->get('/admin/communication/email')->assertOk();
        $page->assertDontSee('super-secret-pass')->assertSee('••••••••pass');

        // Audit stores field names only.
        $audit = IntegrationAudit::where('section', 'mail')->latest('id')->first();
        $this->assertContains('mail_password (replaced)', $audit->changes);
        $this->assertStringNotContainsString('super-secret-pass', json_encode($audit->changes));
    }

    public function test_blank_password_keeps_saved_value_and_clear_removes_it(): void
    {
        $this->save();
        $this->save(['mail_password' => '', 'mail_host' => 'smtp.zoho.com']);
        $this->assertSame('super-secret-pass', Setting::secret('mail_password'));
        $this->assertSame('smtp.zoho.com', Setting::get('mail_host'));

        $this->save(['mail_password' => '', 'clear_mail_password' => '1']);
        $this->assertNull(Setting::secret('mail_password'));
    }

    public function test_settings_are_applied_to_the_mailer_without_env_changes(): void
    {
        $this->save();
        MailSettings::apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, (int) config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('super-secret-pass', config('mail.mailers.smtp.password'));
        $this->assertSame('noreply@delix.test', config('mail.from.address'));
    }

    public function test_validation_rejects_bad_host_and_sender(): void
    {
        $this->save(['mail_host' => 'https://smtp.gmail.com:587', 'mail_from_address' => 'nope'])
            ->assertSessionHasErrors(['mail_host', 'mail_from_address']);
    }

    public function test_header_injection_is_rejected(): void
    {
        $this->save(['mail_from_name' => "Delix\r\nBcc: victim@example.com"])->assertSessionHasErrors('mail_from_name');
        $this->actingAs($this->admin)->put('/admin/communication/templates/delivered', [
            'recipients' => 'recipient', 'email_subject' => "Hi\nBcc: x@y.z", 'email_body' => '<p>x</p>', 'sms_body' => 'x',
        ])->assertSessionHasErrors('email_subject');
    }

    public function test_connection_test_uses_the_transport_and_records_the_result(): void
    {
        $this->save();
        $mock = Mockery::mock(MailSettings::class);
        $mock->shouldReceive('testConnection')->once()->andReturn(['ok' => true, 'message' => 'Connected and authenticated.']);
        $this->app->instance(MailSettings::class, $mock);

        $this->actingAs($this->admin)->post('/admin/communication/email/test-connection')->assertSessionHas('success', 'Connected and authenticated.');
        $this->assertSame('1', Setting::get('mail_last_test_ok'));
        $this->assertNotNull(Setting::get('mail_last_success_at'));
    }

    public function test_send_test_email(): void
    {
        Mail::fake();
        $this->save();
        $this->actingAs($this->admin)->post('/admin/communication/email/send-test', ['test_email' => 'ops@delix.test'])->assertSessionHas('success');
        Mail::assertSent(TemplatedMail::class, fn ($m) => $m->hasTo('ops@delix.test'));
    }

    public function test_only_admins_can_manage_integrations(): void
    {
        $staff = User::create(['name' => 'S', 'email' => 's@t.test', 'password' => 'password', 'role' => Role::BranchStaff]);
        foreach (['email', 'sms', 'whatsapp', 'chat', 'chat/settings', 'templates', 'logs'] as $page) {
            $this->actingAs($staff)->get("/admin/communication/{$page}")->assertForbidden();
        }
        $this->actingAs($staff)->put('/admin/communication/email', [])->assertForbidden();
    }
}
