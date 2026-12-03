# Project Status

_Last updated: 2026-12-03_

## Complete

| Area | Status |
| --- | --- |
| Public website, tracking page, contact form | Complete |
| Admin, Branch Manager/Staff, Merchant/Merchant Staff panels, Rider deliveries view | Complete |
| Parcel management: create/edit, bulk import/export, bulk actions, search, labels | Complete |
| Event-based tracking, custom tracking statuses, admin status correction | Complete |
| Merchant and rider payouts, including bulk | Complete |
| Dashboard and reports | Complete |
| Email / SMTP settings, connection test, test email | Complete |
| SMS gateway: Termii, Africa's Talking, Twilio, Vonage, Custom HTTP API | Complete. Request/response handling is verified against mocked API responses; real sends need your credentials. |
| WhatsApp click-to-chat button | Complete |
| Website live chat widget and admin inbox | Complete |
| Notification automation (12 events, email + SMS, queued, de-duplicated, retries) | Complete |
| Notification template editor (visual/HTML, variables, preview, restore) | Complete |
| Communication logs (filters, retry, details) | Complete |
| Integration audit log | Complete |

## Tests

`php artisan test`: **80 tests pass**.

| Suite | Covers |
| --- | --- |
| `SmokeTest` | Every page in every panel renders, including all communication pages |
| `DeliveryFlowTest` | Parcel lifecycle, payouts, permissions, import, custom statuses, notification templates |
| `Communication/MailSettingsTest` | Encryption at rest, masking, keep/clear password, runtime config, mocked connection test, test email, admin-only access |
| `Communication/SmsTest` | E.164 normalisation, every provider's response parsing, 429/5xx/timeout retryable, 401 rejected, custom API mapping and JSON escaping, SSRF blocking, encrypted keys, test SMS logging |
| `Communication/WhatsAppTest` | Link encoding, public-only display, hidden when disabled/invalid, number validation |
| `Communication/LiveChatTest` | Token hashing, conversation privacy, validation/honeypot/link limits, rate limiting, admin reply/unread, resolve/reopen/delete, working hours, retention prune |
| `Communication/NotificationTest` | Event mapping (origin/destination facility), recipients, HTML escaping, de-duplication, queueing, outage does not block status updates, retry, invalid phone handling |
| `Communication/TemplateEditorTest` | Event list, toggles, unknown-variable validation, HTML sanitising, preview, restore default |

No test contacts a real email or SMS service. `Http::preventStrayRequests()` fails any test that tries.

## Needs your input before going live

- **SMTP credentials** for your mail provider, and a verified sender domain (SPF/DKIM).
- **SMS provider account**: API key/credentials, and an **approved sender ID** where the provider or country requires one. Termii and most Nigerian routes require registration.
- **WhatsApp number** for the click-to-chat button.
- **Cron entry** for `schedule:run` (see INSTALLATION.md).

## Known limitations

- **No delivery reports.**
  - The system records **Accepted** when a provider or mail server takes a message.
  - **Delivered** is reserved for confirmed delivery. That needs provider delivery-report webhooks, which are not implemented, so messages never reach "Delivered".
- **Provider APIs not exercised live.**
  - Provider integrations follow each provider's documented API and are tested against mocked responses.
  - They have not been run against live accounts in this environment.
  - Send a test SMS after configuring.
- **Custom HTTP API connection test.** This only checks that the endpoint answers and accepts the credentials, using a HEAD request. Use "Send test SMS" to confirm message acceptance.
- **Live chat uses polling** (default every 5 s), not push. Replies appear within one polling interval.
- **Desktop alerts.** New-chat notifications for admins are an unread badge, a tab-title counter, and optional browser notifications. There is no email or SMS alert for new chats.
- **Message content in logs.** The rendered notification text is kept in the communication log so failed messages can be retried. Credentials are never stored in logs, and provider responses are summarised with credential fields redacted.
- **WhatsApp is a contact link only** by design. There are no automated WhatsApp messages, templates, webhooks or delivery tracking.
- **Sync queue.** With `QUEUE_CONNECTION=sync`, failed messages are not retried automatically; use Retry in the logs.
