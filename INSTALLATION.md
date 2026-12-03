# Installation

## Requirements

- PHP 8.3+ with these extensions: `pdo_sqlite` or `pdo_mysql`, `mbstring`, `openssl`, `curl`, `dom`, `fileinfo`
- Composer 2
- Node 20+ to build front-end assets. It is only needed at build time; you can build locally and upload `public/build`.
- A database: SQLite, or MySQL 8 / MariaDB 10.6+
- Cron access, which is needed for queued notifications and chat clean-up

No Redis, WebSockets, Node process or Supervisor is required.

## Install

```bash
git clone https://github.com/danielumekwe/deluxe.git delix && cd delix
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```dotenv
APP_NAME="Delix"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql        # or sqlite
DB_HOST=127.0.0.1
DB_DATABASE=delix
DB_USERNAME=...
DB_PASSWORD=...

QUEUE_CONNECTION=database  # notifications are queued
CACHE_STORE=database
SESSION_DRIVER=database
```

Then run:

```bash
php artisan migrate --force
php artisan db:seed --force      # optional: demo data and demo accounts
npm ci && npm run build          # or upload public/build from your machine
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Point the web server's document root at `public/`.

> **Important: `APP_KEY`.** Email and SMS credentials are encrypted with `APP_KEY`. If you change or lose the key, saved credentials can no longer be decrypted and must be entered again in the dashboard.

## Email and SMS configuration

Do not put SMTP or SMS credentials in `.env`. Configure them in **Admin → Communication & Integrations**. Settings take effect immediately, without a restart. The `MAIL_*` values in `.env` are only a fallback until email is configured in the dashboard.

## Queue and scheduler

Notification email and SMS are written to the communication log and then sent by a queued job, so parcel status updates are never slowed down by a slow provider.

Add **one** cron entry. This works on any host, including cPanel and shared hosting:

```cron
* * * * * cd /path/to/delix && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler (`routes/console.php`) then:

- runs `queue:work --stop-when-empty` every minute, which sends queued notifications and retries failed ones with exponential backoff (about 1, 4 and 16 minutes);
- runs `chat:prune` daily, which deletes resolved chats older than the retention period.

On a VPS you may instead run a permanent worker under Supervisor/systemd:

```bash
php artisan queue:work --tries=4 --max-time=3600
```

With `QUEUE_CONNECTION=sync`, messages are sent during the request. This is fine for testing, but status updates then wait for the provider, and failures are not retried automatically (use **Retry** in Communication Logs).

## Live chat on shared hosting

The chat widget polls the server every few seconds (configurable, 3–60 s). There is nothing extra to install. If your host limits requests, raise the polling interval in **Live Chat Settings**.

## Outgoing connections

- SMTP needs outbound access to your mail server's port (587 or 465). Some shared hosts block these ports; use the host's own mail server in that case.
- SMS providers and WhatsApp (`graph.facebook.com`) need outbound HTTPS (443).
- The WhatsApp webhook `https://your-domain.com/webhooks/whatsapp` must be reachable from the internet over HTTPS with a valid certificate.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| "Connection could not be established" | Host/port wrong, or the host blocks outbound SMTP. Try 587+TLS or 465+SSL. |
| "535 Authentication failed" | Wrong username/password. Gmail/Zoho need an app password when 2FA is on. |
| Emails accepted but not arriving | Sender domain not verified (SPF/DKIM), or Amazon SES is still in sandbox. Check spam. |
| SMS "rejected" | Sender ID not approved, insufficient balance, or a DND number on Termii's generic route. Read the error in Communication Logs. |
| Notifications stay "Queued" | The cron entry or queue worker is not running. Run `php artisan queue:work --stop-when-empty` manually to test. |
| Credentials show as "Not set" after a move | `APP_KEY` changed. Re-enter the credentials. |
| WhatsApp "(#190)" / token expired | Use a permanent System User token, not the 24-hour temporary token. |
| WhatsApp "(#132001)" template does not exist | The name or language does not match WhatsApp Manager exactly. Sync templates again. |
| WhatsApp stays "Accepted" | The webhook is not set up or the app secret is wrong (webhook returns 403). Check the callback URL, verify token and `messages` subscription. |
| WhatsApp button not visible | Disabled, or the number is invalid. The settings page shows the reason. |
