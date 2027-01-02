<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SajGhor under Products, Cloud software: product page /cosmetics-shop-software, packages for the phone app, the cloud or both for 1, 6 and
 * 12 months, and a 14-day free trial of both. The limits here are those of the licence panel and the prices are only the ones to begin with; Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-cosmetics';

    private const SLUG = 'cosmetics-shop-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'SajGhor';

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
            'product_niche_id' => DB::table('product_niches')->where('slug', 'cosmetics')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'সাজঘর')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Every shade, every expiry date, every paper and the real profit of a cosmetics shop. For shops, wholesalers, Facebook sellers and importers.',
                'কসমেটিকস দোকানের প্রতিটি শেড, মেয়াদ, কাগজ আর আসল লাভের হিসাব। খুচরা, পাইকারি, Facebook পেজ ও আমদানি, সবার জন্য।',
            )),
            'features' => $json([
                $feature('swatch', $raw('A palette instead of a list', 'তালিকা নয়, শেডের প্যালেট'), $raw('Tap the shade you see. Each has its own stock and price, and when one is gone the nearest colours in stock come up.', 'চোখে দেখা রঙে চাপ দিন। প্রতি শেডের আলাদা স্টক ও দাম। একটা শেষ হলে স্টকে থাকা কাছের রং সামনে আসে।')),
                $feature('calendar-days', $raw('The expiry shelf', 'মেয়াদের তাক'), $raw('What ends in which month, and how much money lies in it. The batch that ends first is sold first, and an expired one cannot be sold by anybody.', 'কোন মাসে কোন পণ্যের মেয়াদ শেষ আর তাতে কত টাকা আটকে আছে। আগে শেষ হবে এমন ব্যাচ আগে বিক্রি হয়, মেয়াদ শেষ হলে কেউই বিক্রি করতে পারে না।')),
                $feature('document-check', $raw('Papers ready for an inspection', 'পরিদর্শনের কাগজ হাতের কাছে'), $raw('Importer, sticker, voucher and MRP of every batch, in one folder and on A4. What is missing is shown too.', 'প্রতি ব্যাচের আমদানিকারক, স্টিকার, ভাউচার ও MRP এক ফোল্ডারে, A4 কাগজেও। কী বাকি আছে তাও দেখায়।')),
                $feature('shield-exclamation', $raw('Banned products stop at the counter', 'নিষিদ্ধ পণ্য বিক্রিতে আটকায়'), $raw('Published notices are compared with your stock. What matches is held, with a link to the notice.', 'প্রকাশিত নোটিশের সাথে আপনার স্টক মেলানো হয়। মিললে বিক্রি বন্ধ, নোটিশের লিংকসহ।')),
                $feature('tag', $raw('Bargaining with a limit', 'দরদামের সীমা'), $raw('Staff see "yes" or "ask the owner", never what it cost. The owner says yes from his phone.', 'কর্মচারী দেখে শুধু "দেওয়া যাবে" বা "মালিকের অনুমতি লাগবে", কেনা দাম নয়। মালিক ফোন থেকেই অনুমতি দেন।')),
                $feature('truck', $raw('From an inbox message to the courier money', 'ইনবক্সের মেসেজ থেকে COD-র টাকা'), $raw('Paste the message and the order is written. Pack by scanning the shade, and see what each courier still owes.', 'মেসেজ পেস্ট করলেই অর্ডার তৈরি। শেড স্ক্যান করে প্যাক, আর কোন কুরিয়ারের কাছে কত টাকা বাকি তাও জানা।')),
                $feature('user-group', $raw('The shade a customer took last time', 'কাস্টমার আগেরবার কোন শেড নিয়েছিলেন'), $raw('With its number, points, dues and a reminder near the day it runs out.', 'নম্বরসহ শেড কার্ড, পয়েন্ট, বাকি, আর শেষ হওয়ার কাছাকাছি সময়ে মনে করানো।')),
                $feature('chart-bar', $raw('The real profit of a brand', 'ব্র্যান্ডের আসল লাভ'), $raw('After free pieces, discounts, testers, expired and returned goods.', 'ফ্রি পিস, ছাড়, টেস্টার, মেয়াদ শেষ ও ফেরতের ক্ষতি বাদ দিয়ে।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the cloud. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Selling, taking money, counting stock and printing go on, and all is synced when the connection is back. If two phones sold the same last piece, the owner is told.', 'বিক্রি, টাকা নেওয়া, স্টক গোনা ও প্রিন্ট চলবে। নেট এলে সব নিজে থেকে সিঙ্ক হয়। দুই ফোনে একই শেষ পিস বিক্রি হলে মালিককে জানানো হয়।')),
                $faq($raw('I only sell on Facebook. Is it for me?', 'আমার শুধু Facebook পেজ। আমার জন্য চলবে?'), $raw('Yes. Choose "online" at the start and you see orders, packing, couriers and COD. Shop, wholesale and import can be added any time.', 'চলবে। শুরুতে "অনলাইন" বাছলে অর্ডার, প্যাকিং, কুরিয়ার ও COD সামনে থাকবে। দোকান, পাইকারি বা আমদানি পরে যেকোনো সময় যোগ করা যায়।')),
                $faq($raw('Do I have to type every product?', 'সব পণ্য কি হাতে লিখতে হবে?'), $raw('No. Choose from the ready list, or bring in an Excel file. You write the price and the pieces, for only you know them.', 'না। তৈরি তালিকা থেকে টিক দিয়ে বাছুন বা Excel থেকে আনুন। দাম আর পিস আপনি লিখবেন, কারণ সেটা শুধু আপনিই জানেন।')),
                $faq($raw('Does the software say a product is genuine?', 'সফটওয়্যার কি বলে দেয় পণ্য আসল?'), $raw('No. It keeps the proof you have: importer, voucher, sticker and lot. The QR on a receipt shows what the shop has written, and says so.', 'না। আপনার হাতে থাকা প্রমাণগুলো গুছিয়ে রাখে: আমদানিকারক, ভাউচার, স্টিকার ও ব্যাচ। রসিদের QR-এ দোকানের দেওয়া তথ্যই দেখা যায়, সেটা লেখাও থাকে।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You are told in time. After that everything can still be opened and exported; only new entries stop.', 'আগে থেকে কয়েকবার জানানো হয়। এরপর পুরোনো সব দেখা ও নামানো যাবে, শুধু নতুন এন্ট্রি বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('Sold all day, and the drawer of old stock keeps growing?', 'সারাদিন বিক্রি, তবু পুরোনো মালের ড্রয়ার ভরছেই?'),
                    'before_label' => $raw('With a book', 'খাতার হিসাবে'), 'after_label' => $raw('With SajGhor', 'সাজঘরে'),
                    'problems' => [
                        $line('Forty shades of one lipstick, and nobody knows which is left', 'এক লিপস্টিকের চল্লিশ শেড, কোনটা আছে কেউ জানে না'),
                        $line('The date is noticed when it is over', 'মেয়াদ চোখে পড়ে শেষ হওয়ার পরে'),
                        $line('An inspector asks for the voucher, and the drawer is turned over', 'পরিদর্শনে ভাউচার চাইলে পুরো ড্রয়ার উল্টাতে হয়'),
                        $line('The courier paid, but for which parcels?', 'কুরিয়ার টাকা দিয়েছে, কিন্তু কোন কোন পার্সেলের?'),
                        $line('A discount was given and the piece was sold at a loss', 'ছাড় দিতে দিতে কেনা দামের নিচে বিক্রি'),
                    ],
                    'solutions' => [
                        $line('A palette with the stock of every shade', 'প্রতি শেডের স্টকসহ প্যালেট'),
                        $line('Told 180, 90, 60 and 30 days before', '১৮০, ৯০, ৬০ ও ৩০ দিন আগে জানানো'),
                        $line('Papers of every batch in one folder', 'প্রতি ব্যাচের কাগজ এক ফোল্ডারে'),
                        $line('COD matched parcel by parcel', 'পার্সেল ধরে ধরে COD মেলানো'),
                        $line('A lowest price that staff cannot pass', 'কর্মচারী পার হতে পারে না এমন সর্বনিম্ন দাম'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Find the shade with your eyes', 'চোখে দেখে শেড বাছুন'),
                    'body' => $raw('<p>Scan, search or tap the colour. A sale by shade takes four presses, and one with a scanner is done in seconds.</p>', '<p>স্ক্যান করুন, খুঁজুন বা রঙে চাপ দিন। শেড বেছে বিক্রি চার চাপেই শেষ, স্ক্যানারে আরও তাড়াতাড়ি।</p>'),
                    'points' => [$line('By touch on the phone, by keyboard on the computer', 'ফোনে টাচ, কম্পিউটারে কিবোর্ড'), $line('Split payment, dues, exchange of a shade', 'ভাগ করে পেমেন্ট, বাকি ও শেড বদল')],
                    'image' => $picture('sell'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('Which month takes how much', 'কোন মাসে কত টাকার মাল যাবে'),
                    'body' => $raw('<p>The shelf shows what ends when, at the price you paid. A discount or a return to the supplier is suggested while there is still time.</p>', '<p>কোন মাসে কী শেষ হচ্ছে, আপনার কেনা দামে। সময় থাকতেই ছাড় বা সরবরাহকারীকে ফেরতের কথা মনে করায়।</p>'), 'points' => [],
                    'image' => $picture('expiry'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('The back of the box, kept', 'বাক্সের পেছনের লেখা, গুছিয়ে রাখা'),
                    'body' => $raw('<p>Lot, dates, MRP and importer of every batch look like the label on the packet, so a gap is seen at once.</p>', '<p>ব্যাচ, তারিখ, MRP ও আমদানিকারক প্যাকেটের লেবেলের মতোই সাজানো। কোন ঘর খালি, এক নজরে বোঝা যায়।</p>'), 'points' => [],
                    'image' => $picture('papers'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the counter, the page and the owner', 'কাউন্টার, পেজ আর মালিক, সবার জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')],
                    ['icon' => 'swatch', 'title' => $raw('Tick your products', 'পণ্যে টিক দিন'), 'text' => $raw('From the ready list or Excel. Write the price and the pieces.', 'তৈরি তালিকা বা Excel থেকে। দাম আর পিস লিখুন।')],
                    ['icon' => 'check-circle', 'title' => $raw('Make the first sale', 'প্রথম বিক্রি করুন'), 'text' => $raw('Choose the shade, take the money, give the receipt.', 'শেড বাছুন, টাকা নিন, রসিদ দিন।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone app, cloud or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Take what your shop uses.', 'দোকানে যা লাগে সেটুকুই নিন।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, nothing is deleted. Old bills, dues and reports can still be opened and exported.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। পুরোনো বিল, বাকি ও রিপোর্ট দেখা ও নামানো যায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('See what is about to expire in your shop', 'আপনার দোকানে কোনটার মেয়াদ শেষ হচ্ছে, আজই দেখুন'), 'text' => $raw('Count one shelf, and the first answer is there.', 'একটা তাক গুনলেই প্রথম উত্তরটা পাবেন।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Cosmetics shop software for Bangladesh: shades, expiry, POS, COD', 'কসমেটিকস দোকানের সফটওয়্যার: শেড, মেয়াদ, বিক্রি, COD ও লাভ'), 'description' => $raw(
                'Stock by shade, expiry dates, papers of every batch, sales, dues, Facebook orders and courier money for cosmetics shops in Bangladesh. Phone app and cloud, in Bangla. 14 days free.',
                'শেড ধরে স্টক, মেয়াদ, ব্যাচের কাগজ, বিক্রি, বাকি, Facebook অর্ডার ও কুরিয়ারের টাকার হিসাব এক জায়গায়। বাংলায়, মোবাইল অ্যাপ ও কম্পিউটারে। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 620, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^(geckox-cosmetics|sajghor)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Shades, expiry, papers, sales, online orders, wholesale, import, dues, staff and reports', 'শেড, মেয়াদ, কাগজ, বিক্রি, অনলাইন অর্ডার, পাইকারি, আমদানি, বাকি, কর্মচারী ও রিপোর্ট');
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Cloud version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $packages = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For a small shop or a Facebook page', 'ছোট দোকান বা Facebook পেজের জন্য'), [299, 1690, 2990],
                [$all, $app, ['included' => false] + $web, $line('1 branch, 3 people, 3 devices', '১টি শাখা, ৩ জন, ৩টি ডিভাইস'), $line('3,000 shades and sizes', '৩,০০০ শেড ও সাইজ'), $line('2 GB for pictures', 'ছবির জন্য ২ GB')]],
            'web' => [$raw('Cloud only', 'শুধু ক্লাউড'), $raw('For a counter with a computer', 'কাউন্টারে কম্পিউটার থাকলে'), [499, 2790, 4990],
                [$all, ['included' => false] + $app, $web, $line('1 branch, 5 people, 5 devices', '১টি শাখা, ৫ জন, ৫টি ডিভাইস'), $line('5,000 shades and sizes', '৫,০০০ শেড ও সাইজ'), $line('5 GB for pictures', 'ছবির জন্য ৫ GB')]],
            'both' => [$raw('Phone app + cloud', 'মোবাইল + ক্লাউড'), $raw('For a growing shop', 'বড় হতে থাকা দোকানের জন্য'), [699, 3890, 6990],
                [$all, $app, $web, $line('3 branches, 15 people, 15 devices', '৩টি শাখা, ১৫ জন, ১৫টি ডিভাইস'), $line('20,000 shades and sizes', '২০,০০০ শেড ও সাইজ'), $line('10 GB for pictures', 'ছবির জন্য ১০ GB')]],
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
