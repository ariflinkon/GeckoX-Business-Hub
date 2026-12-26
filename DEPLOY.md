# Hostinger শেয়ার্ড হোস্টিংয়ে ডিপ্লয় (geckox.net)

এই গাইডটা Hostinger-এর শেয়ার্ড হোস্টিংয়ের জন্য (Premium/Business প্ল্যান)। সার্ভারে Node লাগবে না, কারণ CSS/JS আগে থেকেই বিল্ড করা আছে।
English summary at the end.

## ১. hPanel-এ প্রস্তুতি

1. **PHP ভার্সন:** hPanel → Websites → geckox.net → Advanced → PHP Configuration থেকে **PHP 8.3** (বা নতুন) বেছে নিন। Extensions-এ `intl`, `fileinfo`, `pdo_mysql`, `mbstring`, `openssl`, `zip` চালু আছে কিনা দেখুন।
2. **ডাটাবেস:** Databases → MySQL Databases থেকে নতুন ডাটাবেস ও ইউজার তৈরি করুন (যেমন `u612047205_site`)। লাইসেন্স ড্যাশবোর্ডের ডাটাবেস **আলাদা থাকবে**, সেটা ব্যবহার করবেন না।
3. **SSH:** Advanced → SSH Access থেকে SSH চালু করুন। ইনস্টলের একটা ধাপে এটা লাগবে।

## ২. কোড সার্ভারে তোলা

**পদ্ধতি A (প্রস্তাবিত, SSH + Git):**

```bash
cd ~/domains/geckox.net
git clone https://github.com/ariflinkon/GeckoX-Business-Hub.git geckox
cd geckox
composer install --no-dev --optimize-autoloader
```

তারপর `public_html` কে প্রজেক্টের `public` ফোল্ডারের দিকে নির্দেশ করান (পুরোনো public_html-এ কিছু থাকলে আগে ব্যাকআপ নিন):

```bash
cd ~/domains/geckox.net
mv public_html public_html_old
ln -s ~/domains/geckox.net/geckox/public public_html
```

**পদ্ধতি B (SSH ছাড়া ফাইল আপলোড):** নিজের কম্পিউটারে `bash scripts/build-release.sh` চালালে `release/geckox-website.zip` তৈরি হয় (vendor সহ)। File Manager দিয়ে zip-এর `geckox` ফোল্ডারের ভেতরের সবকিছু `public_html`-এ আপলোড করে extract করুন। রুটের `.htaccess` সব রিকোয়েস্ট `public/` ফোল্ডারে পাঠায় এবং `.env` সহ বাকি ফাইল ওয়েব থেকে বন্ধ রাখে।

## ৩. `.env` ফাইল

প্রজেক্ট ফোল্ডারে `.env.example` কপি করে `.env` বানান এবং এই মানগুলো দিন:

```dotenv
APP_NAME=GeckoX
APP_ENV=production
APP_DEBUG=false
APP_URL=https://geckox.net
APP_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u612047205_site
DB_USERNAME=u612047205_site
DB_PASSWORD=আপনার-ডাটাবেস-পাসওয়ার্ড

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
FILAMENT_FILESYSTEM_DISK=public_uploads

MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=hello@geckox.net
MAIL_PASSWORD=ইমেইল-পাসওয়ার্ড
MAIL_FROM_ADDRESS=hello@geckox.net
MAIL_FROM_NAME=GeckoX
```

`.env` কখনো GitHub-এ দেবেন না।

## ৪. ইনস্টল

SSH-এ প্রজেক্ট ফোল্ডারে:

```bash
php artisan geckox:install --email=আপনার-ইমেইল --name="আপনার নাম"
php artisan optimize
```

এটা অ্যাপ কী তৈরি করে, টেবিল বানায়, শুরুর পেজ/সার্ভিস/প্রোডাক্ট যোগ করে এবং অ্যাডমিন অ্যাকাউন্ট খোলে (পাসওয়ার্ড জিজ্ঞেস করবে)। এরপর `https://geckox.net/panel`-এ লগইন করুন।

`storage` ও `bootstrap/cache` ফোল্ডারে লেখার অনুমতি লাগবে (Hostinger-এ সাধারণত আগে থেকেই থাকে; না থাকলে `chmod -R 775 storage bootstrap/cache`)।

## ৫. অ্যাডমিনে যা সেট করতে হবে (লাইভের আগে)

| জায়গা | কী করবেন |
|---|---|
| Settings → General | লোগো, ফোন, WhatsApp, ঠিকানা, সোশ্যাল লিংক, ট্রেড লাইসেন্স নম্বর |
| Settings → Appearance | থিম কালার ও ফন্ট (প্রিসেট থেকেও নেওয়া যায়) |
| Settings → Payment | EPS-এর Merchant ID, Store ID, Username, Password, Hash Key। bKash/Nagad-এর আসল নম্বর বসান (এখন `01XXXXXXXXX` আছে) |
| Settings → License | ড্যাশবোর্ডের shop secret বসিয়ে "Test connection" চাপুন (নিচে দেখুন) |
| Settings → Tracking | Meta Pixel ID + CAPI token, GA4/GTM, Google Ads, TikTok Pixel + Events token |
| Catalog → Products | প্রতিটা SaaS প্রোডাক্টের প্ল্যানে দাম বসিয়ে **Active** করুন। এখন সব প্ল্যান বন্ধ আছে কারণ দাম আপনাকে ঠিক করতে হবে |
| Catalog → Products → Meta Ads Management | প্যাকেজের দাম (৳১৫,০০০ / ৳৩০,০০০ / ৳৬০,০০০) প্রস্তাবিত, দেখে ঠিক করুন |
| Pages | Privacy, Terms, Refund পেজগুলো আইনগতভাবে একবার পড়ে নিন |

## ৬. EPS টেস্ট (প্রথমে sandbox)

1. Settings → Payment-এ **Sandbox mode** চালু রেখে EPS থেকে পাওয়া sandbox তথ্য দিন, **Enable EPS** চালু করুন।
2. "Test EPS login" চাপুন। সফল হলে টোকেন পাওয়া গেছে।
3. ১০ টাকার একটা টেস্ট প্ল্যান বানিয়ে সাইট থেকে কিনুন। EPS পেজে পেমেন্ট শেষে আপনাকে `/payment/eps/success`-এ ফেরত আনবে, সাইট EPS-এর কাছে আবার যাচাই করে অর্ডার Paid করবে।
4. সব ঠিক থাকলে Sandbox বন্ধ করে live তথ্য দিন।

EPS-এর API আমরা তাদের পাবলিক SDK থেকে মিলিয়ে বানিয়েছি। sandbox-এ কিছু না মিললে EPS-এর ডকুমেন্টেশন পাঠালে ঠিক করে দেব।

## ৭. লাইসেন্স সার্ভারের সাথে সংযোগ (License Panel 2.0, Store API)

1. license.geckox.net-এ Super Admin হিসেবে লগইন → System → geckox.net Store → Create API key। Key ID (`gxk_…`) আর secret (`gxs_…`) কপি করুন (secret একবারই দেখায়)। চাইলে key-টা geckox.net সার্ভারের IP-তে সীমাবদ্ধ করুন।
2. একই পেজে Webhook URL দিন `https://geckox.net/api/license/webhook` → Create secret → signing secret (`whsec_…`) কপি করুন। প্যানেলের cron (৫ মিনিট পরপর `bin/cron.php`) চালু থাকতে হবে, না হলে webhook আবার পাঠানো হয় না।
3. ওয়েবসাইটের অ্যাডমিনে Settings → License server → Driver "Store API", Key ID, secret ও webhook secret পেস্ট করে Save → "Test connection" → "Sync products now"।
4. সিঙ্ক হওয়া নতুন প্রোডাক্ট ও প্ল্যান লুকানো থাকে, দাম ০। Products-এ দাম দিন, তারপর Visible / On sale চালু করুন।
5. স্টাফদের এক ক্লিকে লাইসেন্স প্যানেলে যাওয়ার জন্য প্যানেলের Settings-এ "Website sign-in" চালু করুন (দুই পাশেই একই ইমেইলের অ্যাডমিন থাকতে হবে)।

সবচেয়ে নিরাপদ হলো secret-গুলো সার্ভারের `.env`-এ রাখা: `GX_STORE_KEY_ID`, `GX_STORE_SECRET`, `GX_WEBHOOK_SECRET`। `.env`-এ থাকলে অ্যাডমিনের ঘরগুলো উপেক্ষা হয়। অ্যাডমিনে দিলে সেগুলো APP_KEY দিয়ে এনক্রিপ্ট করে রাখা হয়।

## ৮. পরে আপডেট করা

```bash
cd ~/domains/geckox.net/geckox
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

ডিসেম্বর ২০২৬-এর বড় আপডেটের পর একবার চালাবেন: `php artisan geckox:contacts`। এটা পুরনো গ্রাহক, লিড আর নিউজলেটারের তালিকা থেকে মার্কেটিং কন্টাক্ট তালিকা তৈরি করে। অ্যাডমিনের Marketing → Contacts → More → "Build list from existing data" বাটনেও একই কাজ হয়।

## ৯. Cron (এখন বাধ্যতামূলক)

hPanel → Advanced → Cron Jobs-এ প্রতি মিনিটে একটা কাজ যোগ করুন:
`cd ~/domains/geckox.net/geckox && php artisan schedule:run >> /dev/null 2>&1`

এটা যা চালায়: ইমেইল, SMS ও হোয়াটসঅ্যাপ ক্যাম্পেইন আর অটোমেশন সীমা মেনে পাঠানো (প্রতি মিনিটে), SMS কিউ রক্ষণাবেক্ষণ (প্রতি মিনিটে), অসম্পূর্ণ চেকআউটের রিমাইন্ডার (৫ মিনিট পরপর), ব্যর্থ লাইসেন্স ডেলিভারি আবার চেষ্টা (১০ মিনিট পরপর), লাইসেন্স সার্ভার থেকে প্রোডাক্ট সিঙ্ক (প্রতি ঘণ্টায়), মেয়াদ শেষের আগে রিনিউ রিমাইন্ডার ইমেইল ও SMS (প্রতিদিন সকাল ১০টা), পুরনো কনভার্সন লগ মোছা (প্রতিদিন)। `QUEUE_CONNECTION=database` হলে কিউ-ও এখান থেকে চলে।

## ১০. Google ও Facebook দিয়ে এক ক্লিকে সাইন আপ

অ্যাডমিনে Settings → Sign-in খুলুন। সেখানে যে Callback URL দেখাবে সেটা নিচের জায়গায় বসাতে হবে।
- Google: Google Cloud Console → APIs & Services → Credentials → Create OAuth client ID (Web application) → Authorised redirect URIs-এ Callback URL দিন → Client ID ও secret অ্যাডমিনে দিন → চালু করুন।
- Facebook: developers.facebook.com → Create app → Facebook Login → Valid OAuth Redirect URIs-এ Callback URL দিন → App ID ও secret অ্যাডমিনে দিন → চালু করুন। অ্যাপটি Live মোডে নিতে হবে।

সাইন আপ বা লগইনে কখনো ফোন ভেরিফিকেশন বা SMS কোড লাগে না।

## ১১. নিজস্ব SMS গেটওয়ে (শুধু প্রোমোশনাল SMS)

1. Outreach Hub → Settings → "Send SMS" চালু করুন; মেসেজের লেখা Outreach Hub → Templates-এ।
2. Outreach Hub → SMS & WhatsApp senders → Add SMS phone → Pair phone → অ্যাপ দিয়ে QR স্ক্যান করুন।
3. অ্যাপের API: [docs/sms-gateway-api.md](docs/sms-gateway-api.md)।

## ১২. ইমেইল মার্কেটিং (Brevo, SendLayer, নিজস্ব SMTP)

1. Settings → Marketing e-mail-এ মূল সার্ভিস আর বিকল্প (fallback) বেছে নিন। Brevo বা SendLayer-এর API key সেখানেই দিন। key এনক্রিপ্ট হয়ে জমা থাকে, কোডে বা `.env`-এ রাখতে হয় না।
2. Hostinger মেইলবক্সের দৈনিক সীমা আছে, তাই নিজস্ব SMTP-তে ডিফল্ট সীমা মিনিটে ১০টা আর দিনে ৭০০টা। বড় ক্যাম্পেইন Brevo বা SendLayer দিয়ে পাঠান।
3. ডোমেইনের DNS-এ SPF, DKIM আর DMARC রেকর্ড যোগ করুন। Brevo ও SendLayer নিজেদের ড্যাশবোর্ডে ঠিক কোন রেকর্ড লাগবে দেখায়। এগুলো ছাড়া মেইল স্প্যামে যাওয়ার সম্ভাবনা বেশি। শুরুতে DMARC `p=none` রাখুন, এক-দুই সপ্তাহ রিপোর্ট দেখে `quarantine` করুন।
4. একই পেজের "Send test e-mail" দিয়ে নিজের ঠিকানায় পরীক্ষা করুন। অটোমেশনগুলো (Welcome, কেনার পর, ফিরিয়ে আনা) আপনি চালু না করা পর্যন্ত বন্ধ থাকে।

## ১৩. নিজস্ব হোয়াটসঅ্যাপ সার্ভার

আপনার নিজের সার্ভার SMS অ্যাপের মতো একই API দিয়ে মেসেজ নেয় আর ডেলিভারি জানায়। Outreach Hub → Settings-এ WhatsApp চালু করুন, তারপর Outreach Hub → SMS & WhatsApp senders → Add WhatsApp number। বিস্তারিত: [docs/whatsapp-gateway-api.md](docs/whatsapp-gateway-api.md)।

## ১৪. লাইভের আগে শেষ যাচাই

- [ ] `.env`-এ `APP_DEBUG=false` আর `APP_ENV=production`
- [ ] আসল টাকায় একটা ছোট কেনাকাটা: পেমেন্ট → লাইসেন্স ইমেইল → কাস্টমার পোর্টালে লাইসেন্স দেখা → অ্যাডমিন থেকে রিফান্ড রেকর্ড
- [ ] একটা কোটেশন নিজের ইমেইলে পাঠিয়ে Accept আর অগ্রিম পেমেন্ট পরীক্ষা
- [ ] পোর্টাল থেকে একটা সাপোর্ট অনুরোধ, অ্যাডমিন থেকে উত্তর, ইমেইল এল কি না
- [ ] Settings → Tracking-এ Meta, TikTok, GA4 আইডি; একটা কেনাকাটার পর Marketing → Conversion log-এ "sent" দেখা
- [ ] Google Search Console আর Bing Webmaster-এ `https://geckox.net/sitemap.xml` জমা
- [ ] SPF, DKIM, DMARC (ওপরে ১২ নম্বর)
- [ ] hPanel-এ স্বয়ংক্রিয় ব্যাকআপ চালু, আর একটা ডাটাবেস ব্যাকআপ নিজের কাছে ডাউনলোড

---

## English summary

1. hPanel: PHP 8.3+, a new MySQL database (separate from the license dashboard's), SSH on.
2. Clone into `~/domains/geckox.net/geckox`, `composer install --no-dev -o`, and symlink `public_html` → `geckox/public`. Without SSH, run `scripts/build-release.sh` locally and upload the zip into `public_html`; the root `.htaccess` serves `public/` and blocks everything else.
3. Create `.env` from the block above (`APP_DEBUG=false`, MySQL, Hostinger SMTP, `QUEUE_CONNECTION=sync`).
4. `php artisan geckox:install --email=you@geckox.net` then `php artisan optimize`.
5. In `/panel`: set General, Payment (EPS keys, real bKash/Nagad numbers), License (shop secret), Tracking, and give every product plan a price and make it Active.
6. Test EPS in sandbox first, then switch to live.
7. License server (Panel 2.0): create a Store API key and webhook (`/api/license/webhook`) in the panel, paste them in Settings → License server, Test, Sync products, then price and publish the synced plans.
8. Cron is required: `* * * * * cd ~/domains/geckox.net/geckox && php artisan schedule:run` (SMS queue, license retries, hourly catalog sync, renewal reminders).
9. One-click sign-in: Settings → Sign-in, paste the shown callback URL into the Google OAuth client and the Facebook app, then their ids and secrets. No phone verification or SMS codes anywhere.
10. Own SMS gateway (promotional SMS only): Outreach Hub → Settings, then pair phones in Outreach Hub → SMS & WhatsApp senders. App API: docs/sms-gateway-api.md.
11. After the December 2026 update: run `php artisan geckox:contacts` once to build the marketing contact list. Cron now also sends campaigns and automations within each provider's limits, unfinished-checkout reminders and renewal e-mails.
12. Marketing e-mail: Settings → Marketing e-mail (Brevo / SendLayer keys are stored encrypted in the admin, never in the repo). Add the SPF, DKIM and DMARC records the provider shows.
13. Own WhatsApp server: same device API as SMS, see docs/whatsapp-gateway-api.md.
14. Before launch: APP_DEBUG=false, one real purchase end to end (payment, license e-mail, portal, refund record), a quotation and a support request round trip, Conversion log shows "sent", sitemap submitted to Search Console and Bing, backups on.

## Construction Management (online tool)

Order: License Panel 2.4.0 first, then this website, then the tool (`docs/GO_LIVE.md` in `Construction-Daily-Log`).

1. Back up the database, upload the release and run `php artisan migrate --force`. It adds two tables (`app_releases`, `tool_audits`) and the hidden product.
2. Put `SITELOG_TOOL_SECRET` in `.env`, the same value as `GECKOX_TOOL_SECRET` in the tool, and run `php artisan config:cache`.
3. Check the prices in Admin, Catalog, Products. Switch the product on only after the tool's live smoke test passed. While it is hidden, saving it in the admin marks it as retired in the License Panel; switching it on makes it active there again.

After that, look at Admin, Products, Construction Management: customers, AI cost, health, app releases and settings of the tool.

To go back: switch the product off. The tables may stay.

## GeckoX Travel (online tool)

Order: License Panel 2.8.0 first, then this website, then the tool (`docs/GO_LIVE.md` in `Travel-and-Umrah-Agency-Software`).

1. Back up the database, upload the release and run `php artisan migrate --force`. It adds one table (`business_profiles`), five empty columns on `users`, the niche and the hidden product.
2. Put `TRAVEL_TOOL_SECRET` in `.env`, the same value as `GECKOX_TOOL_SECRET` in the tool, and run `php artisan config:cache`.
3. Check the prices in Admin, Catalog, Products. Switch the product on only after the tool's smoke test passed.
4. Outreach Hub, Settings: WhatsApp and SMS must be on for the tool's messages. One licence may send 100 a day and all customers of the tool together half of what the senders may send (settings group `tools`), so add senders as agencies come.

## Pharmacy Counter (online tool)

Order: License Panel 2.9.0 first, then this website, then the tool (`docs/guides/deploy.md` in `pharmacy-pos-erp`).

1. Back up the database, upload the release and run `php artisan migrate --force`. It adds only the hidden product and its packages.
2. Put `PHARMACY_TOOL_SECRET` in `.env`, the same value as `TOOL_SECRET` in the tool, and run `php artisan config:cache`.
3. Check the prices in Admin, Catalog, Products: they are starting values. Open the demo shop once from the page.
4. Switch the product on only after a pharmacist and a lawyer have checked what `docs/OPEN-ITEMS.md` of the tool asks them.

To go back: switch the product off.

## Diagnostic & Clinic (online tool)

Order: License Panel 2.11.0 first, then this website, then the tool (`docs/GO_LIVE.md` in `diagnostic-clinic-erp`).

1. Back up the database, upload the release and run `php artisan migrate --force`. It adds only the hidden product and its packages, all without a price and off sale.
2. Put `DIAGNOSTIC_TOOL_SECRET` in `.env`, the same value as `HUB_SECRET` in the tool, and run `php artisan config:cache`.
3. Fill in Admin, Catalog, Diagnostic & Clinic, Prices. Open the demo centre once from the page.
4. The buttons to the demo centre lead to `/diagnostic-demo/demo`, an installation of its own with its own database. Make it as `docs/GO_LIVE.md` of the tool says before the product is switched on.
5. Switch the product on in Admin, Catalog, Products. `docs/OPEN-ITEMS.md` of the tool lists what an expert and a lawyer are still asked to check.

To go back: switch the product off.

## Factory Production & Wages (online tool)

Order: License Panel 2.12.0 first, then this website. The tool runs on its own server, not on this hosting.

1. Back up the database, upload the release and run `php artisan migrate --force`. It adds only the hidden product and a closed free trial.
2. Switching the product on shows its page and menu entry. Until the tool has given its first prices the page only takes enquiries: nothing can be bought, tried or opened.
3. When the tool is live: put its address and secret in `.env` (`KARKHANA_URL`, `KARKHANA_TOOL_SECRET`, the secret being the same as `GECKOX_TOOL_SECRET` there) and run `php artisan config:cache`. The first price table that the scheduler copies opens the sale and the free trial by itself, so enter the real prices in the tool's admin before that.

To go back: switch the product off.

## Grocery & General Store POS (online tool)

The app itself is already installed at geckox.net/grocery. Order: License Panel 2.13.0 first, then this website.

1. Back up the database, update the site and run `php artisan migrate --force`. It adds only the hidden product and its packages.
2. Put `MUDI_TOOL_SECRET` in `.env`, the same value as `GECKOX_TOOL_SECRET` in `grocery-app/.env`, and run `php artisan config:cache` in both.
3. Check the prices in Admin, Catalog, Products: they are starting values. Then switch the product on.

To go back: switch the product off.

## Farm: poultry and dairy (online tool)

Order: License Panel (migration `024_farm_product_and_plans`) first, then this website, then the tool (`docs/GO-LIVE.md` in `poultry-dairy-erp`).

1. Back up the database, upload the release and run `php artisan migrate --force`. It adds the hidden product with its packages, all without a price and off sale, one niche and one empty column on `orders`.
2. Put `FARM_TOOL_SECRET` in `.env`, the same value as `HUB_TOOL_SECRET` in the tool, and run `php artisan config:cache`.
3. Fill in Admin, Catalog, Farm, Prices. A package with phone and web must cost more than each alone; the page refuses it otherwise. The free package is a switch below the table and is off.
4. Admin, Catalog, Farm, Lists: vaccine plans, medicines and breed standards need a source and the name of who approved them. Until then farmers write the days themselves.
5. Switch the product on after that.

To go back: switch the product off.
