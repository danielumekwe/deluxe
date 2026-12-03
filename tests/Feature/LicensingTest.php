<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Licensing\LicenseAuthority;
use App\Licensing\Licensing;
use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use App\Support\ChatAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** License enforcement as it runs in a release build (no local-host exemption). */
class LicensingTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER = 'https://licenses.vendor.example';

    private const IID = '0b9d6a1e-6f4f-4f55-9d3c-6a1a3c1f2e11';

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $pair = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($pair);
        $this->app->instance(LicenseAuthority::class, new LicenseAuthority(self::SERVER, base64_encode(sodium_crypto_sign_publickey($pair)), true));
        Licensing::reset();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Licensing::reset();
        parent::tearDown();
    }

    private function token(array $overrides = [], ?string $secret = null): string
    {
        $payload = array_merge([
            'v' => 1, 'lid' => 1, 'key_hint' => '…-7KQ2M', 'client' => 'Acme Couriers', 'domain' => 'acme.com', 'iid' => self::IID,
            'status' => 'active', 'plan' => 'standard', 'max_users' => null, 'max_branches' => null, 'features' => ['sms', 'whatsapp', 'live_chat'],
            'expires_at' => null, 'support_until' => null, 'issued_at' => now()->toIso8601String(), 'valid_until' => now()->addDays(14)->toIso8601String(),
        ], $overrides);
        $body = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');

        return $body.'.'.rtrim(strtr(base64_encode(sodium_crypto_sign_detached($body, $secret ?? $this->secret)), '+/', '-_'), '=');
    }

    private function licensed(array $overrides = []): void
    {
        Setting::set(['license_installation_id' => self::IID, 'license_key' => 'DLX-AAAAA-BBBBB-CCCCC-7KQ2M', 'license_token' => $this->token($overrides), 'license_last_check_at' => now()->toIso8601String()]);
        Licensing::reset();
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@acme.com', 'password' => 'password', 'role' => Role::Admin, 'is_active' => true]);
    }

    public function test_an_unactivated_copy_sends_every_page_to_install_even_on_localhost(): void
    {
        $this->get('http://acme.com/')->assertRedirect(route('install'));
        $this->get('http://acme.com/login')->assertRedirect(route('install'));
        $this->get('http://localhost/track')->assertRedirect(route('install'));
        $this->get('http://acme.com/install')->assertOk()->assertSee('Activate Delix')->assertSee('acme.com');
    }

    public function test_activation_locks_the_install_to_the_domain_then_creates_the_admin(): void
    {
        Http::fake(function (HttpRequest $request) {
            $iid = $request['installation_id'];

            return Http::response(['ok' => true, 'status' => 'active', 'token' => $this->token(['iid' => $iid])]);
        });

        $this->post('http://www.acme.com/install/activate', ['license_key' => ' dlx-aaaaa-bbbbb-ccccc-7kq2m '])
            ->assertRedirect(route('install'))->assertSessionHas('success');

        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::SERVER.'/api/v1/activate'
            && $r['domain'] === 'acme.com' && $r['license_key'] === 'DLX-AAAAA-BBBBB-CCCCC-7KQ2M');
        $this->assertSame('DLX-AAAAA-BBBBB-CCCCC-7KQ2M', Setting::secret('license_key'));
        $this->assertStringNotContainsString('7KQ2M', (string) \DB::table('settings')->where('key', 'license_key')->value('value'));

        $this->get('http://acme.com/install')->assertOk()->assertSee('Create the administrator');
        $this->post('http://acme.com/install/admin', ['company_name' => 'Acme Couriers', 'name' => 'Ada', 'email' => 'ada@acme.com', 'password' => 'a-strong-password', 'password_confirmation' => 'a-strong-password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('Acme Couriers', Setting::get('company_name'));

        // Installed: the wizard is closed and a second admin cannot be created through it.
        $this->get('http://acme.com/install')->assertRedirect(route('dashboard'));
        $this->post('http://acme.com/install/admin', ['company_name' => 'X', 'name' => 'X', 'email' => 'x@x.com', 'password' => 'a-strong-password', 'password_confirmation' => 'a-strong-password'])->assertForbidden();
    }

    public function test_server_refusal_is_shown_and_nothing_is_stored(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'code' => 'activation_limit', 'message' => 'This installation code is already in use on other.com.'], 403)]);

        $this->from('http://acme.com/install')->post('http://acme.com/install/activate', ['license_key' => 'DLX-AAAAA-BBBBB-CCCCC-7KQ2M'])
            ->assertSessionHas('error', 'This installation code is already in use on other.com.');
        $this->assertNull(Setting::secret('license_key'));
        $this->get('http://acme.com/')->assertRedirect(route('install'));
    }

    public function test_a_token_for_another_domain_from_the_server_is_rejected(): void
    {
        Http::fake(fn (HttpRequest $r) => Http::response(['ok' => true, 'token' => $this->token(['domain' => 'other.com', 'iid' => $r['installation_id']])]));

        $this->from('http://acme.com/install')->post('http://acme.com/install/activate', ['license_key' => 'DLX-AAAAA-BBBBB-CCCCC-7KQ2M'])->assertSessionHas('error');
        $this->assertEmpty(Setting::get('license_token'));
    }

    public function test_a_copied_site_on_another_domain_stops_working(): void
    {
        $this->licensed();
        $this->get('http://acme.com/')->assertOk();

        $this->get('http://reseller.com/')->assertRedirect(route('install'));
        $this->get('http://reseller.com/install')->assertSee('licensed for acme.com, not reseller.com');
    }

    public function test_edited_or_forged_tokens_are_rejected(): void
    {
        $this->licensed(['max_users' => 3]);
        [$body, $sig] = explode('.', Setting::get('license_token'));
        $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);
        $payload['max_users'] = null;
        $payload['expires_at'] = null;
        Setting::set(['license_token' => rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=').'.'.$sig]);
        Licensing::reset();
        $this->get('http://acme.com/')->assertRedirect(route('install'));

        // Signed by someone else's key (e.g. a keygen): also rejected.
        Setting::set(['license_token' => $this->token([], sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair()))]);
        Licensing::reset();
        $this->get('http://acme.com/')->assertRedirect(route('install'));

        // A different installation's token pasted into this database.
        Setting::set(['license_token' => $this->token(['iid' => '11111111-2222-4333-8444-555555555555'])]);
        Licensing::reset();
        $this->get('http://acme.com/')->assertRedirect(route('install'));
    }

    public function test_revoked_and_suspended_licenses_lock_the_site_without_deleting_data(): void
    {
        $branch = Branch::create(['name' => 'Central', 'code' => 'CEN']);
        foreach (['revoked' => 'revoked', 'suspended' => 'suspended'] as $status => $word) {
            $this->licensed(['status' => $status]);
            $this->get('http://acme.com/dashboard')->assertRedirect(route('install'));
            $this->get('http://acme.com/install')->assertSee('This site is locked')->assertSee($word);
        }
        $this->assertModelExists($branch);
    }

    public function test_expired_license_is_read_only(): void
    {
        $admin = $this->admin();
        $this->licensed(['expires_at' => now()->subDay()->toIso8601String()]);

        $this->actingAs($admin)->get('http://acme.com/admin/branches')->assertOk()->assertSee('Read-only mode');
        $this->actingAs($admin)->from('http://acme.com/admin/branches/create')
            ->post('http://acme.com/admin/branches', ['name' => 'North', 'code' => 'NTH', 'is_active' => 1])
            ->assertRedirect('http://acme.com/admin/branches/create')->assertSessionHas('error');
        $this->assertSame(0, Branch::count());

        // Logging out and checking the license still work.
        Http::fake(['*' => Http::response(['ok' => true, 'token' => $this->token()])]);
        $this->actingAs($admin)->post('http://acme.com/admin/license/check')->assertSessionHas('success');
        $this->actingAs($admin)->post('http://acme.com/admin/branches', ['name' => 'North', 'code' => 'NTH', 'is_active' => 1]);
        $this->assertSame(1, Branch::count());
    }

    public function test_missed_check_ins_give_a_grace_period_then_read_only(): void
    {
        $admin = $this->admin();
        $this->licensed(['valid_until' => now()->subDays(2)->toIso8601String()]);
        Setting::set(['license_last_attempt_at' => now()->toIso8601String()]); // don't trigger the fallback check
        $this->actingAs($admin)->get('http://acme.com/admin/branches')->assertOk()->assertSee('License check overdue');
        $this->assertSame('grace', Licensing::current()->state('acme.com')->status);

        $this->licensed(['valid_until' => now()->subDays(8)->toIso8601String()]);
        Setting::set(['license_last_attempt_at' => now()->toIso8601String()]);
        $this->assertSame('offline', Licensing::current()->state('acme.com')->status);
        $this->actingAs($admin)->post('http://acme.com/admin/branches', ['name' => 'North', 'code' => 'NTH'])->assertSessionHas('error');
    }

    public function test_check_in_sends_counts_only_and_applies_the_new_status(): void
    {
        $this->licensed();
        $this->admin();
        Http::fake(['*' => Http::response(['ok' => true, 'token' => $this->token(['status' => 'suspended'])])]);

        $this->artisan('license:check --force')->assertSuccessful();

        Http::assertSent(function (HttpRequest $r) {
            return $r->url() === self::SERVER.'/api/v1/check' && $r['domain'] === 'acme.com' && $r['installation_id'] === self::IID && $r['build'] === 'DEV'
                && $r['stats']['staff_users'] === 1 && ! str_contains(json_encode($r->data()), 'admin@acme.com');
        });
        $this->assertSame('locked', Licensing::current()->state('acme.com')->status);
    }

    public function test_an_unreachable_server_keeps_the_current_license(): void
    {
        $this->licensed();
        Http::fake(['*' => fn () => throw new ConnectionException('timed out')]);

        $this->artisan('license:check --force')->assertSuccessful();

        $this->assertSame('active', Licensing::current()->state('acme.com')->status);
        $this->assertStringContainsString('Could not connect', Setting::get('license_last_error'));
        $this->assertFalse(Licensing::current()->checkDue()); // waits 6h before retrying
    }

    public function test_plan_limits_on_staff_accounts_and_branches(): void
    {
        $admin = $this->admin();
        $branch = Branch::create(['name' => 'Central', 'code' => 'CEN']);
        $this->licensed(['max_users' => 2, 'max_branches' => 1]);

        $rider = ['name' => 'Rider', 'email' => 'r1@acme.com', 'role' => 'rider', 'branch_id' => $branch->id, 'password' => 'password123', 'is_active' => 1];
        $this->actingAs($admin)->post('http://acme.com/admin/users', $rider)->assertRedirect(route('admin.users.index'));
        $this->actingAs($admin)->post('http://acme.com/admin/users', ['email' => 'r2@acme.com'] + $rider)->assertSessionHas('error');
        $this->assertSame(2, User::count());

        $this->actingAs($admin)->post('http://acme.com/admin/branches', ['name' => 'North', 'code' => 'NTH'])->assertSessionHas('error');
        $this->assertSame(1, Branch::count());
        $this->actingAs($admin)->get('http://acme.com/admin/license')->assertOk()->assertSee('2 of 2')->assertSee('1 of 1');
    }

    public function test_features_follow_the_license(): void
    {
        Setting::set(['chat_enabled' => '1']);
        $this->app->instance('request', Request::create('http://acme.com/'));
        $this->licensed(['features' => ['sms']]);
        $this->assertTrue(Licensing::current()->allows('sms'));
        $this->assertFalse(Licensing::current()->allows('whatsapp'));
        $this->assertFalse(ChatAvailability::enabled());

        $this->licensed(['features' => ['live_chat']]);
        $this->assertTrue(ChatAvailability::enabled());
    }

    public function test_admin_can_deactivate_to_move_domains(): void
    {
        $admin = $this->admin();
        $this->licensed();
        Http::fake(['*' => Http::response(['ok' => true])]);

        $this->actingAs($admin)->get('http://acme.com/admin/license')->assertOk()->assertSee('Acme Couriers')->assertDontSee('DLX-AAAAA-BBBBB');
        $this->actingAs($admin)->post('http://acme.com/admin/license/deactivate', ['confirm' => 'nope'])->assertSessionHasErrors('confirm');
        $this->actingAs($admin)->post('http://acme.com/admin/license/deactivate', ['confirm' => 'DEACTIVATE'])->assertRedirect(route('install'));

        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::SERVER.'/api/v1/deactivate' && $r['installation_id'] === self::IID);
        $this->assertNull(Setting::secret('license_key'));
        $this->get('http://acme.com/')->assertRedirect(route('install'));
    }

    public function test_source_tree_needs_no_license_on_local_dev_hosts(): void
    {
        $this->app->forgetInstance(LicenseAuthority::class);
        $this->app->offsetUnset(LicenseAuthority::class);
        Licensing::reset();

        $this->get('http://localhost/')->assertOk();
        $this->get('http://delix.test/track')->assertOk();
        $this->get('http://acme.com/')->assertRedirect(route('install'));
    }
}
