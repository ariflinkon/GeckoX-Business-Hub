# GeckoX website (geckox.net)

Company website for **GeckoX Studio** (marketing) and **GeckoX Technology** (software, apps and SaaS products), with its own admin panel.

- **Stack:** Laravel 13, Filament 5 admin, Blade + Tailwind CSS v4. Runs on PHP 8.3+ with MySQL/MariaDB, so it fits Hostinger shared hosting. Built CSS/JS are committed, so the server never needs Node.
- **Languages:** English and Bangla. Visitors from Bangladesh get Bangla by default, everyone else English (country from Cloudflare's header or a cached IP lookup). Visitors can switch at any time, and every text field in the admin has an English and a Bangla box.
- **Admin (`/panel`, set by `ADMIN_PATH`):** pages with a block page builder, menus, services, products and plans, case studies, blog, careers, testimonials, client logos, team, FAQs, leads, orders, ad campaigns, newsletter subscribers, redirects and users. Settings cover the brand and theme colours and fonts, language rules, tracking pixels, payments, the license dashboard, SEO and e-mail.
- **Tracking:** Meta Pixel + Conversions API, Google Tag Manager / GA4 / Google Ads, TikTok Pixel + Events API. Browser and server events share an event ID so they are de-duplicated. UTM tags and click IDs are saved on every lead and order, and the Campaigns screen shows leads, sales and revenue per `utm_campaign`.
- **Payments:** EPS (Easy Payment System) online payments, and bKash/Nagad "send money + Transaction ID" with admin verification. Prices are in BDT, with an optional USD display.
- **Licenses:** a paid order calls the GeckoX License Dashboard (license.geckox.net) over its signed shop API and the key is shown and e-mailed to the customer. Renewals extend the customer's existing license. See [integrations/license-dashboard](integrations/license-dashboard/README.md).

## Local development

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan geckox:install --email=you@example.com      # migrations, starter content, admin account
npm install && npm run dev                               # or npm run build
php artisan serve
```

Open http://127.0.0.1:8000 for the site and http://127.0.0.1:8000/panel for the admin. Add `?lang=bn` or `?lang=en` to any URL to switch language.

After changing CSS or Blade classes, run `npm run build` and commit `public/build`.

## Deploying

See [DEPLOY.md](DEPLOY.md) for Hostinger shared hosting (Bangla and English).
