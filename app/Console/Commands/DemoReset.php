<?php

namespace App\Console\Commands;

use App\Licensing\Licensing;
use App\Models\Setting;
use App\Support\Demo;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Signature('demo:reset {--init : Prepare this database as a demo (first time only)} {--force : Do not ask for confirmation}')]
#[Description('Demo sites only: wipe and reload the demo data, keeping the license, settings and owner accounts')]
class DemoReset extends Command
{
    public function handle(): int
    {
        if (! Demo::enabled()) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in .env first. This command erases all data, so it only runs on demo sites.');

            return self::FAILURE;
        }

        if (! Setting::get('demo_installation') && ! $this->option('init')) {
            $this->error('This database has not been prepared as a demo. Run: php artisan demo:reset --init');

            return self::FAILURE;
        }

        if ($this->option('init') && ! $this->option('force')
            && ! $this->confirm('This ERASES every parcel, merchant, user and payout in this database and loads demo data. Continue?')) {
            return self::FAILURE;
        }

        // Keep: all settings (license, company, integrations) and the owner admins you created.
        $settings = DB::table('settings')->get()->map(fn ($row) => (array) $row)->all();
        $owners = DB::table('users')->where('role', 'admin')
            ->whereRaw('lower(email) not like ?', ['%'.config('demo.account_domain')])
            ->get()->map(fn ($row) => collect((array) $row)->except('id')->all())->all();

        $this->call('migrate:fresh', ['--force' => true, '--seed' => true]);

        foreach ($settings as $row) {
            DB::table('settings')->updateOrInsert(['key' => $row['key']], ['value' => $row['value']]);
        }
        foreach ($owners as $owner) {
            DB::table('users')->updateOrInsert(['email' => $owner['email']], $owner);
        }
        // New epoch: every session from before the reset is signed out on its next request.
        Setting::set(['demo_installation' => '1', 'demo_reset_at' => now()->toIso8601String().'-'.bin2hex(random_bytes(4))]);
        if (config('session.driver') === 'file') {
            foreach (glob(config('session.files').'/*') ?: [] as $file) {
                if (is_file($file) && basename($file) !== '.gitignore') {
                    @unlink($file);
                }
            }
        }
        Cache::forget('settings');
        Licensing::reset();

        $this->info('Demo data reloaded. Kept '.count($owners).' owner '.str('account')->plural(count($owners)).' and all settings, including the license.');

        return self::SUCCESS;
    }
}
