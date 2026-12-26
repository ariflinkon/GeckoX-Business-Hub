<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Restaurant & Fast Food under Products, Cloud software: product page /restaurant-software, packages for the phone app, the cloud or both for 1, 6 and
 * 12 months, and a 14-day free trial of both. The prices are only the ones to begin with; Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-resto';

    private const SLUG = 'restaurant-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Restaurant & Fast Food';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $line = fn (string $en, string $bn) => ['text' => $raw($en, $bn)];
        $picture = fn (string $name) => '/images/tools/'.self::CODE."/$name.jpg";

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'restaurants')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'রেস্টুরেন্ট ও ফাস্টফুড')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Order, kitchen ticket, bill, shopping and food cost for restaurants, fast food, cafes, biryani houses and cloud kitchens. See the real profit of every day.',
                'রেস্টুরেন্ট, ফাস্টফুড, ক্যাফে, বিরিয়ানি হাউস ও ক্লাউড কিচেনের অর্ডার, KOT, বিল, বাজার ও খাবারের খরচ। দিনশেষে আসল লাভ কত, তাও।',
            )),
            'features' => $json([
                $feature('bolt', $raw('A sale in three taps', 'তিন ট্যাপে বিক্রি'), $raw('Popular dishes in front, token by itself, cash back counted. It works without internet.', 'জনপ্রিয় খাবার সামনে, টোকেন নিজে থেকে, কত ফেরত তাও হিসাব করা। নেট ছাড়াও চলে।')),
                $feature('fire', $raw('Kitchen screen and paper KOT', 'রান্নাঘরের স্ক্রিন ও কাগজের KOT'), $raw('Each counter its own printer. A late ticket turns dark and rings. How many of one dish are needed is added up.', 'প্রতি কাউন্টারে আলাদা প্রিন্টার। দেরি হলে টিকিট গাঢ় হয়, শব্দ করে। একই আইটেম মোট কয়টি লাগবে তাও দেখায়।')),
                $feature('scale', $raw('What a plate really costs', 'এক প্লেটের আসল খরচ'), $raw('Recipes with units and trimming. When chicken or oil gets dearer, the cost of every dish follows and you get a hint for the price.', 'কাটাছেঁড়ার অপচয়সহ রেসিপি। মুরগি বা তেলের দাম বাড়লে প্রতি আইটেমের খরচ নিজে বদলায়, নতুন দামের পরামর্শও পাবেন।')),
                $feature('shopping-cart', $raw('Tomorrow\'s shopping list', 'আগামীকালের বাজারের তালিকা'), $raw('Made from stock, sales and recipes. The buyer ticks it off on the phone, writes prices and returns the change.', 'স্টক, বিক্রি ও রেসিপি ধরে তালিকা তৈরি। বাজারকারী মোবাইলে দাম লেখেন, রসিদের ছবি তোলেন, বেঁচে যাওয়া টাকা ফেরত দেন।')),
                $feature('document-magnifying-glass', $raw('Delivery platforms, checked', 'ডেলিভারি প্ল্যাটফর্মের টাকা মেলানো'), $raw('Upload the statement. Missing orders and wrong cuts are listed, with a letter ready to send.', 'স্টেটমেন্ট আপলোড করুন। কোন অর্ডারের টাকা আসেনি, কোথায় বেশি কেটেছে তার তালিকা ও আপত্তির চিঠি তৈরি পাবেন।')),
                $feature('qr-code', $raw('Your own order page, no commission', 'নিজের অর্ডার পেজ, কমিশন নেই'), $raw('A link for Facebook and WhatsApp, and a QR menu on every table. Nothing is cooked before you accept.', 'Facebook ও WhatsApp-এ দেওয়ার লিংক, আর প্রতি টেবিলে QR মেনু। আপনি গ্রহণ না করলে রান্নাঘরে যায় না।')),
                $feature('chart-bar', $raw('The real profit of the day', 'প্রতিদিনের আসল লাভ'), $raw('Sales less food, platform cuts, wages and the share of rent. And how much more you have to sell today.', 'বিক্রি থেকে খাবারের খরচ, প্ল্যাটফর্মের কাটা, বেতন ও ভাড়ার দৈনিক ভাগ বাদ। আজ আর কত বিক্রি হলে খরচ উঠবে তাও।')),
                $feature('eye', $raw('Nothing disappears silently', 'চুপচাপ কিছু মোছা যায় না'), $raw('Cancelling needs a reason and a PIN. Closed bills never change. Many cancellations, discounts or missing cash show in one list.', 'বাতিল করতে কারণ ও পিন লাগে, বন্ধ বিল বদলানো যায় না। বেশি বাতিল, বেশি ছাড় বা ক্যাশে কম থাকলে এক তালিকায় দেখা যায়।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the cloud. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Orders, bills, payments, shopping and printing go on. The app sends kitchen tickets over the Wi-Fi of the shop straight to a network printer. All is synced when the connection is back.', 'অর্ডার, বিল, পেমেন্ট, বাজার ও প্রিন্ট চলবে। অ্যাপ দোকানের Wi-Fi দিয়ে সরাসরি নেটওয়ার্ক প্রিন্টারে KOT পাঠায়। নেট এলে সব নিজে থেকে সিঙ্ক হয়।')),
                $faq($raw('Which printers work?', 'কোন প্রিন্টার চলবে?'), $raw('Thermal printers of 58 and 80 mm that speak ESC/POS, by Bluetooth, Wi-Fi/LAN or USB. On a computer the usual print window.', '৫৮ ও ৮০ মিমি থার্মাল প্রিন্টার (ESC/POS), ব্লুটুথ, Wi-Fi/LAN বা USB দিয়ে। কম্পিউটারে সাধারণ প্রিন্টও চলে।')),
                $faq($raw('Is it connected with the delivery platforms?', 'ডেলিভারি প্ল্যাটফর্মের সাথে কি সংযোগ আছে?'), $raw('Not automatically. You write the order in a few taps and upload the statement as Excel or CSV. The comparing is done for you.', 'অটো সংযোগ নেই। কয়েক ট্যাপে অর্ডার লিখবেন, আর স্টেটমেন্ট Excel বা CSV আপলোড করবেন। মেলানোর কাজটা সফটওয়্যার করে।')),
                $faq($raw('Can a waiter see my profit?', 'ওয়েটার কি আমার লাভ দেখবে?'), $raw('No. Recipes, costs and profit are not even sent to a phone without the right.', 'না। রেসিপি, খরচ ও লাভ অনুমতি ছাড়া কারও ফোনে পাঠানোই হয় না।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You are told days before, and an open shift can always be finished. After that you can see and export everything, but not take new orders.', 'কয়েক দিন আগে থেকে জানানো হয়, আর খোলা শিফট শেষ করা যায়। এরপর পুরোনো সব হিসাব দেখা ও নামানো যাবে, নতুন অর্ডার বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('A full house, and at night no profit?', 'সারাদিন ভিড়, রাতে লাভ কোথায়?'),
                    'before_label' => $raw('With a book', 'খাতার হিসাবে'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('The waiter shouts, the kitchen forgets', 'ওয়েটার চেঁচিয়ে বলে, রান্নাঘর ভুলে যায়'),
                        $line('Chicken got dearer, the menu price is the old one', 'মুরগির দাম বেড়েছে, মেনুর দাম সেই পুরোনো'),
                        $line('The platform sent less money, and nobody knows why', 'প্ল্যাটফর্ম টাকা কম দিল, কেন কেউ জানে না'),
                        $line('The pot was empty at two, or half of it was thrown away', 'দুইটায় হাঁড়ি খালি, নয়তো অর্ধেক ফেলা গেল'),
                        $line('Cash is short, and everybody says it was not them', 'ক্যাশে কম, সবাই বলে আমি না'),
                    ],
                    'solutions' => [
                        $line('The order goes from the phone straight to the kitchen', 'ফোন থেকে অর্ডার সোজা রান্নাঘরে'),
                        $line('Cost and profit of each dish follow the market', 'বাজারদরের সাথে প্রতি আইটেমের খরচ ও লাভ বদলায়'),
                        $line('Every missing order and wrong cut in one list', 'না আসা টাকা ও বেশি কাটা এক তালিকায়'),
                        $line('How many plates are left, and how much to cook tomorrow', 'হাঁড়িতে কত প্লেট বাকি, কাল কত রান্না লাগবে'),
                        $line('Each shift closed with counted notes', 'প্রতি শিফটে নোট গুনে ক্যাশ মেলানো'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('One screen for the counter', 'কাউন্টারের জন্য এক স্ক্রিন'),
                    'body' => $raw('<p>Categories on the left, dishes in the middle, the bill on the right. By touch or keyboard.</p>', '<p>বামে ক্যাটাগরি, মাঝে খাবার, ডানে চলতি বিল। টাচ বা কিবোর্ড, দুটোতেই চলে।</p>'),
                    'points' => [$line('Dine-in, parcel, delivery and orders for later', 'ডাইন-ইন, পার্সেল, ডেলিভারি ও প্রি-অর্ডার'), $line('Split the bill, split the payment', 'বিল ভাগ, পেমেন্টও ভাগ')],
                    'image' => $picture('sell'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('The kitchen knows what comes next', 'রান্নাঘর জানে এরপর কী'),
                    'body' => $raw('<p>Every order is a paper ticket with a big number and the minutes that went by. A late one cannot be missed.</p>', '<p>প্রতিটি অর্ডার কাগজের টিকিটের মতো, বড় নম্বর আর কত মিনিট হলো। দেরি হলে চোখ এড়ায় না।</p>'), 'points' => [],
                    'image' => $picture('kitchen'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Your floor, as it is', 'আপনার দোকানের আসল নকশা'),
                    'body' => $raw('<p>Put the tables where they stand. The time and the bill are written on the table itself.</p>', '<p>টেবিল যেখানে আছে সেখানেই বসান। কতক্ষণ বসে আছে আর বিল কত, টেবিলের ওপরেই লেখা থাকে।</p>'), 'points' => [],
                    'image' => $picture('tables'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the counter, the kitchen and the owner', 'কাউন্টার, রান্নাঘর আর মালিক, সবার জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')],
                    ['icon' => 'book-open', 'title' => $raw('Take a ready menu', 'রেডি মেনু নিন'), 'text' => $raw('Choose your kind of shop and only write the prices, or bring in your Excel file.', 'দোকানের ধরন বাছুন, শুধু দাম বসান। Excel থেকেও মেনু আনা যায়।')],
                    ['icon' => 'check-circle', 'title' => $raw('Take the first order', 'প্রথম অর্ডার নিন'), 'text' => $raw('Tap the dishes, take the money, print the bill.', 'খাবারে চাপ দিন, টাকা নিন, বিল দিন।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone app, cloud or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Take what your shop uses.', 'দোকানে যা লাগে সেটুকুই নিন।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, nothing is deleted. Old bills, dues and reports can still be opened and exported.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। পুরোনো বিল, বাকি ও রিপোর্ট দেখা ও নামানো যায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Take the next order here', 'পরের অর্ডারটা এখানেই নিয়ে দেখুন'), 'text' => $raw('One lunch hour is enough to see the difference.', 'এক দুপুরের ভিড়েই পার্থক্যটা বুঝবেন।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Restaurant and fast food software for Bangladesh: POS, KOT, food cost', 'রেস্টুরেন্ট ও ফাস্টফুড সফটওয়্যার: POS, KOT, খাবারের খরচ ও লাভ'), 'description' => $raw(
                'Orders, tables, kitchen screen, bills, recipes, shopping, dues and delivery platform statements for restaurants in Bangladesh. Phone app and cloud, in Bangla. 14 days free.',
                'অর্ডার, টেবিল, রান্নাঘর, বিল, রেসিপি, বাজার, বাকি ও ডেলিভারি প্ল্যাটফর্মের হিসাব এক জায়গায়। বাংলায়, মোবাইল অ্যাপ ও কম্পিউটারে। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 580, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^(geckox-resto|restaurant-fast-food)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
                $set['slug'] = self::SLUG;
            }
        }
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
    }

    private function plans(int $product, Closure $raw, Closure $json): void
    {
        $line = fn (string $en, string $bn, bool $included = true) => ['text' => $raw($en, $bn), 'included' => $included];
        $all = $line('Orders, kitchen, tables, bills, recipes, shopping, platforms, dues, staff and reports', 'অর্ডার, রান্নাঘর, টেবিল, বিল, রেসিপি, বাজার, প্ল্যাটফর্ম, বাকি, স্টাফ ও রিপোর্ট');
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Cloud version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $packages = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For a food cart or a small shop', 'ফুড কার্ট বা ছোট দোকানের জন্য'), [399, 2190, 3990],
                [$all, $app, ['included' => false] + $web, $line('1 branch, 3 people, 3 devices', '১টি শাখা, ৩ জন, ৩টি ডিভাইস'), $line('2 GB for pictures', 'ছবির জন্য ২ GB')]],
            'web' => [$raw('Cloud only', 'শুধু ক্লাউড'), $raw('For a counter with a computer', 'কাউন্টারে কম্পিউটার থাকলে'), [499, 2690, 4990],
                [$all, ['included' => false] + $app, $web, $line('1 branch, 5 people, 5 devices', '১টি শাখা, ৫ জন, ৫টি ডিভাইস'), $line('5 GB for pictures', 'ছবির জন্য ৫ GB')]],
            'both' => [$raw('Phone app + cloud', 'মোবাইল + ক্লাউড'), $raw('For a growing shop', 'বড় হতে থাকা দোকানের জন্য'), [699, 3790, 6990],
                [$all, $app, $web, $line('3 branches, 15 people, 15 devices', '৩টি শাখা, ১৫ জন, ১৫টি ডিভাইস'), $line('10 GB for pictures', 'ছবির জন্য ১০ GB')]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('The phone app and the cloud', 'মোবাইল অ্যাপ ও ক্লাউড, দুটোই')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'both', 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'is_active' => true, 'features' => $json($packages['both'][3]), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($packages as $code => [$name, $summary, $prices, $features]) {
                $this->plan($product, [
                    'name' => $json($name), 'summary' => $json($summary), 'price_bdt' => $prices[[1 => 0, 6 => 1, 12 => 2][$months]], 'billing_period' => $period,
                    'license_plan' => $code, 'license_months' => $months, 'is_trial' => false, 'is_popular' => $code === 'both', 'is_active' => true, 'features' => $json($features), 'sort' => $sort++,
                ]);
            }
        }
    }

    /** Adds a plan, or fills the hidden one without a price that the sync made. A plan someone priced or switched on is left alone. */
    private function plan(int $product, array $row): void
    {
        $row += ['requires_license' => true, 'license_hosting' => 'cloud', 'updated_at' => now()];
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
