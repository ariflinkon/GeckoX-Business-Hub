<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dorji & Tailors under Products, Cloud software: product page /tailor-software, three packages (phone app, cloud, both) for 1, 6 and 12 months
 * and a 14-day free trial of both. The prices are the ones to begin with; from then on Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-dorji';

    private const SLUG = 'tailor-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Dorji & Tailors';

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
            'product_niche_id' => DB::table('product_niches')->where('slug', 'tailoring')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'দর্জি ও টেইলার্স')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw('Measures, orders, tailors and money of a tailor shop, on the phone and on the computer.', 'মাপের খাতা, অর্ডার, কারিগরের মজুরি আর বাকির হিসাব। দর্জি, লেডিস টেইলার্স ও বুটিকের জন্য, মোবাইলে ও কম্পিউটারে।')),
            'features' => $json([
                $feature('pencil-square', $raw('Measures on a drawing', 'ছবিতে চেপে মাপ লেখা'), $raw('Tap the chest, the sleeve or the length on the drawing and type the number, or say it in Bangla. Old measures stay for comparing.', 'পোশাকের ছবিতে বুক, হাতা বা লম্বায় চাপুন, সংখ্যা লিখুন বা বাংলায় বলুন। আগের মাপও থাকে, মিলিয়ে দেখা যায়।')),
                $feature('document-text', $raw('A memo in Bangla', 'বাংলা মেমো'), $raw('On a 2 or 3 inch Bluetooth printer, as PDF or by WhatsApp. The customer scans the QR and sees how the order stands.', '২ ও ৩ ইঞ্চি ব্লুটুথ প্রিন্টারে, PDF বা WhatsApp-এ। কাস্টমার QR স্ক্যান করে অর্ডারের অবস্থা দেখেন।')),
                $feature('queue-list', $raw('From cutting to delivery', 'কাটিং থেকে ডেলিভারি'), $raw('Every garment stands at its own step. Scan the tag and it moves on.', 'প্রতিটি পোশাক কোন ধাপে আছে বোঝা যায়। ট্যাগ স্ক্যান করলেই পরের ধাপে যায়।')),
                $feature('users', $raw('Tailors and their wages', 'কারিগর ও মজুরি'), $raw('Piece rate, salary, khoraki and advances. What each one is owed at the end of the week is already reckoned.', 'পিস-রেট, বেতন, খোরাকি ও দাদন। সপ্তাহ শেষে কার কত পাওনা, আগে থেকেই হিসাব করা।')),
                $feature('calendar-days', $raw('No false promise before Eid', 'ঈদের আগে মিথ্যা তারিখ নয়'), $raw('The calendar shows which day is full, and suggests a date you can keep.', 'কোন দিন ভর্তি ক্যালেন্ডারেই দেখা যায়, আর যে তারিখ রাখা যাবে সেটাই দেখায়।')),
                $feature('banknotes', $raw('Money that is owed', 'বাকির খাতা'), $raw('Advance, part payment, bKash, Nagad, Rocket and cash apart. Who owes how much, with a reminder in one tap.', 'অগ্রিম, আংশিক, বিকাশ, নগদ, রকেট ও ক্যাশ আলাদা। কার কত বাকি, এক চাপে মনে করিয়ে দিন।')),
                $feature('academic-cap', $raw('Uniforms by the hundred', 'একসাথে শত ইউনিফর্ম'), $raw('Names and measures of a whole school from Excel, and a list of who got theirs.', 'পুরো স্কুলের নাম ও মাপ Excel থেকে, আর কে পেয়েছে কে পায়নি তার তালিকা।')),
                $feature('signal-slash', $raw('Works without internet', 'ইন্টারনেট ছাড়াই চলে'), $raw('Orders, measures, money and pictures are kept on the phone and sent when the connection is back.', 'অর্ডার, মাপ, টাকা, ছবি ফোনে থাকে। লাইন এলে নিজে থেকেই চলে যায়।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, for the phone app and the computer. No payment is taken to begin, and nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও কম্পিউটার দুটোই ফ্রি। শুরু করতে টাকা লাগে না, মেয়াদ শেষে নিজে থেকে কোনো টাকাও কাটে না।')),
                $faq($raw('My measures are in old books.', 'আমার মাপ সব পুরোনো খাতায়।'), $raw('Take a picture of the page and keep it with the customer. Write the measures when that customer comes again.', 'খাতার পাতার ছবি তুলে কাস্টমারের সাথে রাখুন। তিনি আবার এলে মাপগুলো লিখে নিন।')),
                $faq($raw('Can my tailors see my prices and customers?', 'কারিগর কি আমার দাম ও কাস্টমারের নম্বর দেখবে?'), $raw('No. A tailor sees only own work, its measures and pictures, and own earnings. Phone numbers, prices and your income are never sent to that phone.', 'না। কারিগর দেখেন শুধু নিজের কাজ, মাপ, ছবি ও নিজের পাওনা। কাস্টমারের ফোন, দাম ও দোকানের আয় তাঁর ফোনে পাঠানোই হয় না।')),
                $faq($raw('Which printer do I need?', 'কোন প্রিন্টার লাগবে?'), $raw('Any 2 or 3 inch thermal printer with Bluetooth, with the Android app. A normal printer works too, or send the memo as a picture.', 'Android অ্যাপে ২ বা ৩ ইঞ্চির ব্লুটুথ থার্মাল প্রিন্টার। সাধারণ প্রিন্টারেও হয়, বা মেমো ছবি করে পাঠান।')),
                $faq($raw('I have two shops and a factory.', 'আমার দুই দোকান ও একটি কারখানা।'), $raw('Add them as branches. Work goes from the shop to the factory, and each has its own reports.', 'শাখা হিসেবে যোগ করুন। দোকান থেকে কারখানায় কাজ পাঠানো যায়, প্রতিটির রিপোর্ট আলাদা।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that you can read and export everything, but not take new orders.', 'আরও ৭ দিন সময় পাবেন। এরপর সব দেখা ও Excel-এ নামানো যাবে, শুধু নতুন অর্ডার নেওয়া বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('The scissors are sharp. The book is not.', 'কাঁচি ধারালো, খাতাটাই এলোমেলো?'),
                    'before_label' => $raw('With a book and memory', 'খাতা আর মনে রাখার ভরসায়'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('The measure book is lost, or the page is torn', 'মাপের খাতা হারায়, পাতা ছিঁড়ে যায়'),
                        $line('The customer comes, the garment is not ready', 'কাস্টমার এসে দেখেন পোশাক হয়নি'),
                        $line('Nobody knows which tailor has the cloth', 'কাপড়টা কোন কারিগরের কাছে, কেউ জানে না'),
                        $line('Quarrels about wages at the end of the week', 'সপ্তাহ শেষে মজুরি নিয়ে ঝামেলা'),
                        $line('More orders before Eid than anybody can sew', 'ঈদের আগে যত অর্ডার নেওয়া হয়, তত সেলাই হয় না'),
                    ],
                    'solutions' => [
                        $line('Every measure is found by the mobile number', 'মোবাইল নম্বর দিলেই সব মাপ সামনে'),
                        $line('The work of today and what is late come first', 'আজকের কাজ আর দেরি হওয়াগুলো সবার আগে'),
                        $line('Tailor, step and shelf stand on every garment', 'প্রতিটি পোশাকে কারিগর, ধাপ ও তাক লেখা'),
                        $line('Wages are written the moment a piece is done', 'কাজ শেষ হলেই মজুরি খাতায় ওঠে'),
                        $line('The day that is full turns red', 'যে দিন ভর্তি, সে দিন লাল'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Tap the place, write the measure', 'যেখানে মাপ, সেখানেই চাপুন'),
                    'body' => $raw('<p>The garment is drawn on the screen. A strange number is noticed at once, and the measure of last time stands beside it.</p>', '<p>স্ক্রিনে পোশাকের ছবি আঁকা। অস্বাভাবিক মাপ হলে সাথে সাথে সতর্ক করে, আগের বারের মাপও পাশে থাকে।</p>'),
                    'points' => [$line('16 kinds of garments are ready, add your own', '১৬ রকমের পোশাক তৈরি আছে, নিজেরটাও যোগ করা যায়'), $line('Measures and pictures of ladies behind a PIN', 'লেডিস মাপ ও ছবি পিন দিয়ে আটকানো')],
                    'image' => $picture('measure'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('The whole workshop on one board', 'পুরো কারখানা এক বোর্ডে'),
                    'body' => $raw('<p>On the computer every garment stands under its step. Drag it to the next one. The calendar beside it shows what goes out on which day.</p>', '<p>কম্পিউটারে প্রতিটি পোশাক তার ধাপের নিচে। টেনে পরের ধাপে নিন। পাশের ক্যালেন্ডারে কোন দিন কী যাবে।</p>'),
                    'points' => [],
                    'image' => $picture('board'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('An order in half a minute', 'আধা মিনিটে অর্ডার'),
                    'body' => $raw('<p>For somebody who came before: one tap brings garment, measures and design. Set the date, take the advance, give the memo.</p>', '<p>আগের কাস্টমার হলে এক চাপে পোশাক, মাপ ও ডিজাইন চলে আসে। তারিখ দিন, অগ্রিম নিন, মেমো দিন।</p>'),
                    'points' => [$line('Memo by printer or WhatsApp', 'মেমো প্রিন্টে বা WhatsApp-এ')],
                    'image' => $picture('order'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What the shop needs all day', 'দোকানে সারাদিন যা লাগে')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail. Say what kind of shop it is.', 'Google, Facebook বা ইমেইল দিয়ে। কী ধরনের দোকান বলুন।')],
                    ['icon' => 'currency-bangladeshi', 'title' => $raw('Look at the prices', 'দামগুলো দেখে নিন'), 'text' => $raw('Garments, measures and wages are filled in. Change what is different in your shop.', 'পোশাক, মাপের ঘর ও মজুরি আগে থেকেই বসানো। আপনার দোকানে যা আলাদা, বদলে নিন।')],
                    ['icon' => 'check-circle', 'title' => $raw('Take the first order', 'প্রথম অর্ডার নিন'), 'text' => $raw('The customer is added on the way.', 'কাস্টমার তখনই যোগ হয়ে যায়।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('The phone, the computer, or both', 'মোবাইল, কম্পিউটার, নাকি দুটোই'), 'subheading' => $raw('Every package has all of the features.', 'সব প্যাকেজে সব ফিচার আছে।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your measure book stays yours', 'আপনার মাপের খাতা আপনারই থাকবে'),
                    'text' => $raw('When a package ends nothing is deleted. You can open and export what you saved, and go on when you renew.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। সব খুলে দেখা ও Excel-এ নামানো যায়, নবায়ন করলে আবার অর্ডার নেওয়া চলবে।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Write the next measure here', 'পরের মাপটা এখানেই লিখে দেখুন'), 'text' => $raw('A few orders are enough to see whether it suits your shop.', 'কয়েকটা অর্ডার নিলেই বুঝবেন আপনার দোকানে চলবে কি না।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Tailor shop software for Bangladesh, app and cloud', 'দর্জি ও টেইলার্স দোকানের সফটওয়্যার, মোবাইল অ্যাপ ও ক্লাউড'), 'description' => $raw('Measure book, orders, tailors’ wages, memos and dues for tailors, ladies tailors and boutiques. In Bangla, works without internet. 14 days free.', 'মাপের খাতা, অর্ডার, কারিগরের মজুরি, বাংলা মেমো ও বাকির হিসাব। দর্জি, লেডিস টেইলার্স ও বুটিকের জন্য, ইন্টারনেট ছাড়াও চলে। ১৪ দিন ফ্রি।')]),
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
            if (preg_match('/^(geckox-dorji|dorji-tailors)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Measures, orders, tailors, memos, stock and reports', 'মাপ, অর্ডার, কারিগর, মেমো, স্টক ও রিপোর্ট');
        $phone = fn (bool $has = true) => $line('Android app, works without internet', 'Android অ্যাপ, ইন্টারনেট ছাড়াও চলে', $has);
        $desk = fn (bool $has = true) => $line('On the computer, with the board', 'কম্পিউটারে, কাজের বোর্ডসহ', $has);
        $packages = [
            'mobile' => [$raw('Mobile', 'মোবাইল'), $raw('For a shop that runs on the phone', 'যে দোকান ফোনেই চলে'), [299, 1590, 2990],
                [$phone(), $desk(false), $all, $line('3 people, 1 branch', '৩ জন স্টাফ, ১টি শাখা'), $line('2 GB for pictures and voice', 'ছবি ও ভয়েসের জন্য ২ GB')]],
            'web' => [$raw('Cloud', 'ক্লাউড'), $raw('For a counter with a computer', 'যে কাউন্টারে কম্পিউটার আছে'), [499, 2690, 4990],
                [$phone(false), $desk(), $all, $line('5 people, 2 branches', '৫ জন স্টাফ, ২টি শাখা'), $line('5 GB for pictures and voice', 'ছবি ও ভয়েসের জন্য ৫ GB')]],
            'both' => [$raw('Mobile + Cloud', 'মোবাইল + ক্লাউড'), $raw('Counter, tailors and owner together', 'কাউন্টার, কারিগর ও মালিক একসাথে'), [699, 3790, 6990],
                [$phone(), $desk(), $all, $line('15 people, 5 branches', '১৫ জন স্টাফ, ৫টি শাখা'), $line('15 GB for pictures and voice', 'ছবি ও ভয়েসের জন্য ১৫ GB')]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything of Mobile + Cloud', 'মোবাইল + ক্লাউডের সবকিছু')), 'price_bdt' => 0, 'billing_period' => 'one_time',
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
