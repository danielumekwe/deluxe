# Delix: Parcel Delivery & Courier Management System

Delix is a Laravel application for courier and logistics companies. It includes a public website with parcel tracking, operational panels for every role, parcel and payout management, and a communication module covering email, SMS, the WhatsApp contact button, website live chat and notification templates.

## Features

- **Public website**:
  - Hero slider, service pages, contact form and parcel tracking by tracking number
  - Optional WhatsApp click-to-chat button and live chat widget
- **Panels**: Admin, Branch Manager, Branch Staff, Merchant, Merchant Staff and Rider (My Deliveries). Each role only sees its own data.
- **Parcels**:
  - Create, edit, bulk import (CSV), export, bulk status and rider assignment, search
  - Printable labels and weight-based charges
- **Event-based tracking**:
  - A core status flow (Pending → Picked up → At branch → In transit → Out for delivery → Delivered / Failed / Returned)
  - Admin-defined custom tracking statuses, free-text updates, and admin status correction with an audit trail
- **Payments**:
  - Merchant COD payouts and rider commission payouts, including bulk payouts
  - Balances per merchant and rider; paid/unpaid tracking
- **Dashboard and reports**: configurable widgets, charts, branch performance and CSV export.
- **Communication & Integrations** (admin):
  - Email / SMTP settings with test connection and test email
  - SMS gateway: Termii, Africa's Talking, Twilio, Vonage, or a custom HTTP API
  - WhatsApp: official Cloud API notifications using approved templates, with signed delivery-status webhooks, plus a website click-to-chat button
  - Website live chat with an admin inbox; works on shared hosting through polling
  - Notification templates for 12 parcel events, using email, SMS and WhatsApp, with a visual editor and preview
  - Integration logs with filters and retry

Email, SMS and WhatsApp are optional. With none configured, the system works normally and simply sends nothing.

## Quick start (local)

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Demo accounts (password `password`):
- `admin@delix.test`
- `manager@delix.test`
- `staff@delix.test`
- `merchant@delix.test`
- `merchantstaff@delix.test`
- `rider@delix.test`

## Documentation

| File | Contents |
| --- | --- |
| [INSTALLATION.md](INSTALLATION.md) | Server requirements, production install, cron/queue, shared hosting |
| [USER_GUIDE.md](USER_GUIDE.md) | How to use each panel and set up email, SMS, WhatsApp, live chat and templates |
| [API_DOCUMENTATION.md](API_DOCUMENTATION.md) | Live chat endpoints, WhatsApp webhook, SMS and WhatsApp integrations, custom HTTP API mapping, adding a provider |
| [PROJECT_STATUS.md](PROJECT_STATUS.md) | What is complete, test coverage, known limitations |
| [CHANGELOG.md](CHANGELOG.md) | Release history |

**Selling Delix.**
- Buyers install from a zip built with `scripts/build-release.sh`.
- Each buyer activates it with an installation code issued from the private **Delix License Manager** (a separate application and repository).
- See *License* in INSTALLATION.md.

## Tech stack

- Laravel 13 and PHP 8.4+
- Blade, Tailwind CSS 4, Vite and Chart.js
- SQLite or MySQL
- Laravel's database queue
- No Node, Redis or WebSockets needed in production

## Tests

```bash
php artisan test
```

All external services are mocked (`Http::fake`, `Mail::fake`), so tests never send real email, SMS or WhatsApp messages.
