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

## ৭. লাইসেন্স ড্যাশবোর্ডের সাথে সংযোগ

1. license.geckox.net-এ Super Admin হিসেবে লগইন → System Settings → WooCommerce → নতুন secret তৈরি করুন (একবারই দেখায়, কপি করুন)।
2. ওয়েবসাইটের অ্যাডমিনে Settings → License → Enable, Base URL `https://license.geckox.net`, secret পেস্ট করুন → "Test connection & fetch product codes"।
3. Jobwork ও Grocery-র মতো প্ল্যানভিত্তিক সাবস্ক্রিপশন প্রোডাক্ট বিক্রি করতে ড্যাশবোর্ডে একটা ছোট প্যাচ লাগাতে হবে। বিস্তারিত: [integrations/license-dashboard/README.md](integrations/license-dashboard/README.md)।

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

## ৯. Cron

কোনো cron বাধ্যতামূলক নয় (ইমেইল সাথে সাথে যায়)। চাইলে hPanel → Advanced → Cron Jobs-এ প্রতি মিনিটে যোগ করতে পারেন:
`cd ~/domains/geckox.net/geckox && php artisan schedule:run >> /dev/null 2>&1`

---

## English summary

1. hPanel: PHP 8.3+, a new MySQL database (separate from the license dashboard's), SSH on.
2. Clone into `~/domains/geckox.net/geckox`, `composer install --no-dev -o`, and symlink `public_html` → `geckox/public`. Without SSH, run `scripts/build-release.sh` locally and upload the zip into `public_html`; the root `.htaccess` serves `public/` and blocks everything else.
3. Create `.env` from the block above (`APP_DEBUG=false`, MySQL, Hostinger SMTP, `QUEUE_CONNECTION=sync`).
4. `php artisan geckox:install --email=you@geckox.net` then `php artisan optimize`.
5. In `/panel`: set General, Payment (EPS keys, real bKash/Nagad numbers), License (shop secret), Tracking, and give every product plan a price and make it Active.
6. Test EPS in sandbox first, then switch to live.
7. License dashboard: generate the shop secret, paste it in Settings → License, and apply the dashboard patch for plan-based subscriptions.
