<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Vehicle Owner Manager under Products, Cloud software: product page /vehicle-owner-software, three packages by the number of vehicles for 1, 6 and
 * 12 months, one for a single vehicle without a price, and a 14-day free trial of Pro. The prices are the ones to begin with, given by the owner of
 * GeckoX; from then on Admin → Software → Prices decides. The product is made hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-gari';

    private const SLUG = 'vehicle-owner-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Vehicle Owner Manager';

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
            'product_niche_id' => DB::table('product_niches')->where('slug', 'transport')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'গাড়ির মালিক ম্যানেজার')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Who paid today, who owes, which vehicle earns and which one eats money. For owners of auto-rickshaws, CNGs, trucks, pickups and rental cars.',
                'আজ কে জমা দিল, কার কত বাকি, কোন গাড়ি লাভে আর কোনটা টাকা খাচ্ছে, সব এক জায়গায়। অটো, সিএনজি, ট্রাক, পিকআপ ও ভাড়ার গাড়ির মালিকদের জন্য।',
            )),
            'features' => $json([
                $feature('banknotes', $raw('The deposit in two taps', 'দুই ট্যাপে জমা'), $raw('Every number plate on one board. Paid ones turn green, and what is missing goes to the driver\'s dues by itself.', 'সব গাড়ির নম্বরপ্লেট এক বোর্ডে। জমা দিলে সবুজ হয়, কম দিলে বাকিটা নিজে থেকেই ড্রাইভারের খাতায় ওঠে।')),
                $feature('truck', $raw('Trips, there and back', 'ট্রিপ, যাওয়া আর ফেরা'), $raw('Fare, diesel, tolls, allowance and the driver\'s advance. The profit of the way there and back in one number.', 'ভাড়া, ডিজেল, টোল, খোরাকি ও ড্রাইভারের অগ্রিম। যাওয়া আর ফিরতি মিলিয়ে লাভ এক অঙ্কে।')),
                $feature('calendar-days', $raw('Bookings that never clash', 'এক গাড়ি দুবার বুক হয় না'), $raw('A calendar for rental cars, quotations and invoices with your logo, and your own booking page.', 'ভাড়ার গাড়ির ক্যালেন্ডার, আপনার লোগোসহ কোটেশন ও ইনভয়েস, আর নিজের বুকিং পেজ।')),
                $feature('bell-alert', $raw('Papers before they run out', 'কাগজের মেয়াদ শেষের আগেই খবর'), $raw('Fitness, tax token, route permit, insurance and licences: told 30, 15 and 7 days before.', 'ফিটনেস, ট্যাক্স টোকেন, রুট পারমিট, ইনস্যুরেন্স ও লাইসেন্স: ৩০, ১৫ ও ৭ দিন আগে জানায়।')),
                $feature('bolt', $raw('Batteries and charging', 'ব্যাটারি ও চার্জিং'), $raw('What a battery costs per day, its warranty, and the units each vehicle uses in your garage.', 'ব্যাটারির দিনপ্রতি খরচ, ওয়ারেন্টি, আর গ্যারেজে কোন গাড়ি কত ইউনিট নিল।')),
                $feature('wrench-screwdriver', $raw('Repairs that repeat', 'বারবার একই মেরামত'), $raw('Tells when repairs eat too much of the income, or the same part is changed again and again.', 'মেরামতে আয়ের বেশি অংশ গেলে বা একই পার্টস বারবার বদলালে সতর্ক করে।')),
                $feature('users', $raw('Drivers see only their own account', 'ড্রাইভার দেখে শুধু নিজের হিসাব'), $raw('They sign in with a PIN, send costs with a picture, and it counts after you say yes. They never see your profit.', 'PIN দিয়ে ঢোকে, ছবিসহ খরচ পাঠায়, আপনি অনুমোদন দিলে তবেই হিসাবে ওঠে। আপনার লাভ কখনো দেখে না।')),
                $feature('map', $raw('Where the vehicle is', 'গাড়ি এখন কোথায়'), $raw('The map with trackers or the driver\'s phone, the way it took, and a warning when it does not come home at night.', 'ট্র্যাকার বা ড্রাইভারের ফোন দিয়ে ম্যাপ, কোন পথে গেল, আর রাতে গ্যারেজে না ফিরলে সতর্কতা।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free. No payment is taken to begin, and nothing is charged when they end. One vehicle stays free after that with the package Free.', 'যাবে। প্রথম ১৪ দিন ফ্রি। শুরু করতে টাকা লাগে না, মেয়াদ শেষে নিজে থেকে কোনো টাকাও কাটে না। এরপরও ফ্রি প্যাকেজে একটি গাড়ি চালানো যায়।')),
                $faq($raw('I keep a book. What about the old dues?', 'আমার খাতায় হিসাব আছে। পুরোনো বাকির কী হবে?'), $raw('Write what each driver or party owes today, once, and go on from there.', 'কোন ড্রাইভার বা পার্টির কাছে আজ কত বাকি, একবার লিখে দিন। সেখান থেকেই হিসাব চলবে।')),
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Deposits, costs, trips, collections and advances can be written without internet. They are sent when the connection is back, and never counted twice. Pictures need internet.', 'জমা, খরচ, ট্রিপ, আদায় ও অগ্রিম ইন্টারনেট ছাড়াই লেখা যায়। লাইন এলে নিজে থেকেই চলে যায়, দুবার হিসাব হয় না। ছবি পাঠাতে ইন্টারনেট লাগে।')),
                $faq($raw('My driver has no smartphone.', 'আমার ড্রাইভারের স্মার্টফোন নেই।'), $raw('You write for them. Give them a printed account, or a private link that ends after some days.', 'আপনি বা আপনার ম্যানেজার লিখবেন। ড্রাইভারকে হিসাব ছাপিয়ে দিন, বা মেয়াদসহ গোপন লিংক পাঠান।')),
                $faq($raw('Do I need a GPS tracker?', 'GPS ট্র্যাকার কি লাগবেই?'), $raw('No. Everything else works without one. If you have one, it can be connected when it can send to an address of its own or runs on Traccar.', 'না, বাকি সব ট্র্যাকার ছাড়াই চলে। ট্র্যাকার থাকলে সেটি নিজের ঠিকানায় তথ্য পাঠাতে পারলে বা Traccar-এ চললে যোগ করা যায়।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that you can read and download everything, but not write new entries.', 'আরও ৭ দিন সময় পাবেন। এরপর সব হিসাব দেখা ও নামানো যাবে, নতুন এন্ট্রি বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('The vehicles run all day. Where does the money go?', 'গাড়ি সারাদিন চলে, টাকাটা যায় কোথায়?'),
                    'before_label' => $raw('With a book and memory', 'খাতা আর মনে রাখার ভরসায়'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('At night you call each driver to hear who paid', 'রাতে একে একে ফোন করে জানতে হয় কে জমা দিল'),
                        $line('Small dues are forgotten, then argued about', 'ছোট ছোট বাকি ভুলে যাওয়া হয়, পরে তর্ক'),
                        $line('The advance of a trip never comes out even', 'ট্রিপের অগ্রিমের হিসাব কখনো মেলে না'),
                        $line('A fine, because a paper ran out unnoticed', 'কাগজের মেয়াদ কখন শেষ হলো টের না পেয়ে জরিমানা'),
                        $line('Nobody knows which vehicle only eats money', 'কোন গাড়িটা শুধু টাকা খাচ্ছে, কেউ জানে না'),
                    ],
                    'solutions' => [
                        $line('One look at the board shows who paid', 'বোর্ডে এক নজরেই দেখা যায় কে জমা দিয়েছে'),
                        $line('Every due stands in the driver\'s own account', 'প্রতিটি বাকি ড্রাইভারের নিজের খাতায় লেখা'),
                        $line('The trip settles advance, costs and allowance', 'ট্রিপ শেষে অগ্রিম, খরচ ও খোরাকি মিলে যায়'),
                        $line('Told 30, 15 and 7 days before', '৩০, ১৫ ও ৭ দিন আগেই জানিয়ে দেয়'),
                        $line('Profit and loss of each vehicle, side by side', 'প্রতিটি গাড়ির লাভ-লোকসান পাশাপাশি'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Today\'s deposits on one board', 'আজকের জমা এক বোর্ডে'),
                    'body' => $raw('<p>Tap a plate, say yes, done. Rain, a strike or a broken vehicle? Let one vehicle or all of them off for the day.</p>', '<p>প্লেটে চাপুন, নিশ্চিত করুন, শেষ। বৃষ্টি, হরতাল বা গাড়ি নষ্ট? এক গাড়ি বা সব গাড়ির জমা একসাথে ছাড় দিন।</p>'),
                    'points' => [$line('Cash, bKash, Nagad and Rocket kept apart', 'ক্যাশ, বিকাশ, নগদ ও রকেট আলাদা'), $line('A receipt opens ready in your own WhatsApp', 'রসিদ আপনার নিজের WhatsApp-এ লেখা অবস্থায় খোলে')],
                    'image' => $picture('board'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('The whole business on one page', 'পুরো ব্যবসা এক পাতায়'),
                    'body' => $raw('<p>Income, costs, profit and dues of today, papers that run out soon, and the vehicles that do best and worst.</p>', '<p>আজকের আয়, খরচ, লাভ ও বাকি, কোন কাগজের মেয়াদ কাছে, আর কোন গাড়ি সবচেয়ে লাভে ও লোকসানে।</p>'), 'points' => [],
                    'image' => $picture('home'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Which vehicle earns?', 'কোন গাড়ি আসলে লাভ দিচ্ছে?'),
                    'body' => $raw('<p>Profit and loss by vehicle and by driver, for a day, a month or a year. Download it as PDF or Excel.</p>', '<p>গাড়ি ও ড্রাইভার ধরে লাভ-লোকসান, দিনের, মাসের বা বছরের। PDF বা Excel-এ নামিয়ে নিন।</p>'), 'points' => [],
                    'image' => $picture('report'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the garage, the road and the owner', 'গ্যারেজ, রাস্তা আর মালিক, সবার জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail. Say which vehicles you have.', 'Google, Facebook বা ইমেইল দিয়ে। কী কী গাড়ি আছে বলুন।')],
                    ['icon' => 'truck', 'title' => $raw('Add vehicles and drivers', 'গাড়ি ও ড্রাইভার যোগ করুন'), 'text' => $raw('The number, the daily rate and the old dues are enough.', 'নম্বর, দৈনিক জমা আর পুরোনো বাকি দিলেই চলে।')],
                    ['icon' => 'check-circle', 'title' => $raw('Take today\'s deposits', 'আজকের জমা নিন'), 'text' => $raw('The board is ready. Add the rest whenever you like.', 'বোর্ড তৈরি। বাকি সব পরে, সময়মতো।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('One day\'s deposit pays for it', 'এক দিনের জমাতেই খরচ উঠে আসে'), 'subheading' => $raw('The price goes by the number of vehicles.', 'দাম গাড়ির সংখ্যা ধরে।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, nothing is deleted. You can still open and read what you saved, and go on when you renew.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। আগের সব হিসাব খুলে দেখতে পারবেন, নবায়ন করলে আবার কাজ চলবে।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Put tonight\'s deposits here', 'আজ রাতের জমাটা এখানে তুলে দেখুন'), 'text' => $raw('A few vehicles are enough to see the difference.', 'কয়েকটা গাড়ি দিয়েই পার্থক্যটা বুঝবেন।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Software for owners of auto-rickshaws, trucks and rental cars', 'অটোরিকশা, সিএনজি, ট্রাক ও রেন্ট-এ-কার মালিকের হিসাবের সফটওয়্যার'), 'description' => $raw(
                'Daily deposits, driver dues, trips, bookings, repairs, papers and the profit of each vehicle for owners in Bangladesh. In Bangla. 14 days free.',
                'দৈনিক জমা, ড্রাইভারের বাকি, ট্রিপ, বুকিং, মেরামত, কাগজের মেয়াদ ও গাড়িপ্রতি লাভের হিসাব। বাংলায়, মোবাইল ও কম্পিউটারে। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 560, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^(geckox-gari|vehicle-owner-manager)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Deposits, trips, bookings, repairs, papers and reports', 'জমা, ট্রিপ, বুকিং, মেরামত, কাগজ ও রিপোর্ট');
        $driver = $line('App for drivers, with a PIN', 'ড্রাইভারের অ্যাপ, PIN দিয়ে');
        $map = $line('Map, route and warning at night', 'ম্যাপ, রুট ও রাতের সতর্কতা');
        $packages = [
            'starter' => [$raw('Starter', 'Starter'), $raw('For a few vehicles', 'কয়েকটা গাড়ির মালিকের জন্য'), [299, 1590, 2990],
                [$line('Up to 5 vehicles', '৫টি পর্যন্ত গাড়ি'), $all, $driver, $line('3 people, 1 garage', '৩ জন ব্যবহারকারী, ১টি গ্যারেজ'), $line('Map, route and warning at night', 'ম্যাপ, রুট ও রাতের সতর্কতা', false)]],
            'pro' => [$raw('Pro', 'Pro'), $raw('For a garage or a small fleet', 'গ্যারেজ বা ছোট বহরের জন্য'), [799, 4290, 7990],
                [$line('Up to 20 vehicles', '২০টি পর্যন্ত গাড়ি'), $all, $driver, $map, $line('10 people, 3 garages', '১০ জন ব্যবহারকারী, ৩টি গ্যারেজ')]],
            'business' => [$raw('Business', 'Business'), $raw('For a large fleet', 'বড় বহরের জন্য'), [1999, 10790, 19990],
                [$line('Any number of vehicles', 'গাড়ির সংখ্যায় সীমা নেই'), $all, $driver, $map, $line('Any number of people and garages', 'ব্যবহারকারী ও গ্যারেজে সীমা নেই')]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything of Pro', 'Pro প্যাকেজের সবকিছু')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'is_active' => true, 'features' => $json($packages['pro'][3]), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($packages as $code => [$name, $summary, $prices, $features]) {
                $this->plan($product, [
                    'name' => $json($name), 'summary' => $json($summary), 'price_bdt' => $prices[[1 => 0, 6 => 1, 12 => 2][$months]], 'billing_period' => $period,
                    'license_plan' => $code, 'license_months' => $months, 'is_trial' => false, 'is_popular' => $code === 'pro', 'is_active' => true, 'features' => $json($features), 'sort' => $sort++,
                ]);
            }
        }
        $this->plan($product, [
            'name' => $json($raw('Free', 'ফ্রি')), 'summary' => $json($raw('For one vehicle', 'একটি গাড়ির জন্য')), 'price_bdt' => 0, 'billing_period' => 'yearly', 'license_plan' => 'free', 'license_months' => 12,
            'is_trial' => false, 'is_popular' => false, 'is_active' => true, 'sort' => $sort,
            'features' => $json([$line('1 vehicle, 1 person', '১টি গাড়ি, ১ জন ব্যবহারকারী'), $all, $line('App for drivers, with a PIN', 'ড্রাইভারের অ্যাপ, PIN দিয়ে', false), $line('Map, route and warning at night', 'ম্যাপ, রুট ও রাতের সতর্কতা', false)]),
        ]);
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
