# User Guide

## Roles

| Role | Can do |
| --- | --- |
| **Admin** | Everything: all parcels, branches, merchants, users, payouts, reports, settings, Communication & Integrations |
| **Branch Manager** | Parcels of their branch, status updates, rider assignment, rider payments, branch team and riders |
| **Branch Staff** | Parcels of their branch, status updates, rider assignment |
| **Merchant** | Create/import their parcels, view payouts, manage merchant staff |
| **Merchant Staff** | Create/import and view the merchant's parcels |
| **Rider** | "My Deliveries": update delivery statuses, view earnings |

## Parcels and tracking

- **Create** a parcel from *Parcels → New parcel*, or import many from *Bulk Import* (CSV template provided).
- **Update status** from the parcel page. The menu offers:
  - the next core statuses (e.g. *Picked up → At branch → In transit*);
  - admin-defined **custom tracking statuses** (e.g. *Held at customs*), which add a tracking event without changing the core status;
  - **Other…** for a one-off update.
- Tick **Notify customer** on a custom update to send the *Custom tracking update* template.
- Admins can **correct** a status outside the normal flow; the correction is logged.
- Customers track parcels on the website with the tracking number.

## Payouts

*Payouts → Balances* shows unpaid COD per merchant and unpaid commission per rider. Create one payout or select several for a bulk payout, then mark them paid when the money has been sent.

---

## Communication & Integrations (Admin)

All of these pages are in the admin sidebar under **Communication & Integrations**. Every change is recorded in the page's *Change history*. The history shows who changed which field; values are never recorded.

### Email / SMTP

1. Open **Email / SMTP**.
2. Pick your provider under *Fill from provider* to pre-fill the host, port and encryption, and to see provider-specific advice:

   | Provider | Host | Port / encryption | Notes |
   | --- | --- | --- | --- |
   | Gmail / Google Workspace | smtp.gmail.com | 587 TLS | Requires an **App Password** |
   | Zoho | smtp.zoho.com | 587 TLS | Use the .eu/.in host if your account is there; app password with 2FA |
   | Brevo | smtp-relay.brevo.com | 587 TLS | The password is an **SMTP key** |
   | Amazon SES | email-smtp.REGION.amazonaws.com | 587 TLS | Uses SMTP credentials from SES; sandbox accounts only send to verified addresses |
   | Hosting / cPanel | mail.yourdomain.com | 465 SSL (or 587 TLS) | Username is the full email address |

3. Enter the username and password. The password is stored **encrypted** and never shown again; leave it blank to keep the saved one.
4. Enter the **sender email** (it must be an address your provider allows) and, optionally, a sender name and reply-to address.
5. Turn on **Send email notifications** and **Save**.
6. Click **Test connection**, which signs in without sending, then **Send test email**.

"Accepted" means your mail server took the message. If it does not arrive, check spam and your domain's SPF/DKIM records.

### SMS Gateway

1. Open **SMS Gateway** and choose a provider. Only that provider's fields are shown.
   - **Termii**: API key, sender ID, optional base URL, and route (Generic or DND).
   - **Africa's Talking**: username (use `sandbox` for testing), API key, and sender ID if one has been approved.
   - **Twilio**: Account SID, Auth Token, and sender number.
   - **Vonage**: API key, API secret, and sender ID.
   - **Custom HTTP API**: any gateway. See [API_DOCUMENTATION.md](API_DOCUMENTATION.md#custom-http-api-sms-provider).
2. Set the **default country code** (234 for Nigeria). Local numbers such as `0803 123 4567` become `+2348031234567`.
3. **Sender IDs must be approved by your provider.** Entering one here does not approve it. Unapproved sender IDs can cause messages to be rejected.
4. Turn on **Send SMS notifications**, then **Save**.
5. Use **Test connection**, which checks the balance or account and sends nothing, then **Send test SMS**, which sends one real, chargeable SMS. The provider's response is shown and logged.

### WhatsApp Contact

This adds a green WhatsApp button to the public website. Visitors click it to open a chat with your number in WhatsApp, with a pre-filled message. Nothing is sent automatically, and the WhatsApp API is not used.

The settings are:

- number
- default country code
- pre-filled message
- tooltip
- position (bottom right or left)
- availability text

The button is hidden when it is disabled or the number is invalid. The page shows the generated link so you can test it.

### Live chat

**Settings** (*Live Chat Settings*):

- Turn the widget on or off.
- Messages: welcome message, automatic greeting, and offline message.
- **Availability**:
  - *Follow working hours* (days, opening and closing time, timezone);
  - *Always online*;
  - *Always offline*, where visitors can still leave messages.
- Required visitor details: name, email and phone.
- Appearance: colour and position. If the WhatsApp button is on the same side, it moves up automatically.
- Polling interval.
- Retention: resolved chats are deleted after this many days.

**Inbox** (*Live Chat*):

- Conversations are sorted by latest message. Unread conversations are bold, and the sidebar shows an unread badge that updates automatically.
- Filter by *All, Unread, New, Open, Waiting for customer, Resolved*, or search by name, email, phone or message text.
- Open a conversation to see the visitor's details and history. New messages appear automatically.
- Reply with **Enter** (Shift+Enter for a new line).
- Statuses change on their own:
  - Your reply sets *Waiting for customer*.
  - A visitor's message sets *Open*.
  - You can also **Mark resolved** or **Reopen** a conversation yourself.
- Resolved conversations can be **deleted**. They are also removed automatically after the retention period.

Visitors do not need an account. Their conversation is kept in their browser, and nobody else can read it.

### Notification templates

*Notification Templates* lists the parcel events that can send email and SMS:

| Event | When | Default recipients | Default channels |
| --- | --- | --- | --- |
| Parcel registered | Parcel created | Sender (merchant) | Email |
| Tracking number generated | Parcel created | Receiver | Email + SMS |
| Picked up | → Picked up | Receiver | Email |
| Arrived at origin facility | First arrival at a branch | Receiver | Email |
| Departed origin facility | First departure from a branch | Receiver | Email |
| In transit | Later in-transit legs | Receiver | Email |
| Arrived at destination facility | Arrival at a branch after transit | Receiver | Email |
| Out for delivery | → Out for delivery | Receiver | Email + SMS |
| Delivered | → Delivered | Receiver + sender | Email + SMS |
| Delivery failed | → Failed delivery | Receiver + sender | Email + SMS |
| Returned | → Returned | Sender | Email |
| Custom tracking update | Custom update with "Notify customer" | Receiver | Email + SMS |

- Click **On/Off** to toggle a channel, or **Edit** to change the wording and recipients.
- The editor has a **Visual** mode (formatting toolbar) and an **HTML** mode. Unsafe content such as scripts, styles and event handlers is removed on save. Your company header and footer are added automatically.
- Click a variable to insert it where your cursor was. Unknown variables are rejected when you save.
- The SMS counter shows characters and message parts. 160 characters make one part; special characters reduce this to 70.
- The **Preview** uses sample data and updates as you type.
- **Restore default** resets the wording and recipients.

**Variables:**

- `{{company_name}}`, `{{tracking_number}}`
- `{{sender_name}}`, `{{recipient_name}}`
- `{{parcel_description}}`
- `{{origin}}`, `{{destination}}`
- `{{current_status}}`, `{{tracking_url}}`
- `{{estimated_delivery}}` (booking date plus *Estimated delivery days* from Settings)
- `{{support_phone}}`

Each event is sent **once** per recipient and channel. Messages are queued, so a slow or failing provider never delays a status update.

### Communication logs

Every notification email and SMS, and every test SMS, is listed with:

- channel, recipient, event and parcel;
- provider and provider message ID;
- status, number of attempts, time, and error.

| Status | Meaning |
| --- | --- |
| Queued | Waiting to be sent (or waiting for an automatic retry) |
| Sending | Being sent now |
| Accepted | The provider/mail server accepted it. **This is not confirmation of delivery.** |
| Delivered | Reserved for confirmed delivery (requires delivery reports; not currently received) |
| Failed | Temporary problem (timeout, rate limit, provider error) after retries |
| Rejected | Refused (invalid number, bad credentials, unapproved sender, configuration off) |

- Filter by channel, status, provider, recipient and date.
- **Retry** resends one failed or rejected message. **Retry N failed** resends all failures that match the current filters.
- **Details** shows the message as sent and a summary of the provider's response.
