# Installation

## Requirements

- PHP 8.4+ with these extensions: `pdo_sqlite` or `pdo_mysql`, `mbstring`, `openssl`, `curl`, `dom`, `fileinfo`, `sodium` (and the ionCube Loader for release builds)
- Composer 2
- Node 20+ to build front-end assets. It is only needed at build time; you can build locally and upload `public/build`.
- A database: SQLite, or MySQL 8 / MariaDB 10.6+
- Cron access, which is needed for queued notifications and chat clean-up

No Redis, WebSockets, Node process or Supervisor is required.

## Install

You need the Delix zip and the **installation code** (`DLX-XXXXX-XXXXX-XXXXX-XXXXX`) you received with your purchase. The code works on one domain.

1. Upload and extract the zip on your server. Point the domain's document root at the `public/` folder.
2. Create a MySQL database and user in your hosting panel.
3. Copy `.env.example` to `.env` and fill in `APP_URL` and the `DB_` lines. (For SQLite: set `DB_CONNECTION=sqlite` and delete the other `DB_` lines.)
4. Generate the encryption key, from the hosting panel's Terminal:

   ```bash
   php artisan key:generate
   ```

5. Open `https://your-domain.com/install` and follow the three steps:
   - **Database**: creates the tables.
   - **Installation code**: activates Delix for this domain.
   - **Administrator**: your company name and the first admin login.
6. Add the cron entry (see *Queue and scheduler*), then run `php artisan storage:link`.

The server must allow outgoing HTTPS connections, so the license can be checked (see *License* below).

> **Important: `APP_KEY`.** Email, SMS and WhatsApp credentials and the installation code are encrypted with `APP_KEY`. If you change or lose the key, these must be entered again.

### License

- **Domain lock.** The installation code is locked to the domain where you activate it (`www.` is ignored).
  - A copy of the files or database on another domain asks for a code and will not run.
  - Local test copies (`localhost`, `*.test`) can be activated with the same code without using up your domain.
- **Daily check.** Delix checks its license once a day.
  - It sends only the domain, the version and counts: users, branches, parcels.
  - If the license server can't be reached, Delix keeps working, and the License page shows when the check succeeded last.
  - About three weeks without a successful check makes the site read-only until it connects again.
- **Expired or revoked.**
  - An expired license makes the site **read-only**: pages open, but changes are refused.
  - A suspended or revoked license **locks** the site.
  - Your data is never deleted.
- **Moving to a new domain.**
  1. On the old site, go to **Admin → License → Deactivate this site**.
  2. Install on the new domain with the same code.
  3. To keep your data, move the database too.

### Developers (source checkout)

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed       # demo data and demo accounts
```

A source checkout needs no installation code on `localhost` or `*.test`. Release builds, made with `scripts/build-release.sh`, always do.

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
