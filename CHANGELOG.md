# Changelog

## [Unreleased]: Demo mode

### Added

- **Demo mode** (`DEMO_MODE=true`) for a public demo site.
  - Demo accounts (`@delix.test`) can browse everything and run parcel, merchant, payout and live chat workflows.
  - Demo accounts cannot change passwords, profiles, users, settings, integrations, tracking statuses or the license.
  - The owner admin you create in the installer is not restricted.
  - A demo banner shows inside the panels, and the login page lists the demo accounts.
- **`php artisan demo:reset`**: reloads the demo data. It runs nightly at `DEMO_RESET_AT` (default 03:00).
  - Keeps every setting, including the license, plus the owner accounts.
  - Signs out every session from before the reset, because user IDs change.
  - Runs only with demo mode on and on a database prepared with `demo:reset --init`.

### Changed

- `fakerphp/faker` is now a production dependency, so demo data can be generated on the server.
- Fixed: the communication migration couldn't roll back on SQLite, because it dropped `notification_logs.event` before that column's index.

## [Unreleased]: Licensed installs

### Added

- **Installer** at `/install`.
  - Steps: prepare the database, activate the installation code, then create the first administrator.
  - Runs before any admin exists and needs no terminal beyond `key:generate`.
- **License enforcement.**
  - Installation codes come from the vendor's License Manager and are locked to one domain.
  - Tokens are signed with Ed25519 and verified on every request against the public key built into the release. The database cannot forge or extend a license.
  - **Revoked or suspended:** the site is locked.
  - **Expired:** the site is read-only.
  - **Check-in overdue:** a banner first, then read-only once 7 days have passed after the token's 14-day validity. Data is never deleted.
- **Daily license check-in** (`license:check`, scheduled).
  - Falls back to a check after a page load on hosts without cron.
  - Sends the domain, version and counts only.
- **Plan limits:** a maximum number of staff accounts (admins, branch staff, riders; merchants not counted) and branches.
- **Plan features:** SMS, WhatsApp Cloud API and live chat follow the license.
- **Admin → License page:**
  - status, plan, limits and usage, expiry and last check;
  - "Check now";
  - "Deactivate this site" to move domains.
- **`scripts/build-release.sh`:**
  - writes the License Manager URL and public key into the build and switches it to release mode;
  - installs production dependencies and built assets;
  - encodes `app/` with ionCube when `IONCUBE_ENCODER` is set (and warns loudly when it isn't);
  - checks that the build boots, and zips it.
- **Per-buyer build ID** (`BUILD_ID=…`).
  - Each buyer's zip carries their own ID in three places: the licensing code, the config and the asset manifest.
  - The site reports it with every check-in. If one buyer's build runs under another code or domain, the License Manager raises a **leak** event naming the original buyer.
  - Every build is listed in `dist/builds.csv` with its SHA-256.

## [Unreleased]: WhatsApp Cloud API and integration hardening

### Added

- **WhatsApp Business Platform (Cloud API)** notifications through the official Graph API.
  - Settings: Phone Number ID, Business Account ID, access token, app secret, webhook verify token, API version. Tokens are encrypted and masked.
  - Test connection (phone number details) and send a test template message.
  - Message templates: sync from WhatsApp Manager, or record them manually as "not verified". Templates needing header or button parameters are flagged as not usable.
  - Each notification event can be mapped to an approved template, with app variables filling its parameters. Editing the mapping never edits or approves anything at WhatsApp.
  - Webhook `GET/POST /webhooks/whatsapp`: verification handshake, `X-Hub-Signature-256` check with the app secret (unsigned requests are refused), and status updates. *Delivered* is only recorded when WhatsApp reports it, and a status never moves backwards.
- WhatsApp channel in the notification engine, the Integration Logs and retries. Error codes are classified (throttling and temporary errors retried; token, template and recipient errors rejected).
- `delivered_at` on log entries.

### Changed

- Automatic retries now use exponential backoff: 1, 4 and 16 minutes (4 attempts).
- "Communication Logs" is now **Integration Logs**; "WhatsApp Contact" is now **WhatsApp**, which holds both the Cloud API and the click-to-chat button.
- Line breaks are refused in the sender name, the email subject template and chat names (header-injection protection). Rendered subjects are stripped of line breaks, and custom SMS API headers are stripped of control characters.

## [Unreleased]: Communication & Customer Support module

### Added

- **Communication & Integrations** sidebar section (admin), with:
  - Live Chat
  - Email / SMTP
  - SMS Gateway
  - WhatsApp Contact
  - Live Chat Settings
  - Notification Templates
  - Communication Logs
- **Email / SMTP settings** stored in the database and applied at runtime; `.env` is never edited.
  - Encryption choices: TLS/SSL/none
  - Timeout and reply-to
  - Presets for Gmail, Zoho, Brevo, Amazon SES and hosting email
  - Test connection, and send test email
  - Last test result and last success time
- **SMS gateway** with Termii, Africa's Talking, Twilio, Vonage and Custom HTTP API providers.
  - Phone normalisation to E.164 with a default country code (+234)
  - Sender ID warnings
  - Test connection (balance/account lookup) and test SMS
  - Rate-limit, timeout and 5xx handling as retryable failures
- **WhatsApp click-to-chat button** on public pages: a `wa.me` link with an encoded message, configurable position, tooltip and availability text. No WhatsApp API.
- **Website live chat**:
  - Guest conversations secured by a hashed token
  - Required-field settings, working hours, timezone, offline message and automatic greeting
  - Honeypot, rate limits and link limits
  - Admin inbox with search, filters, unread badges, reply, resolve/reopen and delete
  - `chat:prune` retention command
- **Notification automation** for 12 parcel events, by email and SMS:
  - Per-event channel toggles and recipient rule (receiver/sender/both)
  - De-duplication and queued sending with automatic retries
  - Provider responses are logged
- **Template editor**:
  - Visual and HTML modes, variable insertion and validation
  - Sanitised HTML and SMS segment counter
  - Live preview with sample data, and restore default
- **Communication logs**:
  - Filters for channel, status, provider, recipient and date
  - Single and bulk retry, and a details page
  - Statuses: queued / sending / accepted / delivered / failed / rejected
- Integration audit log: who changed which setting. Field names are recorded, never values.
- Estimated delivery days setting (for the `{{estimated_delivery}}` variable).
- Scheduler entries: queue processing every minute (shared hosting) and daily chat pruning.
- 57 new automated tests under `tests/Feature/Communication`.

### Changed

- Parcel notifications now go through the template engine and queue, instead of the fixed notification class.
- The `/admin/notifications` page now redirects to Communication Logs.
- The notification options and the "Test SMS gateway" box were removed from **Settings**. They live in the new pages.

### Removed

- `SmsGateway` / `LogSmsGateway` placeholder gateway and `ParcelStatusUpdated` notification class.

## 2026-12-03

- Custom tracking statuses, free-text tracking updates and admin status correction.
- Public website redesign: hero slider, service pages, tracking box.
- Initial release: panels, parcels, bulk import/export, tracking, payouts, dashboard, reports.
