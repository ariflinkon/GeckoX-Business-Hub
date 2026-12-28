<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Garage & Parts Manager under Products, Cloud software: product page /garage-parts-software, packages for the phone app, the cloud or both for 1, 6 and
 * 12 months, and a 14-day free trial of both. The limits here are those of the licence panel and the prices are only the ones to begin with; Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-garage';

    private const SLUG = 'garage-parts-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Garage & Parts Manager';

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
            'product_niche_id' => DB::table('product_niches')->where('slug', 'garages')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'গ্যারেজ ও পার্টস ম্যানেজার')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Job cards, estimates, parts stock, sales and dues for motorcycle and car garages, service centres and parts shops in Bangladesh.',
                'গাড়ি বুঝে নেওয়া থেকে ডেলিভারি, পার্টসের স্টক, বিক্রি ও বাকির হিসাব। বাইক ও কার গ্যারেজ, সার্ভিস সেন্টার ও পার্টসের দোকানের জন্য।',
            )),
            'features' => $json([
                $feature('key', $raw('Which vehicle is where', 'কোন গাড়ি কোথায়'), $raw('Every vehicle hangs on the key board under its stage: waiting for a yes, waiting for parts, in work, ready.', 'চাবির বোর্ডে প্রতিটি গাড়ি তার ধাপে থাকে: অনুমোদনের অপেক্ষা, পার্টসের অপেক্ষা, কাজ চলছে, তৈরি।')),
                $feature('shield-check', $raw('The customer says yes first', 'আগে গ্রাহকের অনুমোদন'), $raw('Send the estimate as a link. The customer agrees to each line, and only that can stand on the bill.', 'এস্টিমেট লিংকে পাঠান। গ্রাহক লাইন ধরে হ্যাঁ বা না বলেন, অনুমোদন ছাড়া বাড়তি লাইন বিলে ওঠে না।')),
                $feature('camera', $raw('Proof of the work', 'কাজের প্রমাণ'), $raw('Pictures at arrival, old and new parts and the oil that went in, on one page for the customer.', 'গাড়ি আসার সময়ের ছবি, পুরোনো ও নতুন পার্টস আর কোন তেল কতটা দেওয়া হলো, গ্রাহকের জন্য এক পাতায়।')),
                $feature('cube', $raw('Parts that do not get lost', 'পার্টস আর হারায় না'), $raw('Every part is given out to a job and comes back from it. Rack, lowest stock, fractions of a litre and counting included.', 'কোন জবে কোন পার্টস গেল আর কোনটা ফেরত এল, সব লেখা থাকে। তাক, কম স্টক, লিটারের ভগ্নাংশ ও স্টক গোনাও আছে।')),
                $feature('clipboard-document-check', $raw('Models and parts are there already', 'মডেল ও পার্টস আগেই দেওয়া'), $raw('Choose from a ready list of motorcycles, cars, CNGs, parts and works, or add your own. The first prices are only samples; change them.', 'বাইক, কার, সিএনজি, পার্টস ও কাজের তৈরি তালিকা থেকে বাছুন, না পেলে নিজে লিখুন। প্রাথমিক দাম শুধু নমুনা, নিজের দাম বসিয়ে নিন।')),
                $feature('banknotes', $raw('Counter sales and dues', 'কাউন্টারে বিক্রি ও বাকি'), $raw('Sell with a scanner or a few letters. Cash, bKash, Nagad, Rocket, card and due on one bill, retail or wholesale.', 'স্ক্যানার বা দু-তিন অক্ষর লিখেই বিক্রি। নগদ, বিকাশ, নগদ অ্যাপ, রকেট, কার্ড ও বাকি এক বিলে, খুচরা বা পাইকারি।')),
                $feature('phone', $raw('Customers come back', 'গ্রাহক আবার আসেন'), $raw('Next service, work that was put off and papers that run out: the message is written, you send it from your own phone.', 'পরের সার্ভিস, গতবার বাকি রাখা কাজ ও কাগজের মেয়াদ: মেসেজ তৈরি থাকে, আপনি নিজের ফোন থেকে পাঠান।')),
                $feature('chart-bar', $raw('Profit of each job', 'প্রতিটি জবের লাভ'), $raw('With what the parts really cost and the commission of the mechanic. Staff without the right do not even receive the buying price.', 'পার্টসের আসল কেনা দাম ও মেকানিকের কমিশন ধরে। যাদের অনুমতি নেই, তাদের ফোনে কেনা দাম পাঠানোই হয় না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the cloud. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Taking in a vehicle, giving out parts, selling, taking money and printing go on. Everything is sent when the connection is back.', 'গাড়ি নেওয়া, পার্টস দেওয়া, বিক্রি, টাকা নেওয়া ও প্রিন্ট চলবে। নেট এলে নিজে থেকেই সিঙ্ক হবে।')),
                $faq($raw('I only sell parts. Is it for me?', 'আমার শুধু পার্টসের দোকান। আমার জন্য চলবে?'), $raw('Yes. Choose "parts shop" at the start and the pages of the workshop stay away.', 'চলবে। শুরুতে "পার্টসের দোকান" বেছে নিলে ওয়ার্কশপের পেজগুলো আসবে না।')),
                $faq($raw('Are the prices in the list official?', 'তালিকার দাম কি কোম্পানির নির্ধারিত?'), $raw('No. They are samples of retail prices seen online, with the month beside them. Write your own price before you sell.', 'না। এগুলো অনলাইনে দেখা খুচরা দামের নমুনা, পাশে মাস লেখা থাকে। বিক্রির আগে নিজের দাম বসিয়ে নিন।')),
                $faq($raw('Do SMS and WhatsApp go by themselves?', 'SMS আর WhatsApp কি নিজে থেকে যাবে?'), $raw('The message is written for you and opens in your own WhatsApp or SMS app. You press send.', 'মেসেজ লেখা থাকে, আপনার নিজের WhatsApp বা SMS অ্যাপে খুলে যায়। পাঠানোর বোতাম আপনি চাপেন।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You are told in time. After that everything can still be opened and exported; only new entries stop until you renew. Nothing is deleted silently.', 'আগেই জানানো হয়। এরপরও পুরোনো সব দেখা ও নামানো যায়, নবায়ন না করা পর্যন্ত শুধু নতুন এন্ট্রি বন্ধ থাকে। না জানিয়ে কিছু মোছা হয় না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('Ten vehicles in the yard, and everything in your head?', 'উঠানে দশটা গাড়ি, আর সব হিসাব মাথায়?'),
                    'before_label' => $raw('With a book', 'খাতার হিসাবে'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('"I never agreed to this", says the customer at the bill', 'বিল দেখে গ্রাহক বলেন, "এটা তো করতে বলিনি"'),
                        $line('A part was taken from the store, for which vehicle?', 'স্টোর থেকে পার্টস গেছে, কোন গাড়িতে কেউ জানে না'),
                        $line('The scratch was there before, but who can show it?', 'দাগটা আগেই ছিল, কিন্তু দেখাবেন কীভাবে?'),
                        $line('The vehicle waits for a part and nobody told the customer', 'পার্টসের জন্য গাড়ি আটকে আছে, গ্রাহককে জানানো হয়নি'),
                        $line('A full day of work, but how much was profit?', 'সারাদিন কাজ হলো, কিন্তু লাভ কত হলো?'),
                    ],
                    'solutions' => [
                        $line('The customer agrees to each line on a link', 'লিংকে গ্রাহক লাইন ধরে অনুমোদন দেন'),
                        $line('Every part is written on its job', 'প্রতিটি পার্টস তার জবের নামে লেখা'),
                        $line('Pictures of the condition at arrival', 'আসার সময়ের অবস্থা ছবিসহ জমা'),
                        $line('The key board shows what waits and for what', 'চাবির বোর্ডে দেখা যায় কোনটা কেন আটকে আছে'),
                        $line('Profit of every job, with the commission', 'কমিশন ধরে প্রতিটি জবের লাভ'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('One look at the key board', 'চাবির বোর্ডে এক নজর'),
                    'body' => $raw('<p>Each vehicle is a key tag with its number, its mechanic and the promised time. A late one is marked with words, not only with a colour.</p>', '<p>প্রতিটি গাড়ি একটা চাবির ট্যাগ: নম্বর, মেকানিক আর ডেলিভারির সময় লেখা। দেরি হলে শুধু রঙে নয়, লেখায়ও বোঝা যায়।</p>'),
                    'points' => [$line('Waiting for parts and waiting for a yes stand apart', 'পার্টসের অপেক্ষা আর অনুমোদনের অপেক্ষা আলাদা'), $line('The mechanic sees only his own work', 'মেকানিক শুধু নিজের কাজ দেখেন')],
                    'image' => $picture('board'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('A job card that keeps the promise', 'যে জব কার্ডে সব লেখা থাকে'),
                    'body' => $raw('<p>What the customer said, the condition at arrival, the estimate, parts, work and pictures of one vehicle on one page.</p>', '<p>গ্রাহকের কথা, আসার সময় গাড়ির অবস্থা, এস্টিমেট, পার্টস, কাজ আর ছবি, এক গাড়ির সব এক পাতায়।</p>'), 'points' => [],
                    'image' => $picture('job'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('Sell parts with the keyboard', 'কিবোর্ডেই পার্টস বিক্রি'),
                    'body' => $raw('<p>Write a few letters, a size or a part number, or scan. The rack stands beside every part.</p>', '<p>কয়েকটা অক্ষর, সাইজ বা পার্টস নম্বর লিখুন, কিংবা স্ক্যান করুন। কোন তাকে আছে পাশেই লেখা থাকে।</p>'), 'points' => [],
                    'image' => $picture('sell'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the workshop, the store and the counter', 'ওয়ার্কশপ, স্টোর আর কাউন্টার, সবার জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'users', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')],
                    ['icon' => 'clipboard-document-check', 'title' => $raw('Set up the shop', 'দোকান সাজান'), 'text' => $raw('Choose your kind of business, brands and parts from the ready list.', 'ব্যবসার ধরন, ব্র্যান্ড ও পার্টস তৈরি তালিকা থেকে বেছে নিন।')],
                    ['icon' => 'key', 'title' => $raw('Take in the first vehicle', 'প্রথম গাড়ি নিন'), 'text' => $raw('The number and what is wrong are enough to begin.', 'নম্বর আর সমস্যা লিখলেই শুরু করা যায়।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone app, cloud or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Take what your garage uses.', 'গ্যারেজে যা লাগে সেটুকুই নিন।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, old jobs, stock and accounts can still be opened and exported.', 'প্যাকেজ শেষ হলেও পুরোনো জব, স্টক ও হিসাব দেখা ও নামানো যায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Write the next vehicle that comes in here', 'পরের গাড়িটা এখানেই লিখে দেখুন'), 'text' => $raw('A few jobs are enough to see whether it fits your garage.', 'কয়েকটা জব লিখলেই বুঝবেন আপনার গ্যারেজে মানায় কি না।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Garage and parts shop software for Bangladesh: job cards, stock and dues', 'গ্যারেজ ও পার্টসের দোকানের সফটওয়্যার: জব কার্ড, স্টক, বিল ও বাকি'), 'description' => $raw(
                'Job cards, estimates with the customer\'s yes, parts stock, sales, commission and service reminders for motorcycle and car garages. In Bangla, phone and cloud. 14 days free.',
                'বাইক ও কার গ্যারেজের জব কার্ড, এস্টিমেটে গ্রাহকের অনুমোদন, পার্টসের স্টক, বিক্রি, কমিশন ও সার্ভিসের রিমাইন্ডার। বাংলায়, মোবাইলে ও কম্পিউটারে। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 630, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^(geckox-garage|garage-parts-manager)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Job cards, estimates, parts, sales, dues, staff and reports', 'জব কার্ড, এস্টিমেট, পার্টস, বিক্রি, বাকি, স্টাফ ও রিপোর্ট');
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Cloud version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $packages = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For a garage that runs on phones', 'ফোনেই যে গ্যারেজ চলে'), [399, 2190, 3990],
                [$all, $app, ['included' => false] + $web, $line('1 branch, 3 people, 3 devices', '১টি শাখা, ৩ জন, ৩টি ডিভাইস'), $line('2 GB for pictures', 'ছবির জন্য ২ GB')]],
            'web' => [$raw('Cloud only', 'শুধু ক্লাউড'), $raw('For a counter with a computer', 'কাউন্টারে কম্পিউটার থাকলে'), [499, 2690, 4990],
                [$all, ['included' => false] + $app, $web, $line('1 branch, 5 people, 5 devices', '১টি শাখা, ৫ জন, ৫টি ডিভাইস'), $line('5 GB for pictures', 'ছবির জন্য ৫ GB')]],
            'both' => [$raw('Phone app + cloud', 'মোবাইল + ক্লাউড'), $raw('For a growing garage', 'বড় হতে থাকা গ্যারেজের জন্য'), [699, 3790, 6990],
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
