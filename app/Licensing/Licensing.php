<?php

namespace App\Licensing;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Parcel;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PDOException;
use Throwable;

/**
 * License checks for this installation.
 *
 * A signed token from the vendor's License Manager says which domain and installation this
 * copy is licensed for, its plan limits, features and status. It is verified with the vendor's
 * public key on every request, so editing the database cannot forge or extend a license.
 * The token must be refreshed by a check-in (daily); after VALID_UNTIL + GRACE_DAYS without
 * one the site becomes read-only until it can reach the License Manager again.
 */
class Licensing
{
    public const VERSION = '1.0.0';

    /** Set per buyer by scripts/build-release.sh (BUILD_ID). Reported with each check-in. */
    public const BUILD = 'DEV';

    public const GRACE_DAYS = 7;

    /** Minimum hours between automatic check-ins (scheduler or page-load fallback). */
    public const CHECK_EVERY_HOURS = 20;

    public const RETRY_AFTER_HOURS = 6;

    private const MERCHANT_ROLES = [Role::Merchant, Role::MerchantStaff];

    private static ?self $instance = null;

    private array $memo = [];

    public function __construct(private readonly LicenseAuthority $authority) {}

    public static function current(): self
    {
        return self::$instance ??= new self(LicenseAuthority::resolve());
    }

    /** Drop cached state (after activation, or between tests). */
    public static function reset(): void
    {
        self::$instance = null;
    }

    public function authority(): LicenseAuthority
    {
        return $this->authority;
    }

    // ------------------------------------------------------------------ state

    public function state(?string $host = null): LicenseState
    {
        $host = static::normalizeHost($host ?? static::currentHost());

        try {
            $token = Setting::get('license_token');
            $iid = Setting::get('license_installation_id');
        } catch (QueryException|PDOException) {
            return new LicenseState('no_database', 'The database is not set up yet.');
        }

        return $this->memo[$host."\n".$token] ??= $this->evaluate($host, $token, $iid);
    }

    private function evaluate(string $host, ?string $token, ?string $iid): LicenseState
    {
        $exemptHost = ! $this->authority->release && static::isLocalHost($host);
        $payload = $token ? $this->verify($token) : null;

        if (! $payload || ($payload['domain'] ?? null) !== $host || ($payload['iid'] ?? null) !== $iid) {
            if ($exemptHost) {
                return new LicenseState('exempt', 'Development copy: no license needed on '.$host.'.');
            }
            if ($payload && ($payload['domain'] ?? null) !== $host) {
                return new LicenseState('unlicensed', "This copy is licensed for {$payload['domain']}, not {$host}. Enter an installation code for this domain.");
            }

            return new LicenseState('unlicensed', $token ? 'The saved license could not be verified. Enter your installation code again.' : 'Enter the installation code you received with your purchase.');
        }

        $status = $payload['status'] ?? 'revoked';
        if (in_array($status, ['revoked', 'suspended', 'deactivated'], true)) {
            $why = match ($status) {
                'suspended' => 'This license is suspended. Contact your vendor to restore access.',
                'deactivated' => 'This installation was deactivated. Enter the installation code to activate it again.',
                default => 'This license has been revoked. Contact your vendor.',
            };

            return new LicenseState('locked', $why, $payload);
        }

        $expires = isset($payload['expires_at']) ? CarbonImmutable::parse($payload['expires_at']) : null;
        if ($status === 'expired' || ($expires && $expires->isPast())) {
            return new LicenseState('expired', 'Your license expired'.($expires ? ' on '.$expires->toFormattedDateString() : '').'. The system is read-only until it is renewed.', $payload);
        }

        $validUntil = CarbonImmutable::parse($payload['valid_until']);
        if ($validUntil->isFuture()) {
            return new LicenseState('active', '', $payload);
        }
        $lockAt = $validUntil->addDays(self::GRACE_DAYS);
        if ($lockAt->isFuture()) {
            return new LicenseState('grace', 'This site could not reach the license server recently. It keeps working until '.$lockAt->toDayDateTimeString().'; check that outgoing connections are allowed.', $payload);
        }

        return new LicenseState('offline', 'This site has not been able to verify its license since '.$validUntil->toFormattedDateString().'. It is read-only until the license server can be reached.', $payload);
    }

    /** Returns the payload if the token carries a valid vendor signature. */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        $key = base64_decode($this->authority->publicKey, true);
        $sig = static::b64decode($parts[1]);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || $sig === null || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }

        try {
            if (! sodium_crypto_sign_verify_detached($sig, $parts[0], $key)) {
                return null;
            }
        } catch (Throwable) {
            return null;
        }
        $payload = json_decode((string) static::b64decode($parts[0]), true);

        return is_array($payload) && isset($payload['domain'], $payload['iid'], $payload['valid_until']) ? $payload : null;
    }

    // ------------------------------------------------------------- features and limits

    public function allows(string $feature): bool
    {
        $state = $this->state();
        if ($state->exempt()) {
            return true;
        }

        return ($state->usable() || $state->readOnly()) && in_array($feature, $state->get('features', []), true);
    }

    public function maxStaffUsers(): ?int
    {
        return $this->limit('max_users');
    }

    public function maxBranches(): ?int
    {
        return $this->limit('max_branches');
    }

    private function limit(string $key): ?int
    {
        $state = $this->state();

        return $state->exempt() ? null : (isset($state->payload[$key]) ? (int) $state->payload[$key] : null);
    }

    public static function staffUserCount(): int
    {
        return User::whereNotIn('role', array_map(fn ($r) => $r->value, self::MERCHANT_ROLES))->count();
    }

    public static function isStaffRole(Role|string|null $role): bool
    {
        $role = is_string($role) ? Role::tryFrom($role) : $role;

        return $role !== null && ! in_array($role, self::MERCHANT_ROLES, true);
    }

    /** Message if adding a staff account would go over the plan, else null. */
    public function staffLimitError(): ?string
    {
        $max = $this->maxStaffUsers();

        return $max !== null && static::staffUserCount() >= $max
            ? "Your license allows {$max} staff accounts (admins, branch staff and riders). Deactivate one or ask your vendor for a larger plan."
            : null;
    }

    public function branchLimitError(): ?string
    {
        $max = $this->maxBranches();

        return $max !== null && Branch::count() >= $max
            ? "Your license allows {$max} ".Str::plural('branch', $max).'. Ask your vendor for a larger plan.'
            : null;
    }

    // ------------------------------------------------------------- talking to the server

    /** @return array{ok: bool, message: string} */
    public function activate(string $key, string $host): array
    {
        $host = static::normalizeHost($host);
        $key = strtoupper(trim($key));
        $iid = Setting::get('license_installation_id') ?: (string) Str::uuid();
        Setting::set(['license_installation_id' => $iid]);

        $response = $this->post('activate', ['license_key' => $key, 'domain' => $host, 'installation_id' => $iid]);
        if (! $response['ok']) {
            return $response;
        }

        $payload = $this->verify($response['token']);
        if (! $payload || $payload['domain'] !== $host || $payload['iid'] !== $iid) {
            return ['ok' => false, 'message' => 'The license server answered with a license that does not match this site. Contact your vendor.'];
        }

        Setting::set([
            'license_key' => $key,
            'license_token' => $response['token'],
            'license_last_check_at' => now()->toIso8601String(),
            'license_last_error' => '',
        ]);
        static::reset();

        return ['ok' => true, 'message' => 'License activated for '.$host.'.'];
    }

    /** Refresh the token. Keeps the old token on network errors so a server outage never locks a site. */
    public function check(): array
    {
        $key = Setting::secret('license_key');
        $current = Setting::get('license_token');
        $payload = $current ? $this->verify($current) : null;
        if (! $key || ! $payload) {
            return ['ok' => false, 'message' => 'This site is not activated.'];
        }

        Setting::set(['license_last_attempt_at' => now()->toIso8601String()]);
        $response = $this->post('check', [
            'license_key' => $key,
            'domain' => $payload['domain'],
            'installation_id' => $payload['iid'],
            'stats' => $this->stats(),
        ]);

        if (! $response['ok']) {
            Setting::set(['license_last_error' => $response['message']]);
            static::reset();

            return $response;
        }

        $fresh = $this->verify($response['token']);
        if (! $fresh || $fresh['iid'] !== $payload['iid'] || $fresh['domain'] !== $payload['domain']) {
            Setting::set(['license_last_error' => 'The license server answered with a token that does not match this site.']);

            return ['ok' => false, 'message' => 'The license server answered with a token that does not match this site.'];
        }

        Setting::set([
            'license_token' => $response['token'],
            'license_last_check_at' => now()->toIso8601String(),
            'license_last_error' => '',
        ]);
        static::reset();

        return ['ok' => true, 'message' => 'License checked: '.$fresh['status'].'.'];
    }

    /** Release this domain so the code can be used elsewhere. Clears the local license either way. */
    public function deactivate(): array
    {
        $key = Setting::secret('license_key');
        $payload = ($t = Setting::get('license_token')) ? $this->verify($t) : null;
        $result = ['ok' => true, 'message' => 'License removed from this site.'];

        if ($key && $payload) {
            $response = $this->post('deactivate', ['license_key' => $key, 'domain' => $payload['domain'], 'installation_id' => $payload['iid']]);
            if (! $response['ok']) {
                return ['ok' => false, 'message' => 'Could not reach the license server to release this domain: '.$response['message'].' Nothing was changed.'];
            }
        }

        Setting::set(['license_token' => '', 'license_key' => null, 'license_last_error' => '']);
        static::reset();

        return $result;
    }

    /** Whether an automatic check-in is due (used by the scheduler and the page-load fallback). */
    public function checkDue(): bool
    {
        if (! Setting::get('license_token')) {
            return false;
        }
        $last = Setting::get('license_last_check_at');
        $attempt = Setting::get('license_last_attempt_at');

        return (! $last || CarbonImmutable::parse($last)->addHours(self::CHECK_EVERY_HOURS)->isPast())
            && (! $attempt || CarbonImmutable::parse($attempt)->addHours(self::RETRY_AFTER_HOURS)->isPast());
    }

    /** @return array{ok: bool, message: string, token?: string} */
    private function post(string $action, array $data): array
    {
        try {
            $res = Http::acceptJson()->asJson()->timeout(15)->connectTimeout(8)
                ->withUserAgent('Delix/'.self::VERSION)
                ->post(rtrim($this->authority->serverUrl, '/').'/api/v1/'.$action, $data + ['version' => self::VERSION, 'build' => self::BUILD]);
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => 'Could not connect to the license server. Check that this server allows outgoing HTTPS connections.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'License server error: '.Str::limit($e->getMessage(), 160)];
        }

        if ($res->json('ok') === true && is_string($res->json('token'))) {
            return ['ok' => true, 'message' => '', 'token' => $res->json('token')];
        }
        if ($res->json('ok') === true) {
            return ['ok' => true, 'message' => ''];
        }

        $message = $res->json('message');

        return ['ok' => false, 'message' => is_string($message) ? Str::limit($message, 300) : 'The license server returned an error (HTTP '.$res->status().').'];
    }

    /** Counts only: no names, emails or parcel details leave the site. */
    private function stats(): array
    {
        return [
            'users' => User::count(),
            'staff_users' => static::staffUserCount(),
            'riders' => User::where('role', Role::Rider->value)->count(),
            'branches' => Branch::count(),
            'merchants' => User::where('role', Role::Merchant->value)->count(),
            'parcels' => Parcel::count(),
            'parcels_30d' => Parcel::where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }

    // ------------------------------------------------------------- helpers

    public static function currentHost(): string
    {
        if (app()->bound('request') && (! app()->runningInConsole() || app()->runningUnitTests())) {
            return request()->getHost();
        }

        $payload = ($t = Setting::get('license_token')) ? static::current()->verify($t) : null;

        return $payload['domain'] ?? (string) parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    public static function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host, " \t\n\r\0\x0B."));

        return preg_replace('/^www\./', '', $host);
    }

    public static function isLocalHost(string $host): bool
    {
        return in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost');
    }

    private static function b64decode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
