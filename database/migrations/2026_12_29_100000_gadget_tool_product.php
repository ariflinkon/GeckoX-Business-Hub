<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mobile Shop Manager under Products, Cloud software: product page /mobile-shop-software, packages for the phone app, the web or both for 1, 6 and
 * 12 months, and a 14-day free trial of both. The prices are only the ones to begin with; Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-gadget';

    private const SLUG = 'mobile-shop-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Mobile Shop Manager';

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
            'product_niche_id' => DB::table('product_niches')->where('slug', 'electronics')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'মোবাইল শপ ম্যানেজার')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Scan an IMEI and sell. Stock, NEIR check, warranty, instalments, used phones and repairs for mobile and electronics shops in Bangladesh.',
                'IMEI স্ক্যান করুন, বিক্রি করুন। মোবাইল ও ইলেকট্রনিক্স দোকানের স্টক, NEIR যাচাই, ওয়ারেন্টি, কিস্তি, পুরোনো ফোন ও সার্ভিসিং এক জায়গায়।',
            )),
            'features' => $json([
                $feature('qr-code', $raw('One scan knows what to do', 'এক স্ক্যানেই ঠিক কাজ'), $raw('In stock: sell it. Sold: warranty or return. New: take it in. On the blacklist: a red warning. It works without internet.', 'স্টকে থাকলে বিক্রি, বিক্রি হয়ে থাকলে ওয়ারেন্টি, নতুন হলে স্টকে তোলা, ব্ল্যাকলিস্টে থাকলে লাল সতর্কতা। নেট ছাড়াও চলে।')),
                $feature('shield-check', $raw('NEIR check with proof', 'NEIR যাচাই, প্রমাণসহ'), $raw('The SMS is written for you. Keep the answer, the day and a screenshot, and print it on the memo.', 'KYD SMS তৈরি থাকে, শুধু পাঠান। ফল, তারিখ ও স্ক্রিনশট জমা থাকে, মেমোতেও ছাপা হয়।')),
                $feature('banknotes', $raw('A bill in four steps', 'চার ধাপে মেমো'), $raw('Phone, accessories, gift and exchange on one bill. Cash, bKash, Nagad, Rocket, card and due together. A4, 58 or 80 mm.', 'ফোন, এক্সেসরিজ, গিফট ও এক্সচেঞ্জ এক বিলে। নগদ, বিকাশ, নগদ অ্যাপ, রকেট, কার্ড ও বাকি একসাথে। A4 বা থার্মাল প্রিন্ট।')),
                $feature('clock', $raw('Warranty that counts down', 'ওয়ারেন্টির দিন নিজে গোনে'), $raw('Brand, replacement, shop and parts, each by itself. A QR card for the customer, and claims followed until they are back.', 'ব্র্যান্ড, রিপ্লেসমেন্ট, দোকান ও পার্টসের মেয়াদ আলাদা। কাস্টমারের জন্য QR কার্ড, আর ক্লেইম কোথায় আটকে আছে তার হিসাব।')),
                $feature('identification', $raw('Used phones, bought safely', 'পুরোনো ফোন নিরাপদে কেনা'), $raw('NID, live photo, signature and a deed as PDF. Kept sealed, and every look at them is written down.', 'NID, লাইভ ছবি, সই ও অঙ্গীকারনামার PDF। সব তালাবদ্ধ থাকে, কে কখন দেখল তাও লেখা থাকে।')),
                $feature('calendar-days', $raw('Instalments on time', 'কিস্তি সময়মতো'), $raw('The whole sum before signing, a calendar in red, yellow and green, and a list for the collector that works offline.', 'চুক্তির আগেই মোট টাকা, লাল-হলুদ-সবুজ ক্যালেন্ডার, আর আদায়কারীর অফলাইন তালিকা ও রসিদ।')),
                $feature('wrench-screwdriver', $raw('Repairs the customer can follow', 'রিপেয়ার, কাস্টমার নিজেই দেখে'), $raw('Job card, parts from stock, commission and a link where the customer sees the state and agrees to the cost.', 'জব কার্ড, স্টক থেকে পার্টস, টেকনিশিয়ানের কমিশন, আর লিংকে অবস্থা দেখা ও খরচের হ্যাঁ/না।')),
                $feature('chart-bar', $raw('The real profit', 'আসল লাভ'), $raw('Each phone by what it really cost. Staff never see the buying price, not even in the data.', 'প্রতিটি ফোনের লাভ তার নিজের কেনা দামে। স্টাফ কেনা দাম দেখে না, তাদের ফোনে পাঠানোই হয় না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the web version. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Scanning, selling, printing and collecting go on. It is sent when the connection is back. If one phone was sold twice meanwhile, the owner sees it in a list.', 'স্ক্যান, বিক্রি, প্রিন্ট ও আদায় চলবে, নেট এলে নিজে থেকেই সিঙ্ক হবে। এর মধ্যে একই ফোন দুই জায়গায় বিক্রি হলে মালিক তা সংঘর্ষের তালিকায় দেখবেন।')),
                $faq($raw('How is NEIR checked?', 'NEIR যাচাই কীভাবে হয়?'), $raw('With the SMS or the portal of BTRC: the message is written and you send it from your own phone. You keep the result here. We do not promise what BTRC answers.', 'BTRC-এর SMS বা পোর্টাল দিয়ে। মেসেজ তৈরি থাকে, আপনি নিজের ফোন থেকে পাঠান, ফল এখানে রাখেন। BTRC কী উত্তর দেবে তা আমাদের হাতে নেই।')),
                $faq($raw('I have my stock in Excel.', 'আমার স্টক Excel-এ আছে।'), $raw('Bring in goods, IMEIs, customers and dues from Excel or CSV. Rows with a mistake are shown apart, so you can correct them.', 'Excel বা CSV থেকে পণ্য, IMEI, কাস্টমার ও বাকি একবারেই আনা যায়। ভুল সারিগুলো আলাদা দেখায়, ঠিক করে আবার আনবেন।')),
                $faq($raw('Can the staff see my profit?', 'স্টাফ কি আমার লাভ দেখবে?'), $raw('Only when you allow it. Everybody has a PIN and sees what belongs to their work.', 'আপনি অনুমতি না দিলে না। সবার আলাদা PIN, যার যার কাজটুকুই দেখে।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that you can see and export stock, warranties and instalments, but not write new entries.', 'আরও ৭ দিন সময় পাবেন। এরপর স্টক, ওয়ারেন্টি ও কিস্তির সব তথ্য দেখা ও নামানো যাবে, নতুন এন্ট্রি বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('Phones worth lakhs, and the account in a khata?', 'লাখ টাকার ফোন, অথচ হিসাব খাতায়?'),
                    'before_label' => $raw('With a book', 'খাতার হিসাবে'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('Which dealer did this phone come from? Nobody remembers', 'এই ফোন কোন ডিলারের, কারও মনে নেই'),
                        $line('The customer says there is warranty, and the memo is lost', 'কাস্টমার বলে ওয়ারেন্টি আছে, মেমো হারিয়ে গেছে'),
                        $line('A used phone turns out to be stolen, and there is no proof', 'পুরোনো ফোন চোরাই বের হলো, হাতে কোনো প্রমাণ নেই'),
                        $line('Instalments are late, and nobody noticed', 'কিস্তি দেরি হচ্ছে, খেয়াল করেনি কেউ'),
                        $line('Sales are good, but how much was profit?', 'বিক্রি ভালো, কিন্তু লাভ কত হলো?'),
                    ],
                    'solutions' => [
                        $line('Scan the IMEI and see its whole life', 'IMEI স্ক্যান করলেই পুরো ইতিহাস'),
                        $line('Warranty found in seconds by IMEI, phone or QR', 'IMEI, ফোন নম্বর বা QR দিয়ে কয়েক সেকেন্ডে ওয়ারেন্টি'),
                        $line('A signed deed with NID and photo, kept sealed', 'NID, ছবি ও সইসহ অঙ্গীকারনামা, তালাবদ্ধ'),
                        $line('Today\'s collections and late ones on the first screen', 'আজকের আদায় ও দেরি প্রথম স্ক্রিনেই'),
                        $line('The real profit of every phone', 'প্রতিটি ফোনের আসল লাভ'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Sell with a scanner and the keyboard', 'স্ক্যানার আর কিবোর্ডেই পুরো বিক্রি'),
                    'body' => $raw('<p>Goods on the left, the bill on the right. Scan, take the money, print. No mouse needed.</p>', '<p>বামে পণ্য, ডানে বিল। স্ক্যান করুন, টাকা নিন, প্রিন্ট দিন। মাউস ধরতেই হয় না।</p>'),
                    'points' => [$line('A phone that was sold cannot be sold again', 'বিক্রি হওয়া IMEI আবার বিক্রি হয় না'), $line('Under the lowest price only with the PIN of the owner', 'সর্বনিম্ন দামের নিচে গেলে মালিকের PIN লাগে')],
                    'image' => $picture('sell'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('What has to be done today', 'আজ কী কী করতে হবে'),
                    'body' => $raw('<p>Instalments to collect, phones to check, repairs that are ready and claims that are stuck. The owner sees it from anywhere.</p>', '<p>কিস্তি আদায়, যাচাই বাকি ফোন, রেডি রিপেয়ার আর আটকে থাকা ক্লেইম। মালিক দূরে থেকেও দেখেন।</p>'), 'points' => [],
                    'image' => $picture('home'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Every phone like the sticker on its box', 'প্রতিটি ফোন, বক্সের স্টিকারের মতো'),
                    'body' => $raw('<p>Model, RAM and storage, colour, both IMEIs, NEIR, warranty and the whole history on one page.</p>', '<p>মডেল, RAM/ROM, রং, দুই IMEI, NEIR, ওয়ারেন্টি আর কেনা থেকে ক্লেইম পর্যন্ত ইতিহাস এক পাতায়।</p>'), 'points' => [],
                    'image' => $picture('phone'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the counter, the workshop and the owner', 'কাউন্টার, সার্ভিসিং আর মালিক, সবার জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')],
                    ['icon' => 'qr-code', 'title' => $raw('Take in the stock', 'স্টক তুলুন'), 'text' => $raw('Scan a whole carton in one go, or bring in your Excel file.', 'এক কার্টনের সব IMEI একটানা স্ক্যান করুন, বা Excel ফাইল আনুন।')],
                    ['icon' => 'check-circle', 'title' => $raw('Make the first memo', 'প্রথম মেমো কাটুন'), 'text' => $raw('Scan, take the money, print or send it on WhatsApp.', 'স্ক্যান, টাকা, তারপর প্রিন্ট বা WhatsApp।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone app, web or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Take what your shop uses.', 'দোকানে যা লাগে সেটুকুই নিন।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, nothing is deleted. Old stock, warranties and instalments can still be opened and exported.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। পুরোনো স্টক, ওয়ারেন্টি ও কিস্তির তথ্য দেখা ও নামানো যায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Write the next phone you sell here', 'পরের ফোনটা এখানেই বিক্রি করে দেখুন'), 'text' => $raw('A few phones are enough to see the difference.', 'কয়েকটা ফোন তুললেই পার্থক্যটা বুঝবেন।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Mobile shop software for Bangladesh: IMEI, NEIR, warranty and instalments', 'মোবাইল ও ইলেকট্রনিক্স দোকানের সফটওয়্যার: IMEI, NEIR, ওয়ারেন্টি, কিস্তি'), 'description' => $raw(
                'Stock by IMEI, NEIR check, POS and memo, warranty claims, used phones, instalments and repairs for shops in Bangladesh. Phone app and web, in Bangla. 14 days free.',
                'IMEI ধরে স্টক, NEIR যাচাই, POS ও মেমো, ওয়ারেন্টি ক্লেইম, পুরোনো ফোন, কিস্তি ও সার্ভিসিং। বাংলায়, মোবাইল অ্যাপ ও কম্পিউটারে। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 570, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^(geckox-gadget|mobile-shop-manager)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Stock, NEIR, sales, warranty, instalments, used phones, repairs and reports', 'স্টক, NEIR, বিক্রি, ওয়ারেন্টি, কিস্তি, পুরোনো ফোন, রিপেয়ার ও রিপোর্ট');
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Web version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $packages = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For a shop that runs on phones', 'ফোনেই যে দোকান চলে'), [399, 2190, 3990],
                [$all, $app, ['included' => false] + $web, $line('1 branch, 3 people, 3 devices', '১টি শাখা, ৩ জন, ৩টি ডিভাইস'), $line('2 GB for pictures', 'ছবির জন্য ২ GB')]],
            'web' => [$raw('Web only', 'শুধু ক্লাউড'), $raw('For a counter with a computer', 'কাউন্টারে কম্পিউটার থাকলে'), [499, 2690, 4990],
                [$all, ['included' => false] + $app, $web, $line('1 branch, 5 people, 5 devices', '১টি শাখা, ৫ জন, ৫টি ডিভাইস'), $line('5 GB for pictures', 'ছবির জন্য ৫ GB')]],
            'both' => [$raw('Phone app + web', 'মোবাইল + ক্লাউড'), $raw('For a growing shop', 'বড় হতে থাকা দোকানের জন্য'), [699, 3790, 6990],
                [$all, $app, $web, $line('3 branches, 15 people, 15 devices', '৩টি শাখা, ১৫ জন, ১৫টি ডিভাইস'), $line('10 GB for pictures', 'ছবির জন্য ১০ GB')]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('The phone app and the web version', 'মোবাইল অ্যাপ ও ক্লাউড, দুটোই')), 'price_bdt' => 0, 'billing_period' => 'one_time',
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
