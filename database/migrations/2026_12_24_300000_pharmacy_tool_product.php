<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pharmacy Counter under Products, Cloud software: product page /pharmacy-software, three packages for 1, 6 and 12 months and a
 * 7-day free trial of Pro. The page shows real screens of the tool and opens its demo shop, which needs no sign-in. Prices and
 * texts are starting values, edited in Admin → Catalog → Products. The product is made hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-pharmacy';

    private const SLUG = 'pharmacy-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Pharmacy Counter';

    public function up(): void
    {
        ProductNicheDefaults::apply();                             // the niche for pharmacies may not be there yet
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $step = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $picture = fn (string $name) => '/images/tools/'.self::CODE."/$name.jpg";
        $demo = rtrim((string) config('tools.'.self::CODE.'.url'), '/').'/demo';

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'medical')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Pharmacy Counter', 'ফার্মেসি কাউন্টার')),
            'tagline' => $json($raw(
                'Counter, expiry, buying, registers and accounts of a pharmacy in one place. Sales go on when the internet is off.',
                'ফার্মেসির কাউন্টার, মেয়াদ, কেনা, রেজিস্টার ও হিসাব এক জায়গায়। ইন্টারনেট না থাকলেও বিক্রি চলে।',
            )),
            'features' => $json([
                $feature('shopping-cart', $raw('Sell by strip or by tablet', 'পাতা বা ট্যাবলেট ধরে বিক্রি'), $raw('Type 2p for two strips or 7 for seven tablets. The cut strip on the shelf goes first.', '2p লিখলে দুই পাতা, 7 লিখলে সাতটি ট্যাবলেট। তাকের কাটা পাতা আগে যায়।')),
                $feature('calendar-days', $raw('Nothing expired is sold', 'মেয়াদ শেষ হলে বিক্রি বন্ধ'), $raw('The batch that ends first is offered first. An expired batch cannot be sold, also without internet.', 'যে ব্যাচের মেয়াদ আগে শেষ, সেটাই আগে আসে। মেয়াদ শেষ ব্যাচ বিক্রি করা যায় না, ইন্টারনেট না থাকলেও না।')),
                $feature('clipboard-document-check', $raw('Registers write themselves', 'রেজিস্টার নিজে থেকে লেখা হয়'), $raw('Antibiotics, controlled medicines and prescriptions go into their registers with the sale.', 'অ্যান্টিবায়োটিক, নিয়ন্ত্রিত ওষুধ ও প্রেসক্রিপশন বিক্রির সঙ্গেই নিজের রেজিস্টারে ওঠে।')),
                $feature('truck', $raw('Buying and company claims', 'কেনা ও কোম্পানির দাবি'), $raw('What to buy, from whom and at what last price. Expired goods, bonuses and returns stay open until the company settles them.', 'কী কিনবেন, কার কাছ থেকে, গতবার কত দামে। মেয়াদ শেষ মাল, বোনাস ও ফেরত কোম্পানি না মেটানো পর্যন্ত খোলা থাকে।')),
                $feature('banknotes', $raw('The real profit', 'আসল লাভ'), $raw('Cost, discount, loss by expiry and expenses are taken off. Each figure opens into the entries behind it.', 'কেনা দাম, ছাড়, মেয়াদের লোকসান ও খরচ বাদ দিয়ে লাভ। প্রতিটি অঙ্কের পেছনের হিসাব খুলে দেখা যায়।')),
                $feature('lock-closed', $raw('What the patient told stays closed', 'রোগীর কথা গোপন থাকে'), $raw('Illness, allergy, phone and prescription are kept encrypted. No message ever names a medicine.', 'রোগ, অ্যালার্জি, ফোন ও প্রেসক্রিপশন এনক্রিপ্ট করে রাখা হয়। কোনো বার্তায় ওষুধের নাম যায় না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I try it before I open an account?', 'অ্যাকাউন্ট খোলার আগে দেখা যাবে?'), $raw('Yes. The demo shop opens without signing in and holds invented names and medicines. Every visitor uses the same shop, so write nothing real there.', 'যাবে। নমুনা দোকান login ছাড়াই খোলে, ভেতরের নাম ও ওষুধ সব বানানো। সবাই একই দোকান দেখে, তাই সেখানে আসল কোনো তথ্য লিখবেন না।')),
                $faq($raw('What happens when the internet goes?', 'ইন্টারনেট চলে গেলে কী হবে?'), $raw('A counter that has been opened before keeps selling. Its bills go up by themselves when the line is back.', 'যে কাউন্টার আগে একবার খোলা হয়েছে সেটি বিক্রি চালিয়ে যায়। লাইন ফিরলে বিলগুলো নিজে থেকেই চলে যায়।')),
                $faq($raw('Does it tell the dose or check interactions?', 'এটা কি ডোজ বলে বা ওষুধের মিথস্ক্রিয়া ধরে?'), $raw('It never makes up a dose. Interactions are checked only when a data set with a source is loaded. Until then the screen says that nothing is checked.', 'ডোজ কখনো বানিয়ে বলে না। মিথস্ক্রিয়া ধরে শুধু সূত্রসহ তথ্যভাণ্ডার বসানো থাকলে। না থাকলে স্ক্রিনেই লেখা থাকে যে যাচাই চালু নেই।')),
                $faq($raw('I have my list in Excel. Can I bring it?', 'আমার তালিকা Excel-এ আছে। আনা যাবে?'), $raw('Yes. Medicines, batches, dues of customers and suppliers come in from Excel, and you see every faulty line before it is saved.', 'যাবে। ওষুধ, ব্যাচ, ক্রেতার বাকি ও সরবরাহকারীর পাওনা Excel থেকে আনা যায়, আর জমা হওয়ার আগেই ভুল লাইনগুলো দেখা যায়।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that new sales stop, but everything old, the registers and the download of your own data stay open.', 'আরও ৭ দিন সময় পাবেন। এরপর নতুন বিক্রি বন্ধ থাকে, কিন্তু পুরোনো সবকিছু, রেজিস্টার ও নিজের তথ্য নামানো চালু থাকে।')),
                $faq($raw('Who sees the data of my shop?', 'আমার দোকানের তথ্য কে দেখে?'), $raw('You and the staff you allow. Support can look only after you agree, for 24 hours, without changing anything, and patient data stays covered.', 'আপনি ও যাদের অনুমতি দেবেন তারা। সাপোর্ট দেখতে পারে শুধু আপনি রাজি হলে, ২৪ ঘণ্টার জন্য, কিছু না বদলে। রোগীর তথ্য তখনও ঢাকা থাকে।')),
            ]),
            'landing' => $json([
                ['type' => 'media_text', 'data' => [
                    'heading' => $raw('You see which strip you are cutting', 'কোন পাতা কাটছেন, চোখের সামনে'),
                    'body' => $raw('<p>The strip on the screen looks like the strip in your hand. The cut one empties first, and the drawing shows on which shelf it lies.</p>', '<p>স্ক্রিনের পাতাটি হাতের পাতার মতোই। কাটা পাতা আগে শেষ হয়, আর কোন তাকে আছে সেটা ছবিতেই দেখা যায়।</p>'),
                    'image' => $picture('strips'), 'image_side' => 'right',
                    'button_label' => $raw('Open the demo shop', 'নমুনা দোকান খুলে দেখুন'), 'button_url' => $demo,
                ]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $raw('Real screens, with an invented shop', 'আসল স্ক্রিন, বানানো দোকান'), 'images' => [
                    ['image' => $picture('counter'), 'caption' => $raw('The counter: strips, batch and place on the shelf', 'কাউন্টার: পাতা, ব্যাচ ও কোন তাকে আছে')],
                    ['image' => $picture('expiry'), 'caption' => $raw('The expiry shelves: one shelf for each month', 'মেয়াদের তাক: প্রতি মাসের জন্য একটি তাক')],
                    ['image' => $picture('inspection'), 'caption' => $raw('The inspection file: licences, pharmacist and registers in one PDF', 'পরিদর্শনের ফাইল: লাইসেন্স, ফার্মাসিস্ট ও রেজিস্টার এক PDF-এ')],
                    ['image' => $picture('today'), 'caption' => $raw('The owner\'s Today: sales, real profit and what needs a look', 'মালিকের "আজ": বিক্রি, আসল লাভ আর যা দেখতে হবে')],
                ]]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'steps', 'data' => ['background' => 'surface', 'heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    $step('clipboard-document-list', $raw('Bring your medicines', 'ওষুধের তালিকা আনুন'), $raw('Pick them from the central list or bring your Excel file.', 'কেন্দ্রীয় তালিকা থেকে বেছে নিন, অথবা নিজের Excel ফাইল আনুন।')),
                    $step('calendar-days', $raw('Write batch and expiry', 'ব্যাচ ও মেয়াদ লিখুন'), $raw('Shelf by shelf, while the shop is open.', 'এক তাক করে, দোকান খোলা রেখেই।')),
                    $step('banknotes', $raw('Start selling', 'বিক্রি শুরু করুন'), $raw('Memo, stock, register and accounts are written together.', 'মেমো, মজুদ, রেজিস্টার ও হিসাব একসঙ্গে লেখা হয়ে যায়।')),
                ]]],
                ['type' => 'product_pricing', 'data' => ['heading' => $raw('Three packages', 'তিনটি প্যাকেজ'), 'text' => $raw('The rules of law and safety are in every package. The packages differ in branches, counters, staff, wholesale, delivery and central buying.', 'আইন ও নিরাপত্তার নিয়ম সব প্যাকেজেই আছে। তফাত শাখা, কাউন্টার, কর্মী, পাইকারি, ডেলিভারি ও কেন্দ্রীয় কেনায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['heading' => $raw('Sell something in the demo shop', 'নমুনা দোকানে একটা বিক্রি করে দেখুন'), 'text' => $raw('No sign-in and nothing to install.', 'login লাগে না, কিছু বসাতেও হয় না।'), 'primary_label' => $raw('Open the demo shop', 'নমুনা দোকান খুলুন'), 'primary_url' => $demo]],
            ]),
            'seo' => $json(['title' => $raw('Pharmacy software for Bangladesh', 'বাংলাদেশের ফার্মেসির সফটওয়্যার'), 'description' => $raw(
                'Counter, batches and expiry, registers, prescriptions, buying and accounts for pharmacies in Bangladesh. Sells without internet. Open the demo shop without signing in.',
                'বাংলাদেশের ফার্মেসির কাউন্টার, ব্যাচ ও মেয়াদ, রেজিস্টার, প্রেসক্রিপশন, কেনা ও হিসাব। ইন্টারনেট ছাড়াও বিক্রি চলে। login ছাড়াই নমুনা দোকান দেখুন।',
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
            if (preg_match('/^geckox-pharmacy(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        // What the law and safety ask for is in every package and is named first.
        $always = [
            $line(true, 'Expiry stop, registers, prescription rules and inspection file', 'মেয়াদ শেষে বিক্রি বন্ধ, রেজিস্টার, প্রেসক্রিপশনের নিয়ম ও পরিদর্শনের ফাইল'),
            $line(true, 'Buying, dues, accounts and sales without internet', 'কেনা, বাকি, হিসাব ও ইন্টারনেট ছাড়া বিক্রি'), $line(true, 'Your own data to download at any time', 'নিজের তথ্য যেকোনো সময় নামানো'),
        ];
        $extras = fn (bool $pro, bool $chain) => [
            $line($pro, 'Wholesale and home delivery', 'পাইকারি ও হোম ডেলিভারি'),
            $line($chain, 'Central buying and branches side by side', 'কেন্দ্রীয় কেনা ও শাখার তুলনা'),
        ];
        $tiers = [
            'starter' => [$raw('Starter', 'স্টার্টার'), $raw('For a shop with one counter', 'এক কাউন্টারের দোকানের জন্য'), [499, 2690, 4790], [$line(true, '1 branch, 1 counter, 3 staff', '১ শাখা, ১ কাউন্টার, ৩ কর্মী'), ...$always, ...$extras(false, false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For a busy shop', 'ব্যস্ত দোকানের জন্য'), [1299, 6990, 12490], [$line(true, '1 branch, 4 counters, 15 staff', '১ শাখা, ৪ কাউন্টার, ১৫ কর্মী'), ...$always, ...$extras(true, false)]],
            'chain' => [$raw('Chain', 'চেইন'), $raw('For several branches', 'কয়েকটি শাখার জন্য'), [2999, 16190, 28790], [$line(true, 'Branches, counters and staff as you need', 'যত শাখা, কাউন্টার ও কর্মী দরকার'), ...$always, ...$extras(true, true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('7-day free trial', '৭ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false,
            'features' => $json([$line(true, 'Everything in Pro for 7 days', '৭ দিন Pro-র সব সুবিধা'), ...$always, ...$extras(true, false)]), 'sort' => $sort++,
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
