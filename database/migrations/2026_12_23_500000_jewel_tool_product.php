<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Jewellery Shop Manager under Products, Cloud software, in the new niche "Jewellery & gold": product page
 * /jewellery-shop-software, three packages for 1, 6 and 12 months and a 14-day free trial of Pro. Prices and texts are starting
 * values, edited in Admin → Catalog → Products. The product is made hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-jewel';

    private const SLUG = 'jewellery-shop-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'GeckoX Jewellery Shop Manager';

    public function up(): void
    {
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');

        [$en, $bn, $icon] = ProductNicheDefaults::NICHES['jewellery'];
        DB::table('product_niches')->insertOrIgnore([
            'slug' => 'jewellery', 'name' => $json($raw($en, $bn)), 'icon' => $icon, 'sort' => 1 + (int) DB::table('product_niches')->max('sort'), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->where('menu', 'products')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'jewellery')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('GeckoX Jewellery Shop Manager', 'জেকোএক্স স্বর্ণের দোকান ম্যানেজার')),
            'tagline' => $json($raw(
                'Know how much gold you have, who holds it, and what you really earned.',
                'কত স্বর্ণ আছে, কার কাছে আছে, আর আসলে কত লাভ হলো, সব এক জায়গায়।',
            )),
            'features' => $json([
                $feature('adjustments-horizontal', $raw('Rates and rules that stay current', 'রেট ও নিয়ম সব সময় হালনাগাদ'), $raw('Gold rate, VAT, minimum making charge and the deduction on old gold are kept with their dates. A new rate reaches every open screen, and an old memo keeps the rules of its own day.', 'স্বর্ণের রেট, ভ্যাট, সর্বনিম্ন মজুরি ও পুরোনো স্বর্ণের কর্তন তারিখসহ রাখা থাকে। নতুন রেট সব খোলা স্ক্রিনে চলে যায়, আর পুরোনো মেমো থাকে তার নিজের দিনের নিয়মে।')),
                $feature('scale', $raw('Two ledgers: taka and gold', 'দুই খাতা: টাকা ও স্বর্ণ'), $raw('Every karigar, wholesale party and safe has a balance in taka and one in gold, side by side. Both always add up.', 'প্রতিটি কারিগর, পাইকারি পার্টি ও সিন্দুকের টাকার হিসাব আর স্বর্ণের হিসাব পাশাপাশি। দুটোই সব সময় মেলে।')),
                $feature('chart-bar', $raw('Real profit', 'আসল লাভ'), $raw('Profit from making charge and profit from the metal are shown apart, and a rise in the price is never counted as profit.', 'মজুরির লাভ আর স্বর্ণের লাভ আলাদা দেখায়। শুধু দাম বাড়লে সেটা লাভ বলে ধরা হয় না।')),
                $feature('shield-check', $raw('Catches theft and mistakes', 'চুরি ও ভুল ধরে'), $raw('The scale is compared with the tag, the tray with its list, and a karigar\'s loss with the limit. You are told at once when a memo is voided.', 'পাল্লার ওজন ট্যাগের সাথে, ট্রে তালিকার সাথে আর কারিগরের ঘাটতি সীমার সাথে মেলায়। কেউ মেমো বাতিল করলে সাথে সাথে আপনি জানেন।')),
                $feature('arrows-right-left', $raw('Memo with old gold', 'পুরোনো স্বর্ণ বদলে মেমো'), $raw('Scan the tag, weigh the old gold, and the memo is ready with the right deduction. In ana and roti and in grams.', 'ট্যাগ স্ক্যান করুন, পুরোনো স্বর্ণ ওজন দিন, সঠিক কর্তনসহ মেমো তৈরি। আনা-রতি ও গ্রাম দুই হিসাবেই।')),
                $feature('wrench-screwdriver', $raw('Karigar, orders and repairs', 'কারিগর, অর্ডার ও মেরামত'), $raw('Gold given, pieces received, loss and wages in one book. Orders by delivery date, repairs with weight in and out.', 'কত স্বর্ণ দিলেন, কত গহনা এলো, খাদ ও মজুরি এক খাতায়। অর্ডার ডেলিভারির তারিখ ধরে, মেরামত ওজন মেপে।')),
                $feature('building-storefront', $raw('Retail, wholesale and branches', 'খুচরা, পাইকারি ও শাখা'), $raw('Goods on approval, rate fixing later, and transfers between branches that count only when the other side has received them.', 'জাকড়ে মাল দেওয়া, পরে রেট ফিক্স করা, আর এক শাখা থেকে অন্য শাখায় পাঠানো। অপর পাশ বুঝে নিলে তবেই হিসাবে ওঠে।')),
                $feature('signal-slash', $raw('Works on a weak network', 'নেট দুর্বল হলেও চলে'), $raw('The counter goes on making memos without a connection. They go by themselves when it returns.', 'নেট না থাকলেও কাউন্টারে মেমো হয়। নেট ফিরলে নিজে থেকেই চলে যায়।')),
            ]),
            'faqs' => $json([
                $faq($raw('Does GeckoX hold my money or gold?', 'আমার টাকা বা স্বর্ণ কি GeckoX-এর কাছে থাকে?'), $raw('No. Payments go to your own cash, bank or bKash. GeckoX only keeps the account.', 'না। টাকা যায় আপনার নিজের ক্যাশ, ব্যাংক বা বিকাশে। GeckoX শুধু হিসাব রাখে।')),
                $faq($raw('What happens when BAJUS changes the rate?', 'বাজুস রেট বদলালে কী হয়?'), $raw('The new rate comes to your shop with its start time. You choose whether it is taken by itself or asks you first, and you can set your own rate. GeckoX enters the published notices; it is not part of BAJUS.', 'নতুন রেট শুরুর সময়সহ আপনার দোকানে চলে আসে। নিজে থেকে বসবে না আগে জিজ্ঞেস করবে, তা আপনি ঠিক করেন। চাইলে নিজের রেটও দিতে পারেন। প্রকাশিত নোটিশ দেখে GeckoX রেট তোলে, GeckoX বাজুসের অংশ নয়।')),
                $faq($raw('Do my salesmen need an account?', 'সেলসম্যানের কি অ্যাকাউন্ট লাগবে?'), $raw('No. You send a link, and they set a 6-digit PIN. A salesman never sees your cost, profit or the balance of a karigar.', 'না। আপনি একটি লিংক পাঠাবেন, তাঁরা ৬ সংখ্যার PIN দিয়ে ঢুকবেন। কেনা দাম, লাভ বা কারিগরের হিসাব সেলসম্যান দেখতে পান না।')),
                $faq($raw('Can I bring my old khata?', 'পুরোনো খাতার হিসাব আনা যাবে?'), $raw('Yes. Stock, dues, gold with karigars and parties go in as opening balances, by hand or from an Excel template. Mistakes are shown by row before anything is saved.', 'যাবে। স্টক, বকেয়া, কারিগর ও পার্টির কাছে থাকা স্বর্ণ শুরুর হিসাব হিসেবে হাতে বা Excel ছকে দেওয়া যায়। সেভ হওয়ার আগেই কোন সারিতে কী ভুল তা দেখায়।')),
                $faq($raw('Which printer and scale do I need?', 'কোন প্রিন্টার ও পাল্লা লাগবে?'), $raw('Memos print on A4, A5 or an 80 mm thermal printer. A barcode scanner works like a keyboard. Weight can always be typed by hand.', 'মেমো A4, A5 বা ৮০ মিমি থার্মাল প্রিন্টারে ছাপে। বারকোড স্ক্যানার কিবোর্ডের মতো কাজ করে। ওজন সব সময় হাতেও লেখা যায়।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still read, print and download everything. Only new work stops until you renew.', 'আগের সব হিসাব দেখা, প্রিন্ট ও ডাউনলোড করা যাবে। শুধু নতুন কাজ বন্ধ থাকবে, নবায়ন করলে আবার চালু হবে।')),
            ]),
            'landing' => $json([
                ['type' => 'jewel_sample', 'data' => []],
                ['type' => 'product_features', 'data' => ['heading' => $raw('From the morning rate to the night count', 'সকালের রেট থেকে রাতের হিসাব মেলানো পর্যন্ত')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Jewellery shop software for Bangladesh', 'স্বর্ণের দোকানের হিসাবের সফটওয়্যার'), 'description' => $raw(
                'Gold rate, memos with old gold, stock by tag, karigar gold and wages, wholesale and real profit for jewellers in Bangladesh. In Bangla.',
                'স্বর্ণের রেট, পুরোনো স্বর্ণসহ মেমো, ট্যাগ ধরে স্টক, কারিগরের স্বর্ণ ও মজুরি, পাইকারি ও আসল লাভ। বাংলায়, জুয়েলারি দোকানের জন্য।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 540, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $product = $existing->id;
            $this->fill($existing, $content);
        }
        $this->plans($product, $raw, $json);
        Menu::flush();
    }

    /** @param array<string, mixed> $content */
    private function fill(object $product, array $content): void
    {
        $set = array_filter($content, fn (string $column) => in_array($product->$column ?? null, [null, '', '[]', '{}', 'null'], true), ARRAY_FILTER_USE_KEY);
        // The name, category and address the sync chose by itself. After go-live, or once edited, they stay.
        $name = json_decode((string) $product->name, true);
        $madeBySync = ! $product->is_active && ($name['en'] ?? null) === self::SHELL_NAME && ($name['bn'] ?? null) === self::SHELL_NAME;
        if ($madeBySync) {
            $set['name'] = $content['name'];
            $set['product_category_id'] = $content['product_category_id'];
            if (preg_match('/^geckox-jewellery-shop-manager(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
                $set['slug'] = self::SLUG;
            }
        }
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
    }

    private function plans(int $product, Closure $raw, Closure $json): void
    {
        $line = fn (bool $included, string $en, string $bn) => ['text' => $raw($en, $bn), 'included' => $included];
        $always = [
            $line(true, 'Rate, rules, memos, old gold and night count', 'রেট, নিয়ম, মেমো, পুরোনো স্বর্ণ ও রাতের গণনা'), $line(true, 'Tags, orders, repairs and dues', 'ট্যাগ, অর্ডার, মেরামত ও বকেয়া'),
            $line(true, 'Works without a network at the counter', 'নেট ছাড়াও কাউন্টার চলে'), $line(true, 'WhatsApp and SMS from your own phone', 'নিজের ফোন থেকে WhatsApp ও SMS'),
        ];
        $extras = fn (bool $pro, bool $business) => [
            $line($pro, 'Karigars with gold and wage balances', 'কারিগরের স্বর্ণ ও মজুরির হিসাব'), $line($pro, "Customer's private page and rate alert", 'কাস্টমারের নিজের পাতা ও রেট অ্যালার্ট'),
            $line($pro, 'Your own logo, no GeckoX mark', 'নিজের লোগো, GeckoX-এর নাম থাকে না'), $line($business, 'Wholesale: approval, rate fixing, two balances', 'পাইকারি: জাকড়, রেট ফিক্স, দুই হিসাব'),
        ];
        $tiers = [
            'starter' => [$raw('Starter', 'দোকান'), $raw('For one retail shop', 'একটি খুচরা দোকানের জন্য'), [599, 3199, 5990], [
                $line(true, 'Up to 1,000 tagged pieces, 3 staff', '১,০০০টি পর্যন্ত ট্যাগ করা গহনা, ৩ জন কর্মী'), $line(true, '1 branch, 1 GB', '১টি শাখা, ১ GB'), ...$always, ...$extras(false, false)]],
            'pro' => [$raw('Pro', 'শোরুম'), $raw('For a showroom with karigars', 'কারিগরসহ শোরুমের জন্য'), [1299, 6999, 12990], [
                $line(true, 'Up to 5,000 tagged pieces, 10 staff', '৫,০০০টি পর্যন্ত ট্যাগ করা গহনা, ১০ জন কর্মী'), $line(true, '2 branches, 300 messages a month, 5 GB', '২টি শাখা, মাসে ৩০০ মেসেজ, ৫ GB'), ...$always, ...$extras(true, false)]],
            'business' => [$raw('Business', 'পাইকারি'), $raw('For wholesalers and chains', 'পাইকার ও একাধিক শাখার জন্য'), [2999, 15999, 29990], [
                $line(true, 'Unlimited pieces, 30 staff', 'গহনার সীমা নেই, ৩০ জন কর্মী'), $line(true, '5 branches, 1,000 messages a month, 20 GB', '৫টি শাখা, মাসে ১,০০০ মেসেজ, ২০ GB'), ...$always, ...$extras(true, true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false,
            'features' => $json([$line(true, 'Everything in Pro for 14 days', '১৪ দিন Pro-র সব সুবিধা'), $line(true, 'Up to 5,000 tagged pieces', '৫,০০০টি পর্যন্ত ট্যাগ করা গহনা'), ...$always, ...$extras(true, false)]), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($tiers as $code => [$name, $summary, $prices, $features]) {
                $this->plan($product, [
                    'name' => $json($name), 'summary' => $json($summary), 'price_bdt' => $prices[array_search($months, [1, 6, 12], true)], 'billing_period' => $period,
                    'license_plan' => $code, 'license_months' => $months, 'is_trial' => false, 'is_popular' => $code === 'pro', 'features' => $json($features), 'sort' => $sort++,
                ]);
            }
        }
    }

    /** Adds a plan, or fills the hidden one without a price that the sync made. A plan someone priced or switched on is left alone. */
    private function plan(int $product, array $row): void
    {
        $row += ['requires_license' => true, 'license_hosting' => 'cloud', 'is_active' => true, 'updated_at' => now()];
        $same = DB::table('plans')->where(['product_id' => $product, 'license_plan' => $row['license_plan'], 'is_trial' => $row['is_trial']])
            ->when(! $row['is_trial'], fn ($query) => $query->where('license_months', $row['license_months']))->first();
        if ($same === null) {
            DB::table('plans')->insert($row + ['product_id' => $product, 'created_at' => now()]);
        } elseif (! $same->is_active && (float) $same->price_bdt === 0.0 && $same->features === null) {
            DB::table('plans')->where('id', $same->id)->update($row);
        }
    }

    public function down(): void
    {
        // Orders and licences may point at this product, so it is only hidden.
        DB::table('products')->where('license_product_code', self::CODE)->update(['is_active' => false]);
        Menu::flush();
    }
};
