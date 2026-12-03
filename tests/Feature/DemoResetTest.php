<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use Tests\TestCase;

/** Runs migrate:fresh, so it can't use RefreshDatabase's wrapping transaction (in-memory DB, rebuilt per test). */
class DemoResetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
        config(['demo.enabled' => true]);
        User::create(['name' => 'Owner', 'email' => 'me@mycompany.com', 'password' => 'password', 'role' => Role::Admin, 'is_active' => true]);
    }

    public function test_reset_reloads_demo_data_and_keeps_license_settings_and_owner(): void
    {
        Setting::set(['license_token' => 'tok', 'license_installation_id' => 'iid-1', 'license_key' => 'DLX-AAAAA-BBBBB-CCCCC-DDDDD', 'company_name' => 'My Couriers']);
        Branch::create(['name' => 'Visitor junk', 'code' => 'JNK']);

        $this->artisan('demo:reset --init --force')->assertSuccessful();

        $this->assertDatabaseMissing('branches', ['code' => 'JNK']);
        $this->assertGreaterThan(0, Branch::count());
        $this->assertDatabaseHas('users', ['email' => 'merchant@delix.test']);
        $owner = User::where('email', 'me@mycompany.com')->first();
        $this->assertNotNull($owner);
        $this->assertTrue(password_verify('password', $owner->password));
        $this->assertSame('tok', Setting::get('license_token'));
        $this->assertSame('DLX-AAAAA-BBBBB-CCCCC-DDDDD', Setting::secret('license_key'));
        $this->assertSame('My Couriers', Setting::get('company_name'));

        // Later nightly runs need no --init.
        $this->artisan('demo:reset --force')->assertSuccessful();
    }
}
