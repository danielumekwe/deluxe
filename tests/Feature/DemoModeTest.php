<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\DemoMode;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    private User $demoAdmin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.enabled' => true]);
        $this->demoAdmin = User::create(['name' => 'Ada', 'email' => 'admin@delix.test', 'password' => 'password', 'role' => Role::Admin, 'is_active' => true]);
        $this->owner = User::create(['name' => 'Owner', 'email' => 'me@mycompany.com', 'password' => 'password', 'role' => Role::Admin, 'is_active' => true]);
    }

    /** Signed in as a real login would be (session stamped with the current demo epoch). */
    private function as(User $user): static
    {
        return $this->actingAs($user)->withSession(['demo_epoch' => DemoMode::epoch()]);
    }

    public function test_demo_visitors_cannot_change_passwords_users_or_settings(): void
    {
        $this->as($this->demoAdmin)->from('/profile')
            ->put('/profile/password', ['current_password' => 'password', 'password' => 'hacked-pass-1', 'password_confirmation' => 'hacked-pass-1'])
            ->assertRedirect('/profile')->assertSessionHas('error');
        $this->assertTrue(password_verify('password', $this->demoAdmin->fresh()->password));

        $this->as($this->demoAdmin)->put('/admin/settings', ['company_name' => 'Hacked'])->assertSessionHas('error');
        $this->assertNotSame('Hacked', Setting::get('company_name'));

        $this->as($this->demoAdmin)->post('/admin/users', ['name' => 'X', 'email' => 'x@evil.com', 'role' => 'admin', 'password' => 'password123'])->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'x@evil.com']);

        $this->as($this->demoAdmin)->post('/admin/license/deactivate', ['confirm' => 'DEACTIVATE'])->assertSessionHas('error');
        $this->as($this->demoAdmin)->putJson('/admin/communication/sms', [])->assertForbidden();
    }

    public function test_demo_visitors_can_browse_and_run_operations(): void
    {
        $this->as($this->demoAdmin)->get('/admin/settings')->assertOk()->assertSee('Passwords, users and system settings are locked');
        $this->as($this->demoAdmin)->post('/admin/branches', ['name' => 'North', 'code' => 'NTH', 'is_active' => 1])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertDatabaseHas('branches', ['code' => 'NTH']);
    }

    public function test_the_owner_is_not_restricted_and_demo_mode_off_restricts_nobody(): void
    {
        $this->as($this->owner)->put('/admin/settings', [
            'company_name' => 'My Couriers', 'company_email' => 'hi@mycompany.com', 'currency_symbol' => '₦',
            'delivery_base_charge' => 5, 'delivery_included_kg' => 1, 'delivery_per_kg' => 1,
            'rider_commission_type' => 'flat', 'rider_commission_value' => 2, 'estimated_delivery_days' => 2,
        ])->assertSessionMissing('error');
        $this->assertSame('My Couriers', Setting::get('company_name'));
        $this->as($this->owner)->get('/admin/settings')->assertDontSee('Passwords, users and system settings are locked');

        config(['demo.enabled' => false]);
        $this->as($this->demoAdmin)->post('/admin/branches', ['name' => 'South', 'code' => 'STH'])->assertSessionMissing('error');
    }

    public function test_login_page_lists_demo_accounts_only_in_demo_mode(): void
    {
        $this->get('/login')->assertSee('merchant@delix.test');
        config(['demo.enabled' => false]);
        $this->get('/login')->assertDontSee('merchant@delix.test');
    }

    public function test_reset_refuses_unless_demo_mode_and_prepared(): void
    {
        config(['demo.enabled' => false]);
        $this->artisan('demo:reset --force')->assertFailed();
        config(['demo.enabled' => true]);
        $this->artisan('demo:reset --force')->assertFailed();
        $this->assertDatabaseHas('users', ['email' => 'me@mycompany.com']);
    }

    public function test_sessions_from_before_a_reset_are_signed_out(): void
    {
        $this->post('/login', ['email' => 'me@mycompany.com', 'password' => 'password'])->assertRedirect();
        $this->get('/admin/settings')->assertOk();

        Setting::set(['demo_reset_at' => 'after-reset']); // what demo:reset does

        $this->get('/admin/settings')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
