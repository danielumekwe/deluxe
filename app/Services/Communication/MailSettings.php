<?php

namespace App\Services\Communication;

use App\Models\Setting;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

/**
 * Applies the dashboard's email settings to Laravel's mailer at runtime (no .env edits),
 * and tests the connection.
 */
class MailSettings
{
    public const DRIVERS = ['smtp' => 'SMTP server', 'sendmail' => 'Server sendmail', 'log' => 'Log only (testing)'];

    public const ENCRYPTION = ['tls' => 'TLS (STARTTLS, usually port 587)', 'ssl' => 'SSL (usually port 465)', 'none' => 'None (not recommended)'];

    /** Provider presets shown as guidance in the dashboard. */
    public const PRESETS = [
        'gmail' => ['Gmail / Google Workspace', 'smtp.gmail.com', 587, 'tls', 'Use your full address as username and an App Password (Google Account → Security → App passwords). Your normal password will not work with 2-Step Verification on.'],
        'zoho' => ['Zoho Mail', 'smtp.zoho.com', 587, 'tls', 'Use smtp.zoho.eu / smtp.zoho.in if your account is hosted there. Generate an app-specific password if 2FA is on. The sender must be your Zoho address.'],
        'brevo' => ['Brevo (Sendinblue)', 'smtp-relay.brevo.com', 587, 'tls', 'Username is the SMTP login shown under SMTP & API → SMTP; the password is an SMTP key (not your account password). Verify your sender domain in Brevo.'],
        'ses' => ['Amazon SES', 'email-smtp.us-east-1.amazonaws.com', 587, 'tls', 'Replace the region with yours. Use SMTP credentials created in the SES console (not IAM access keys). New SES accounts are in sandbox mode and can only send to verified addresses.'],
        'hosting' => ['Hosting / cPanel email', 'mail.yourdomain.com', 465, 'ssl', 'Use the mailbox you created in your hosting panel; username is the full email address. Some hosts use port 587 with TLS instead.'],
        'custom' => ['Custom SMTP server', '', 587, 'tls', 'Enter the details your email provider gave you.'],
    ];

    public static function enabled(): bool
    {
        return Setting::bool('mail_enabled') && static::isConfigured();
    }

    public static function isConfigured(): bool
    {
        $driver = Setting::get('mail_driver');
        if (! Setting::get('mail_from_address')) {
            return false;
        }

        return $driver !== 'smtp' || (Setting::get('mail_host') && Setting::get('mail_port'));
    }

    /** Push the saved settings into config and drop cached mailers so they take effect immediately. */
    public static function apply(): void
    {
        static::applyConfig();
        app(MailManager::class)->forgetMailers();
    }

    /** Config only; safe to call while the mail manager is being constructed. */
    public static function applyConfig(): void
    {
        if (! static::isConfigured()) {
            return; // keep the .env / default mail config
        }

        $driver = Setting::get('mail_driver', 'smtp');
        $encryption = Setting::get('mail_encryption', 'tls');

        config([
            'mail.default' => $driver,
            'mail.mailers.smtp' => array_merge(config('mail.mailers.smtp', []), [
                'transport' => 'smtp',
                'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'url' => null,
                'host' => Setting::get('mail_host'),
                'port' => (int) Setting::get('mail_port', 587),
                'username' => Setting::get('mail_username') ?: null,
                'password' => Setting::secret('mail_password'),
                'timeout' => max(5, min(60, (int) Setting::get('mail_timeout', 15))),
                'auto_tls' => $encryption !== 'none',
                'require_tls' => $encryption === 'tls',
            ]),
            'mail.from.address' => Setting::get('mail_from_address') ?: config('mail.from.address'),
            'mail.from.name' => Setting::get('mail_from_name') ?: Setting::get('company_name'),
        ]);
    }

    /**
     * Open an SMTP connection and authenticate, without sending anything.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        static::apply();
        if (Setting::get('mail_driver') !== 'smtp') {
            return ['ok' => true, 'message' => 'The '.self::DRIVERS[Setting::get('mail_driver')].' driver does not use a network connection.'];
        }

        try {
            $transport = Mail::mailer('smtp')->getSymfonyTransport();
            if ($transport instanceof EsmtpTransport) {
                $transport->start();
                $transport->stop();
            }

            return ['ok' => true, 'message' => 'Connected to '.Setting::get('mail_host').':'.Setting::get('mail_port').' and signed in successfully.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => static::explain($e)];
        }
    }

    /** Turn transport exceptions into a short message without credentials. */
    public static function explain(Throwable $e): string
    {
        $msg = preg_replace('/\s+/', ' ', $e->getMessage());
        $password = Setting::secret('mail_password');
        if ($password) {
            $msg = str_replace($password, '••••', $msg);
        }
        $hint = match (true) {
            str_contains($msg, '535') || stripos($msg, 'authenticat') !== false => ' Check the username and password (Gmail and Zoho need an app password).',
            stripos($msg, 'timed out') !== false || stripos($msg, 'Connection could not be established') !== false => ' Check the host and port, and that your server allows outgoing connections on this port.',
            stripos($msg, 'certificate') !== false || stripos($msg, 'SSL') !== false || stripos($msg, 'TLS') !== false => ' Try the other encryption option (TLS on 587, SSL on 465).',
            default => '',
        };

        return mb_strimwidth($msg, 0, 400, '…').$hint;
    }
}
