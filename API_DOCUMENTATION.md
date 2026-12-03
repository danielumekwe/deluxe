# API Documentation

Delix has no public REST API for parcels. This document covers the HTTP endpoints used by the website chat widget, the SMS provider integrations, and how to extend them.

## Live chat endpoints (public)

These endpoints are used by the chat widget and are intended for it only.

- **Responses:** all return JSON.
- **Requests:** send `Accept: application/json`, the CSRF token in `X-CSRF-TOKEN` (from `<meta name="csrf-token">`), and a JSON body.
- **Chat disabled:** when chat is turned off in the dashboard, every endpoint returns **404**.

### Conversation token

`POST /chat/start` returns a 48-character `token`.

- Send it with every later request in the `X-Chat-Token` header.
- The server stores only its SHA-256 hash. A missing or unknown token returns **404**, so one conversation can never be read with another's token.
- The widget keeps the token in `localStorage` (`delix_chat_token`).

### `POST /chat/start`

| Field | Rules |
| --- | --- |
| `name` | string ≤100. Required if *Require name* is on |
| `email` | email ≤150. Required if *Require email* is on |
| `phone` | 7–30 of `0-9 + ( ) . -` and spaces. Required if *Require phone* is on |
| `message` | required, ≤2000 characters, at most 3 links |
| `page` | optional URL of the page the chat started on |
| `website` | honeypot; must be empty |

The response is **201**:

```json
{
  "token": "N3q…48 chars",
  "status": "new",
  "online": true,
  "unread": 0,
  "messages": [
    {"id": 1, "from": "customer", "name": null, "body": "Where is my parcel?", "at": "2026-12-03T14:05:00+00:00"},
    {"id": 2, "from": "system", "name": null, "body": "Thanks for reaching out…", "at": "2026-12-03T14:05:00+00:00"}
  ]
}
```

`from` is `customer`, `agent` or `system`. Agent messages show only the agent's first name. Render `body` as **text**, never as HTML.

### `GET /chat/messages?after={id}&open={0|1}`

This returns messages with `id > after`, plus `status`, `online` and `unread`. `open=1` marks agent messages as read, which the widget sends when its panel is open.

### `POST /chat/messages`

| Field | Rules |
| --- | --- |
| `message` | required, ≤2000 characters, at most 3 links |
| `after` | optional; the response contains messages after this id |
| `website` | honeypot |

A customer message reopens a *Waiting* or *Resolved* conversation. Sending the same text twice within a minute is rejected with **422**.

### Rate limits

| Endpoint | Limit |
| --- | --- |
| `POST /chat/start` | 3/minute and 15/hour per IP |
| `POST /chat/messages` | 12/minute per conversation, 30/minute per IP |
| `GET /chat/messages` | 40/minute per IP and conversation |

Exceeding a limit returns **429**. Validation errors return **422** with Laravel's `errors` object.

## Admin chat endpoints (session-authenticated, admin only)

| Method | URL | Purpose |
| --- | --- | --- |
| GET | `/admin/communication/chat/unread` | `{"count": n}`, the conversations with unread customer messages (sidebar badge) |
| GET | `/admin/communication/chat/{id}/poll?after={id}` | New messages as rendered HTML, plus the status label |
| POST | `/admin/communication/chat/{id}/reply` | `body` (≤2000); returns the rendered message when `Accept: application/json` |
| PATCH | `/admin/communication/chat/{id}/status` | `status` = `new`, `open`, `waiting` or `resolved` |
| DELETE | `/admin/communication/chat/{id}` | Deletes a **resolved** conversation |

## SMS providers

All providers implement `App\Contracts\SmsProvider`:

```php
public function name(): string;
public function send(string $to, string $message): SmsResult;   // $to is E.164, e.g. +2348031234567
public function testConnection(): SmsResult;                     // must not send an SMS
```

`SmsResult` has:

- `status`: `accepted`, `rejected` or `failed`
- `messageId`
- `summary`: short, with credentials redacted
- `retryable`

HTTP results are classified as follows:

| Result | Classification |
| --- | --- |
| 2xx with the provider's success indicator | `accepted` |
| 429, 5xx, timeout, connection error | `failed`, retryable (the queue retries after ~1 and ~5 minutes) |
| 401/403 and other 4xx, provider-level refusal | `rejected`, not retried automatically |

| Provider | Send request | Connection test |
| --- | --- | --- |
| Termii | `POST {base}/api/sms/send` JSON (`api_key`, `to`, `from`, `sms`, `type`, `channel`). Accepted when `message_id` is returned | `GET /api/get-balance` |
| Africa's Talking | `POST /version1/messaging` form with an `apiKey` header. Accepted when the recipient `statusCode` is 100/101/102. Username `sandbox` uses the sandbox host | `GET /version1/user` |
| Twilio | `POST /2010-04-01/Accounts/{SID}/Messages.json` form with Basic auth. Accepted when a `sid` is returned | `GET /Accounts/{SID}.json` |
| Vonage | `POST https://rest.nexmo.com/sms/json` form. Accepted when `messages[0].status` is `"0"`; status `"1"` (throttled) is retryable | `GET /account/get-balance` |

### Custom HTTP API SMS provider

This connects any gateway with an HTTP API.

| Setting | Description |
| --- | --- |
| API endpoint | Full `https://` URL. Private, loopback, link-local and reserved IPs, internal host names, credentials in the URL, and ports other than 80/443/8080/8443 are refused, both when saving and before every request. Redirects are not followed. |
| HTTP method | `POST` or `GET` |
| Send parameters as | `json` body, `form` fields, or `query` string |
| Authentication | `none`, `bearer` (`Authorization: Bearer KEY`), `header` (custom header name), `query` (custom parameter name), or `basic` (header/parameter field = username, key = password) |
| Extra headers | One `Name: value` per line |
| Request body template | A JSON object. Placeholders: `{to}` (+234…), `{to_digits}` (234…), `{message}`, `{sender}`. Values are JSON-escaped, so message text cannot change the structure. |
| Success field / values | Dot path into the JSON response (e.g. `data.status`) and comma-separated accepted values (e.g. `success,0`). If blank, any 2xx counts as accepted. |
| Message ID field | Dot path, e.g. `data.message_id` |

Example for a gateway expecting `{"recipient":"2348…","text":"…","from":"Delix"}` and answering `{"data":{"status":"success","id":"abc"}}`:

```text
Body template:     {"recipient": "{to_digits}", "text": "{message}", "from": "{sender}"}
Success field:     data.status
Success value(s):  success
Message ID field:  data.id
```

### Adding a provider

1. Create a class in `app/Services/Communication/Sms/Providers/` that extends `HttpProvider` (for timeouts, error classification and redaction) and implements `send()` and `testConnection()`.
2. Register it in `SmsManager::PROVIDERS` with a label, help text and fields `[field, label, type, required, hint]`. Supported types are `text`, `secret`, `url`, `textarea` and `select:value=Label|value2=Label2`.
3. Add any secret field's setting key (`sms_{provider}_{field}`) to `Setting::SECRET_KEYS` so it is encrypted and never rendered.
4. Add tests with `Http::fake()`.

## Notifications (internal)

These are internal classes, not an HTTP API:

- `App\Services\Communication\Notifications\NotificationDispatcher::dispatch(Parcel $parcel, string $event, ?ParcelEvent $parcelEvent)` renders the event's template and logs one row per recipient and channel. The de-duplication key is unique on `notification_logs`. Rows are logged as `queued`, and `App\Jobs\SendCommunication` is dispatched after the database commit.
- `ParcelService` calls the dispatcher automatically. Events are listed in `NotificationEvents::definitions()`.

## Settings storage and security

| What | How it is handled |
| --- | --- |
| Integration settings | Stored in the `settings` table. Keys listed in `Setting::SECRET_KEYS` are encrypted with `Crypt` (`APP_KEY`). `Setting::get()` returns `null` for them, and they are only readable server-side through `Setting::secret()`. |
| Forms | Show a masked hint (`••••••••abcd`), never the value. |
| Audit | `integration_audits` records the user, section, action, changed field names and IP address, never values. |
| Provider responses | Summarised, with credential-like fields redacted and any saved secret scrubbed before they are shown or logged. |
