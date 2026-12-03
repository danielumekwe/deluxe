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
| WhatsApp Cloud API: approved-template notifications, template sync, event mapping, signed status webhook | Complete. Verified against mocked Graph API responses; real sends need your Meta app and approved templates. |
| WhatsApp click-to-chat button | Complete |
| Website live chat widget and admin inbox | Complete |
| Notification automation (12 events, email + SMS + WhatsApp, queued, de-duplicated, exponential-backoff retries) | Complete |
| Notification template editor (visual/HTML, variables, preview, restore) | Complete |
| Integration logs (filters, retry, details, webhook-confirmed delivery for WhatsApp) | Complete |
| Integration audit log | Complete |

## Tests

`php artisan test`: **116 tests pass**.

| Suite | Covers |
| --- | --- |
| `SmokeTest` | Every page in every panel renders, including all communication pages |
| `DeliveryFlowTest` | Parcel lifecycle, payouts, permissions, import, custom statuses, notification templates |
| `Communication/MailSettingsTest` | Encryption at rest, masking, keep/clear password, runtime config, mocked connection test, test email, admin-only access |
| `Communication/SmsTest` | E.164 normalisation, every provider's response parsing, 429/5xx/timeout retryable, 401 rejected, custom API mapping and JSON escaping, SSRF blocking, encrypted keys, test SMS logging |
| `Communication/WhatsAppTest` | Link encoding, public-only display, hidden when disabled/invalid, number validation |
| `Communication/LiveChatTest` | Token hashing, conversation privacy, validation/honeypot/link limits, rate limiting, admin reply/unread, resolve/reopen/delete, working hours, retention prune |
| `Communication/NotificationTest` | Event mapping (origin/destination facility), recipients, HTML escaping, de-duplication, queueing, outage does not block status updates, retry, invalid phone handling |
| `Communication/WhatsAppCloudTest` | Token encryption/masking, settings validation, template send payload, unapproved/mismatched templates refused, error classification and token scrubbing, connection test, template sync, webhook handshake, signature validation, forward-only status updates, event mapping + de-duplication + retry, admin-only access |
| `LicensingTest` | Release-mode enforcement: install redirect (even on localhost), activation and domain lock, server refusals, copied site on another domain, edited/forged/foreign tokens, revoked/suspended lock, expired and offline read-only, grace period, check-in sends counts only, unreachable server keeps license, staff/branch limits, feature gating, deactivate to move |
| `DemoModeTest`, `DemoResetTest` | Demo visitors blocked from passwords, users, settings, license and integrations; operations allowed; owner unrestricted; login demo list; pre-reset sessions signed out; reset refuses unless enabled and prepared; reset reloads data and keeps license, settings and owner |
| `Communication/TemplateEditorTest` | Event list, toggles, unknown-variable validation, HTML sanitising, preview, restore default |

No test contacts a real email, SMS or WhatsApp service. `Http::preventStrayRequests()` fails any test that tries.

## Needs your input before going live

- **SMTP credentials** for your mail provider, and a verified sender domain (SPF/DKIM).
- **SMS provider account**: API key/credentials, and an **approved sender ID** where the provider or country requires one. Termii and most Nigerian routes require registration.
- **WhatsApp Business Platform**: a Meta app with WhatsApp, a registered phone number, a permanent System User token, the app secret, and **message templates approved in WhatsApp Manager**. Set the webhook callback URL and verify token in Meta and subscribe to the `messages` field.
- **WhatsApp number** for the click-to-chat button.
- **Cron entry** for `schedule:run` (see INSTALLATION.md).
- **Licensing**:
  1. Deploy the License Manager (separate private repository) over HTTPS.
  2. Run `php artisan license:keygen` there and back up the key file.
  3. Build buyer zips with `scripts/build-release.sh`, using that URL and public key.
  4. Build each buyer's zip with their **Build ID** (`BUILD_ID=…`), so a leaked copy can be traced to them.
  5. When affordable, buy an **ionCube Encoder** licence so the license checks in `app/` are encoded. Without it, a buyer with PHP knowledge can remove them.

## Known limitations

- **Copy protection is a deterrent, not a guarantee.**
  - Tokens are signed with Ed25519, so they cannot be forged or edited. The release build is encoded with ionCube.
  - Even so, no PHP product is uncrackable: someone determined can patch an encoded build.
  - The license agreement, controlled updates and support are the real enforcement.

- **Delivery reports.**
  - **WhatsApp:** *Delivered* is recorded from signed webhooks.
  - **Email and SMS:** these stop at **Accepted**. SMS delivery-report webhooks (Termii, Africa's Talking, Twilio, Vonage) are not implemented.
- **Provider APIs not exercised live.**
  - Provider integrations follow each provider's documented API and are tested against mocked responses.
  - They have not been run against live accounts in this environment.
  - Send a test SMS after configuring.
- **Custom HTTP API connection test.** This only checks that the endpoint answers and accepts the credentials, using a HEAD request. Use "Send test SMS" to confirm message acceptance.
- **Live chat uses polling** (default every 5 s), not push. Replies appear within one polling interval. Laravel Reverb was considered and not added: it needs a long-running process that shared hosting does not allow, and polling meets the requirement.
- **Desktop alerts.** New-chat notifications for admins are an unread badge, a tab-title counter, and optional browser notifications. There is no email or SMS alert for new chats.
- **Message content in logs.** The rendered notification text is kept in the communication log so failed messages can be retried. Credentials are never stored in logs, and provider responses are summarised with credential fields redacted.
- **WhatsApp templates.**
  - Only body parameters are sent. Templates whose header (media or text variable) or buttons need parameters are marked not usable.
  - Templates cannot be created or submitted for approval from this app; that is done in WhatsApp Manager.
  - Incoming customer WhatsApp messages are not stored or answered here.
- **WhatsApp test messages.** Webhook statuses update test messages too, but test rows are not retryable.
- **Sync queue.** With `QUEUE_CONNECTION=sync`, failed messages are not retried automatically; use Retry in the logs.
