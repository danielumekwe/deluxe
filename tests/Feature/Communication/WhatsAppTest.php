<?php

namespace Tests\Feature\Communication;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_uses_cleaned_number_and_encoded_message(): void
    {
        Setting::set(['whatsapp_enabled' => '1', 'whatsapp_number' => '0803 123-4567', 'whatsapp_country_code' => '234', 'whatsapp_message' => 'Hi & hello? 50% off #1']);

        $this->assertSame('https://wa.me/2348031234567?text=Hi%20%26%20hello%3F%2050%25%20off%20%231', WhatsApp::url());
        $this->assertTrue(WhatsApp::visible());
    }

    public function test_button_shows_on_public_pages_only_and_hides_when_disabled_or_invalid(): void
    {
        Setting::set(['whatsapp_enabled' => '1', 'whatsapp_number' => '+2348031234567', 'whatsapp_tooltip' => 'Chat with Delix']);
        $this->get('/')->assertOk()->assertSee('https://wa.me/2348031234567', false)->assertSee('target="_blank"', false)->assertSee('Chat with Delix');

        $admin = User::create(['name' => 'A', 'email' => 'a@t.test', 'password' => 'password', 'role' => Role::Admin]);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertDontSee('data-whatsapp-button', false);

        Setting::set(['whatsapp_number' => 'not a number']);
        $this->get('/about')->assertDontSee('data-whatsapp-button', false);

        Setting::set(['whatsapp_number' => '+2348031234567', 'whatsapp_enabled' => '0']);
        $this->get('/about')->assertDontSee('data-whatsapp-button', false);
    }

    public function test_settings_validate_and_store_international_number(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@t.test', 'password' => 'password', 'role' => Role::Admin]);
        $base = ['whatsapp_enabled' => '1', 'whatsapp_country_code' => '234', 'whatsapp_position' => 'bottom-left', 'whatsapp_message' => 'Hello'];

        $this->actingAs($admin)->put('/admin/communication/whatsapp', $base + ['whatsapp_number' => '12'])->assertSessionHasErrors('whatsapp_number');
        $this->actingAs($admin)->put('/admin/communication/whatsapp', $base + ['whatsapp_number' => ''])->assertSessionHasErrors('whatsapp_number');
        $this->actingAs($admin)->put('/admin/communication/whatsapp', $base + ['whatsapp_number' => '0803 123 4567'])->assertSessionHas('success');

        $this->assertSame('+2348031234567', Setting::get('whatsapp_number'));
        $this->get('/')->assertSee('left-5', false);
    }
}
