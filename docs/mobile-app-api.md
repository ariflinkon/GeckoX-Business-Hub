# GeckoX mobile app: business API

**সংক্ষেপে (বাংলা):** অ্যাডমিনে **Settings → Mobile app → Connect a phone** চাপুন, অ্যাপে QR স্ক্যান করুন। অ্যাপে প্রোডাক্ট ও সার্ভিস অর্ডার, কাস্টমার, সেলস রিপোর্ট আর WhatsApp/SMS/ই-মেইল ক্যাম্পেইন রিপোর্ট দেখা যায়, পেন্ডিং অর্ডার অনুমোদন আর নতুন অর্ডার তৈরি করা যায়। একই QR চাইলে ফোনটিকে SMS পাঠানোর ফোনও বানায়। এক অ্যাপে একাধিক ওয়েবসাইট যুক্ত করা যায়। ফোন হারালে ওই পেজে Disconnect চাপুন।

The Android app lives in `android-app/` (Kotlin + Compose). GitHub Actions (`.github/workflows/android-app.yml`) builds the APK.
The SMS side uses [sms-gateway-api.md](sms-gateway-api.md); this page is the business side.

Base URL: `https://<site>/api/app/v1`. JSON in and out; errors are `{ "ok": false, "error": { "code", "message" } }`.

## Connecting

The admin page shows a QR: `{ "type": "geckox-app", "v": 1, "server": "https://geckox.net", "code": "A7KD-RY8V", "sms_code": "K7QM-2XPA" }`
(`sms_code` only when "Also send SMS from this phone" is on; the app pairs it through `/api/sms/v1/pair`). Codes work once, for 15 minutes.

`POST /pair` `{ "code", "device_model", "app_version" }` → `{ "ok": true, "token": "gxapp_…", "site": {…}, "user": {…}, "attention": {…} }`.
Send `Authorization: Bearer gxapp_…` on every other call. The token belongs to the admin who showed the QR and stops working
when that person is no longer an admin or presses **Disconnect** (`401 UNAUTHORIZED`). Only SHA-256 hashes are stored.

## Calls

| Call | What |
|---|---|
| `GET /me` | Site, admin, `attention` (orders waiting for approval per kind, `last_id` for notifications) |
| `GET /summary?range=` | Sales summary, product vs service, months, by product / source / method, top customers, recurring revenue, leads & quotes |
| `GET /orders?kind=product\|service&status=attention\|pending\|paid\|failed\|refunded&q=&user_id=&page=` | 25 per page, newest first |
| `GET /orders/{number}` | Full order |
| `POST /orders/{number}/approve` | Mark paid: issues the license and e-mails the customer (same as "Mark paid" in the admin) |
| `POST /orders/{number}/reject` `{reason}` | Pending order → cancelled |
| `GET /catalog` | Products and service packages with plans, payment method names |
| `POST /orders` `{plan_id, customer_name, email, phone, company?, amount?, paid, method?, trx?, note?}` | New order; opens a customer account when the e-mail is new |
| `GET /customers?q=&sort=revenue&page=` | Customer accounts with paid orders and revenue |
| `GET /campaigns?channel=whatsapp\|sms\|email&range=` | Channel totals (as Outreach Hub → Reports) and each campaign's numbers |
| `POST /disconnect` | The app forgets the site |

`range`: `today`, `7d`, `this_month`, `last_month`, `30d`, `90d`, `this_year`, `last_year`, `12m`, `all`.
