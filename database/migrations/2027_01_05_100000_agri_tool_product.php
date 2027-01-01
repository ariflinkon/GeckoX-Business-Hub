<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * KrishiGhor under Products, Cloud software: product page /fertilizer-seed-pesticide-software, packages for the phone app, the cloud or both for 1, 6 and
 * 12 months, and a 14-day free trial of both. The limits here are those of the licence panel and the prices are only the ones to begin with; Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-agri';

    private const SLUG = 'fertilizer-seed-pesticide-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'KrishiGhor';

    public function up(): void
    {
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
            'product_niche_id' => DB::table('product_niches')->where('slug', 'agriculture')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'কৃষিঘর')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Stock by the bag and the kilogram, the government price, farmers\' khata by harvest, and papers ready for an inspection. For fertilizer dealers, retailers, and seed and pesticide shops.',
                'বস্তা ও কেজির মজুদ, সরকারি দাম, ফসল ধরে কৃষকের বাকির খাতা আর পরিদর্শনের কাগজ এক জায়গায়। সার ডিলার, খুচরা বিক্রেতা, বীজ ও কীটনাশকের দোকানের জন্য।',
            )),
            'features' => $json([
                $feature('lock-closed', $raw('The government price, kept', 'সরকারি দামের বেশি বিক্রি হয় না'), $raw('Urea, TSP, DAP and MOP cannot be sold above the price of that day, in cash or on credit, even without internet.', 'ইউরিয়া, টিএসপি, ডিএপি ও এমওপি সেদিনের সরকারি দামের বেশি বিলে ওঠে না। নগদে বা বাকিতে, ইন্টারনেট না থাকলেও।')),
                $feature('inbox-stack', $raw('Sacks you can see', 'চোখে দেখা বস্তার সারি'), $raw('Full bags in rows, and the opened one with the kilograms that are left.', 'গোটা বস্তা সারি ধরে সাজানো, আর খোলা বস্তায় কত কেজি আছে তাও দেখা যায়।')),
                $feature('calendar-days', $raw('Dues that follow the harvest', 'ফসল ধরে বাকি আদায়'), $raw('When he planted, what he took and the day he will pay, on one ribbon. He can also pay with the crop.', 'কবে রোপণ, কী কী নিয়েছেন, ফসল কেটে কবে টাকা দেবেন, এক ফিতায়। ধান বা ভুট্টা দিয়েও শোধ করা যায়।')),
                $feature('truck', $raw('From allocation to your godown', 'বরাদ্দ থেকে গুদাম পর্যন্ত'), $raw('What was allotted, the last day to pay, the truck on the road, and what arrived short, torn or wet.', 'কত বরাদ্দ, টাকা জমার শেষ দিন, পথে থাকা ট্রাক, আর কত বস্তা কম, ছেঁড়া বা ভেজা এলো।')),
                $feature('shield-exclamation', $raw('Expired and banned goods stop', 'মেয়াদ শেষ ও নিষিদ্ধ মাল আটকায়'), $raw('You are told 180, 90 and 30 days before, in time to return it. After that nobody can sell it.', '১৮০, ৯০ ও ৩০ দিন আগে জানায়, যাতে সময় থাকতে কোম্পানিকে ফেরত দেওয়া যায়। এরপর আর কেউ বিক্রি করতে পারে না।')),
                $feature('document-check', $raw('The inspection file in one press', 'এক চাপে পরিদর্শন ফাইল'), $raw('Licences, prices, stock and sales register, made from the bills themselves, on screen or on paper.', 'লাইসেন্স, দামের তালিকা, মজুদ ও বিক্রয় রেজিস্টার। বিল থেকেই তৈরি, স্ক্রিনে বা কাগজে।')),
                $feature('device-phone-mobile', $raw('Say it and the bill is there', 'মুখে বলুন, বিল তৈরি'), $raw('"Two bags of urea to Karim on credit" fills in the bill. Read it, then save.', '"করিম ভাইকে দুই বস্তা ইউরিয়া বাকিতে" বললেই বিল সাজানো। পড়ে দেখে তারপর রাখুন।')),
                $feature('chart-bar', $raw('The real profit of a bag', 'প্রতি বস্তার আসল লাভ'), $raw('After truck, labour, bank, godown and damaged goods, for each source.', 'গাড়ি, লেবার, ব্যাংক, গুদাম আর নষ্ট মাল বাদ দিয়ে। BCIC, BADC বা আমদানিকারক ধরে আলাদা।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the cloud. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Yes. Selling, taking money, receiving goods and the khata go on, and everything is handed in when the connection is back.', 'চলবে। বিক্রি, টাকা জমা, মাল তোলা ও বাকির খাতা সবই চলে। ইন্টারনেট এলে নিজে থেকে জমা হয়।')),
                $faq($raw('I am not good with computers. Can I use it?', 'আমি কম্পিউটার তেমন বুঝি না। চালাতে পারব?'), $raw('It is made like the khata you know: big buttons, every icon with its name, and ten seconds to take back a mistake. Each page has a button "How do I do this?".', 'চেনা খাতার মতো করেই বানানো। বড় বাটন, প্রতিটি আইকনের নিচে বাংলা নাম, আর ভুল হলে ১০ সেকেন্ডের মধ্যে ফিরিয়ে নেওয়া যায়। প্রতিটি পাতায় "কীভাবে করব?" বাটন আছে।')),
                $faq($raw('Is it connected to a government system?', 'সরকারি সিস্টেমের সাথে কি যুক্ত?'), $raw('No, and it does not claim to be. It keeps your own books in the form an office asks for. Receipts of the farmer card machine are written in by hand.', 'না, আমরা তা দাবিও করি না। অফিস যেভাবে চায় সেভাবে আপনার নিজের হিসাব গুছিয়ে রাখে। কৃষক কার্ডের মেশিনের রসিদ নম্বর হাতে লিখতে হয়।')),
                $faq($raw('Does it tell farmers how much pesticide to use?', 'কীটনাশকের মাত্রা কি বলে দেয়?'), $raw('It shows only what stands on the label, with where it was read. Otherwise it says to read the pack.', 'শুধু মোড়কের লেবেলে যা লেখা, কোথা থেকে নেওয়া তা সহ দেখায়। না থাকলে মোড়কের লেখা দেখতে বলে।')),
                $faq($raw('Can I bring in my old khata?', 'পুরোনো খাতা তোলা যাবে?'), $raw('Yes, from Excel, with a sample file. Wrong lines are shown and can be corrected at once.', 'যাবে, Excel থেকে। নমুনা ফাইল দেওয়া আছে। কোনো সারিতে ভুল থাকলে দেখায়, সেখানেই ঠিক করা যায়।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You are told in time. After that everything can still be opened and exported; only new entries stop.', 'আগে থেকে কয়েকবার জানানো হয়। এরপর পুরোনো সব দেখা ও নামানো যাবে, শুধু নতুন লেখা বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('The season is over. Where did the money stay?', 'মৌসুম শেষ। টাকাটা আটকে আছে কোথায়?'),
                    'before_label' => $raw('With a book', 'খাতার হিসাবে'), 'after_label' => $raw('With KrishiGhor', 'কৃষিঘরে'),
                    'problems' => [
                        $line('Three farmers called Karim, and one page of dues', 'তিনজন করিম, বাকির পাতা একটা'),
                        $line('The opened sack is short, nobody knows by how much', 'খোলা বস্তায় কম পড়ে, কত কম কেউ জানে না'),
                        $line('The last day to deposit for the allocation is remembered a day late', 'বরাদ্দের টাকা জমার শেষ দিন মনে পড়ে একদিন পরে'),
                        $line('The date on a bottle is read when it is over', 'বোতলের মেয়াদ চোখে পড়ে শেষ হওয়ার পরে'),
                        $line('An officer is at the door and the register is half empty', 'অফিসার দোকানে, রেজিস্টার অর্ধেক খালি'),
                    ],
                    'solutions' => [
                        $line('A khata with father, village and phone number', 'বাবার নাম, গ্রাম ও ফোনসহ আলাদা খাতা'),
                        $line('Every gram counted, the loss on its own line', 'প্রতি গ্রামের হিসাব, ঘাটতি আলাদা লাইনে'),
                        $line('Told before the day, every day until it is done', 'শেষ দিনের আগে থেকেই মনে করায়'),
                        $line('Told months before, in time to return it', 'কয়েক মাস আগেই জানায়, ফেরতের সময় থাকতে'),
                        $line('The register writes itself from the bills', 'বিল হলেই রেজিস্টার নিজে তৈরি'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('How many bags are left? Look.', 'কয় বস্তা আছে? তাকালেই বুঝবেন'),
                    'body' => $raw('<p>Open a bag and the kilograms are counted by themselves. Write the taka and you get the weight, or the other way round.</p>', '<p>বস্তা খুললে কেজির হিসাব নিজে থেকেই হয়। টাকা লিখলে কেজি, কেজি লিখলে টাকা।</p>'),
                    'points' => [$line('By shop and godown', 'দোকান ও গুদাম ধরে আলাদা'), $line('Short, wet and torn bags apart', 'কম, ভেজা ও ছেঁড়া বস্তা আলাদা')],
                    'image' => $picture('stock'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('He pays when the crop is in', 'ফসল উঠলে টাকা, খাতাও সেভাবেই'),
                    'body' => $raw('<p>The ribbon runs from planting to harvest. The list of today holds only those whose day has come, village by village, with a polite message ready.</p>', '<p>রোপণ থেকে ফসল কাটা পর্যন্ত এক ফিতা। যার দিন হয়েছে শুধু সে-ই আজকের তালিকায়, গ্রাম ধরে। ভদ্র মেসেজও তৈরি থাকে।</p>'), 'points' => [],
                    'image' => $picture('khata'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('The board outside, always right', 'দোকানের বোর্ড, সবসময় ঠিক দামে'),
                    'body' => $raw('<p>Government price and stock of today, on A4 or A3, on a television, or on the page behind a QR.</p>', '<p>সরকারি দাম আর আজকের মজুদ। A4 বা A3 কাগজে, টিভিতে, কিংবা QR স্ক্যান করলে মোবাইলে। দাম বদলালে নতুন করে টাঙাতে মনে করায়।</p>'), 'points' => [],
                    'image' => $picture('board'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the counter, the godown and the field', 'দোকান, গুদাম আর মাঠ, সবখানের জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')],
                    ['icon' => 'inbox-stack', 'title' => $raw('Write the stock of today', 'আজকের মজুদ লিখুন'), 'text' => $raw('Tick your goods in the ready list and write how many bags there are.', 'তৈরি তালিকা থেকে টিক দিন, কয় বস্তা আছে লিখুন।')],
                    ['icon' => 'check-circle', 'title' => $raw('Make the first sale', 'প্রথম বিক্রি করুন'), 'text' => $raw('Farmer, goods, money. That is all.', 'কৃষক, মাল, টাকা। এই তিন ধাপেই শেষ।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone app, cloud or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Take what your shop uses.', 'দোকানে যা লাগে সেটুকুই নিন।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, nothing is deleted. Old bills, dues and reports can still be opened and exported.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। পুরোনো বিল, বাকি ও রিপোর্ট দেখা ও নামানো যায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Write today\'s sales in it', 'আজকের বিক্রিটা এখানে লিখে দেখুন'), 'text' => $raw('By evening you know what was sold, what was paid and who still owes.', 'সন্ধ্যায় দেখবেন কত বিক্রি, কত আদায়, কার কাছে কত বাকি।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Fertilizer, seed and pesticide shop software for Bangladesh', 'সার, বীজ ও কীটনাশক দোকানের সফটওয়্যার: মজুদ, বাকি ও রেজিস্টার'), 'description' => $raw(
                'Stock by bag and kilogram, government price lock, allocation, farmers\' dues by harvest, expiry and sales register for agro dealers in Bangladesh. Phone app and cloud, in Bangla. 14 days free.',
                'সার ডিলার, বীজ ও কীটনাশকের দোকানের মজুদ, সরকারি দাম, বরাদ্দ, কৃষকের বাকি, মেয়াদ ও বিক্রয় রেজিস্টার এক অ্যাপে। বাংলায়, অফলাইনেও চলে। ১৪ দিন ফ্রি।',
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
            if (preg_match('/^(geckox-agri|krishighor)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Sales, stock, allocation, khata, expiry, papers, accounts, staff and reports', 'বিক্রি, মজুদ, বরাদ্দ, বাকির খাতা, মেয়াদ, কাগজ, হিসাব, কর্মচারী ও রিপোর্ট');
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Cloud version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $packages = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For a small shop', 'ছোট দোকানের জন্য'), [299, 1690, 2990],
                [$all, $app, ['included' => false] + $web, $line('1 shop, 3 people, 3 devices', '১টি দোকান, ৩ জন, ৩টি ডিভাইস'), $line('3,000 products', '৩,০০০ পণ্য'), $line('2 GB for pictures', 'ছবির জন্য ২ GB')]],
            'web' => [$raw('Cloud only', 'শুধু ক্লাউড'), $raw('For a counter with a computer', 'কাউন্টারে কম্পিউটার থাকলে'), [499, 2790, 4990],
                [$all, ['included' => false] + $app, $web, $line('1 shop, 5 people, 5 devices', '১টি দোকান, ৫ জন, ৫টি ডিভাইস'), $line('5,000 products', '৫,০০০ পণ্য'), $line('5 GB for pictures', 'ছবির জন্য ৫ GB')]],
            'both' => [$raw('Phone app + cloud', 'মোবাইল + ক্লাউড'), $raw('For a growing shop', 'বড় হতে থাকা দোকানের জন্য'), [699, 3890, 6990],
                [$all, $app, $web, $line('3 shops or godowns, 15 people, 15 devices', '৩টি দোকান বা গুদাম, ১৫ জন, ১৫টি ডিভাইস'), $line('20,000 products', '২০,০০০ পণ্য'), $line('10 GB for pictures', 'ছবির জন্য ১০ GB')]],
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
