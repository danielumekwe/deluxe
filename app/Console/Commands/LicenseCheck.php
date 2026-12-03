<?php

namespace App\Console\Commands;

use App\Licensing\Licensing;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('license:check {--force : Check even if the last check was recent}')]
#[Description('Verify this installation with the license server (runs daily from the scheduler)')]
class LicenseCheck extends Command
{
    public function handle(): int
    {
        $licensing = Licensing::current();
        if (! $this->option('force') && ! $licensing->checkDue()) {
            $this->line('License check not due yet.');

            return self::SUCCESS;
        }

        $result = $licensing->check();
        $result['ok'] ? $this->info($result['message']) : $this->warn($result['message']);

        return self::SUCCESS; // a failed check is not a failed cron run; the grace period covers it
    }
}
