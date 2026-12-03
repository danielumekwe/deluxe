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

## License (Admin)

**Admin → License** shows the following:
- who the copy is licensed to;
- the domain and plan;
- staff and branch usage against the plan limits;
- the included features;
- the expiry date and the last successful check.

Two actions are available:
- **Check now**: refreshes the license immediately, for example after your vendor renews it.
- **Deactivate this site**: frees your code so it can be used on a new domain. Type `DEACTIVATE` to confirm.

Notices you may see:
- **Amber banner:** the daily check couldn't reach the license server. Everything still works. Make sure the server allows outgoing HTTPS.
- **Read-only:** the license expired, or nothing could be verified for about three weeks. You can view everything but not change anything until it is renewed or reconnects.
- **Locked:** the license was suspended or revoked. Contact your vendor. Your data is kept.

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

### WhatsApp

The **WhatsApp** page has two independent parts.

**1. WhatsApp Business Platform (Cloud API)** sends parcel notifications through the official API.

1. In Meta for Developers, create an app with WhatsApp and add your business phone number.
2. Copy the **Phone Number ID** and **WhatsApp Business Account ID** from *WhatsApp → API Setup*.
3. In Business Settings, create a **System User** with the `whatsapp_business_messaging` and `whatsapp_business_management` permissions. Generate a **permanent token**; temporary tokens expire after 24 hours.
4. Copy the **App secret** from *App settings → Basic*, and choose a **webhook verify token** (any random string of 12+ characters).
5. Enter everything and **Save API settings**. Tokens are stored encrypted and never shown again.
6. In Meta, under *WhatsApp → Configuration → Webhook*, enter the **callback URL** shown on the page and your verify token, then subscribe to the **messages** field. This is how *Delivered* and *Failed* statuses arrive.
7. Create your message templates in **WhatsApp Manager** and wait for approval. Then click **Sync from WhatsApp**.
   - You can also **add a template manually**; it is marked *Not verified*.
   - Templates that need header or button parameters are marked *not usable*.
8. Use **Test connection**, then **Send test message** to send an approved template to your own number.
9. In **Notification Templates**, edit an event, turn on **Send WhatsApp**, choose the approved template, and pick which information fills each parameter.

WhatsApp only allows business-initiated messages that use approved templates. Changing the mapping here never edits or approves a template at WhatsApp.

**2. Click-to-chat button** is a green button on the public website that opens a chat with your number, with a pre-filled message.
- Settings: number, default country code (also used for customer numbers in WhatsApp notifications), message, tooltip, position, and availability text.
- The button is hidden when disabled or when the number is invalid.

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

*Notification Templates* lists the parcel events that can send email, SMS and WhatsApp. WhatsApp is off for every event until you map an approved template to it.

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

### Integration logs

Every notification email, SMS and WhatsApp message, and every test message, is listed with:

- channel, recipient, event and parcel;
- provider and provider message ID;
- status, number of attempts, time, and error.

| Status | Meaning |
| --- | --- |
| Queued | Waiting to be sent (or waiting for an automatic retry) |
| Sending | Being sent now |
| Accepted | The provider/mail server accepted it. **This is not confirmation of delivery.** |
| Delivered | Confirmed by the provider. Currently WhatsApp only, through the signed webhook |
| Failed | Temporary problem (timeout, rate limit, provider error) after retries, or a failure reported by the WhatsApp webhook |
| Rejected | Refused (invalid number, bad credentials, unapproved sender or template, configuration off) |

- Filter by channel, status, provider, recipient and date.
- **Retry** resends one failed or rejected message. **Retry N failed** resends all failures that match the current filters.
- **Details** shows the message as sent and a summary of the provider's response.
