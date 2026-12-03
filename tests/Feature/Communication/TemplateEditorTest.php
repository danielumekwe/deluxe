<?php

namespace Tests\Feature\Communication;

use App\Enums\Role;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@t.test', 'password' => 'password', 'role' => Role::Admin]);
    }

    private function save(array $data)
    {
        return $this->actingAs($this->admin)->put('/admin/communication/templates/delivered', [
            'recipients' => 'recipient', 'email_enabled' => '1', 'sms_enabled' => '1',
            'email_subject' => 'Delivered {{tracking_number}}', 'email_body' => '<p>Hi {{recipient_name}}</p>', 'sms_body' => 'Delivered {{tracking_number}}',
            ...$data,
        ]);
    }

    public function test_lists_every_event_with_channel_toggles(): void
    {
        $this->actingAs($this->admin)->get('/admin/communication/templates')->assertOk()
            ->assertSee('Arrived at origin facility')->assertSee('Departed origin facility')->assertSee('Delivery failed');
        $this->assertSame(12, NotificationTemplate::count());

        $this->actingAs($this->admin)->patch('/admin/communication/templates/picked_up/toggle', ['channel' => 'sms']);
        $this->assertTrue(NotificationTemplate::forEvent('picked_up')->sms_enabled);
        $this->actingAs($this->admin)->patch('/admin/communication/templates/picked_up/toggle', ['channel' => 'fax'])->assertSessionHasErrors('channel');
        // WhatsApp cannot be switched on before an approved template is mapped.
        $this->actingAs($this->admin)->patch('/admin/communication/templates/picked_up/toggle', ['channel' => 'whatsapp'])->assertSessionHas('error');
        $this->assertFalse(NotificationTemplate::forEvent('picked_up')->whatsapp_enabled);
    }

    public function test_unknown_variables_are_rejected(): void
    {
        $this->save(['sms_body' => 'Hi {{customer_name}} {{tracking_number}}'])->assertSessionHasErrors('sms_body');
        $this->save(['email_subject' => '{{ trackingnumber }}'])->assertSessionHasErrors('email_subject');
    }

    public function test_email_body_is_sanitised(): void
    {
        $this->save(['email_body' => '<p onclick="steal()">Hi {{recipient_name}}</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><a href="{{tracking_url}}">Track</a><img src=x onerror=alert(1)>'])
            ->assertSessionHas('success');

        $body = NotificationTemplate::forEvent('delivered')->email_body;
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('<img', $body);
        $this->assertStringContainsString('href="{{tracking_url}}"', $body);
    }

    public function test_preview_uses_sample_data_and_reports_unknown_variables(): void
    {
        $res = $this->actingAs($this->admin)->postJson('/admin/communication/templates/delivered/preview', [
            'email_subject' => 'Parcel {{tracking_number}}', 'email_body' => '<p>{{recipient_name}} {{oops}}</p>', 'sms_body' => '{{company_name}}: {{tracking_number}}',
        ])->assertOk();

        $this->assertSame('Parcel DLX-8F3K2Q', $res->json('subject'));
        $this->assertStringContainsString('Ada Okafor', $res->json('html'));
        $this->assertSame(['oops'], $res->json('unknown'));
        $this->assertSame(1, $res->json('segments.segments'));
    }

    public function test_restore_default(): void
    {
        $this->save(['sms_body' => 'Custom {{tracking_number}}']);
        $this->actingAs($this->admin)->post('/admin/communication/templates/delivered/restore')->assertRedirect();
        $this->assertSame(NotificationTemplate::defaults('delivered')['sms_body'], NotificationTemplate::forEvent('delivered')->sms_body);
    }
}
