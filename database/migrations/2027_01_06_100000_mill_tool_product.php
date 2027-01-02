<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rice Mill Manager under Products, Cloud software: product page /rice-mill-software, packages for the phone app, the cloud or both for 1, 6 and
 * 12 months, and a 14-day free trial of both. The limits here are those of the licence panel and the prices are only the ones to begin with; Admin → Software → Prices decides. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-mill';

    private const SLUG = 'rice-mill-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Rice Mill Manager';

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
            'name' => $json($raw(self::SHELL_NAME, 'ধান ও চাল মিল')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => $picture('cover'),
            'tagline' => $json($raw(
                'Paddy bought with every deduction on the slip, the yield and real cost of a kilogram, godown, dues and government contracts. For rice mills, chatals, arots and rice wholesalers.',
                'ধান কেনার স্লিপ, ফলন, এক কেজি চালের আসল খরচ, গুদাম, বাকির খাতা আর সরকারি চুক্তি এক জায়গায়। অটো ও হাসকিং মিল, চাতাল, ভাড়ায় ভাঙানো মিল, আড়ত ও চালের পাইকারের জন্য।',
            )),
            'features' => $json([
                $feature('scale', $raw('Will this paddy pay?', 'কিনলে লাভ হবে তো?'), $raw('Enter the rate and the moisture. You see the profit or loss, and the highest rate you can pay. An estimate, also without internet.', 'দর ও আর্দ্রতা দিলেই আনুমানিক লাভ-ক্ষতি, আর সর্বোচ্চ কত দরে কেনা যায় তা দেখায়। ইন্টারনেট না থাকলেও।')),
                $feature('document-text', $raw('A slip the farmer can check', 'কৃষকের সামনে খোলা হিসাব'), $raw('Moisture, chita and bag weight each on a line of its own. Nothing is taken off unseen.', 'আর্দ্রতা, চিটা ও বস্তার ওজন আলাদা লাইনে। না দেখিয়ে কিছু বাদ যায় না।')),
                $feature('arrows-right-left', $raw('From paddy to rice, weight by weight', 'ধান থেকে চাল, প্রতি ধাপের ওজন'), $raw('Boiling, drying, milling and bagging. Where how many kilograms went stays in front of you.', 'সিদ্ধ, শুকানো, ভাঙানো, বস্তায় ভরা। কোথায় কত কেজি কমল চোখের সামনে থাকে।')),
                $feature('calculator', $raw('The real cost of a kilogram', 'এক কেজি চালের আসল খরচ'), $raw('Ready the moment a lot is milled, after khud, kura and tush. What is real and what is a guess stands apart.', 'ভাঙানো শেষ হলেই তৈরি, খুদ-কুঁড়া-তুষের দাম বাদ দিয়ে। কোনটা আসল, কোনটা আনুমানিক আলাদা লেখা।')),
                $feature('user-group', $raw('Whose paddy, whose rice', 'কার ধান, কার চাল'), $raw('Paddy brought to be milled or left to be sold later never mixes with your own stock.', 'ভাড়ায় ভাঙাতে আনা বা জমা রাখা ধান আপনার মজুদের সাথে মেশে না।')),
                $feature('building-office-2', $raw('Government contract on time', 'সরকারি চুক্তি সময়মতো'), $raw('Tons left, how much a day, and whether the paddy is there. Reminders 30, 15 and 7 days before.', 'কত টন বাকি, দিনে কত দিতে হবে, সেই চালের ধান আছে কি না। ৩০, ১৫ ও ৭ দিন আগে মনে করায়।')),
                $feature('tag', $raw('The right words on a bag', 'বস্তার লেখা নিজে তৈরি'), $raw('Variety, mill, weight, date and mill gate price come from the lot itself, ready to print.', 'জাত, মিল, ওজন, তারিখ ও মিলগেট দর চালান থেকেই বসে। ছাপার জন্য তৈরি।')),
                $feature('device-phone-mobile', $raw('Say it and the form is filled', 'মুখে বলুন, লেখা হয়ে যাবে'), $raw('"Rahim Mia forty maunds of Atash at fourteen hundred on credit" fills in the form. Read it, then save.', '"রহিম মিয়া চল্লিশ মণ আটাশ ধান চৌদ্দশ টাকা বাকি" বললেই ঘর ভরে যায়। পড়ে দেখে তারপর রাখুন।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the cloud. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('Does it work at the hat without internet?', 'হাটে ইন্টারনেট না থাকলে চলবে?'), $raw('Yes. Buying, milling, selling, taking money and the godown go on. Everything is handed in when the connection is back.', 'চলবে। ধান কেনা, ভাঙানো, বিক্রি, টাকা জমা ও গুদাম সবই চলে। ইন্টারনেট এলে নিজে থেকে জমা হয়।')),
                $faq($raw('I am not good with computers. Can I use it?', 'আমি কম্পিউটার তেমন বুঝি না। চালাতে পারব?'), $raw('Big buttons, a name under every icon, and ten seconds to take back a mistake. Each page has a button "How do I do this?".', 'বড় বাটন, প্রতিটি আইকনের নিচে বাংলা নাম, আর ভুল হলে ১০ সেকেন্ডের মধ্যে ফিরিয়ে নেওয়া যায়। প্রতিটি পাতায় "কীভাবে করব?" বাটন আছে।')),
                $faq($raw('My mill only works for a fee. Is it for me?', 'আমার মিলে শুধু ভাড়ায় ভাঙানো হয়। কাজে লাগবে?'), $raw('Yes. Choose that kind at the start, and the first button becomes "Paddy has come": token, milling, bill and handing over.', 'লাগবে। শুরুতে সেই ধরনটি বাছলে প্রথম বাটন হবে "ধান এসেছে": টোকেন, ভাঙানো, বিল ও বুঝিয়ে দেওয়া।')),
                $faq($raw('Is it connected to a government system or a weighing machine?', 'সরকারি সিস্টেম বা ওজন মাপার যন্ত্রের সাথে কি যুক্ত?'), $raw('No, and it does not claim to be. You write the weight and can keep a picture of the scale slip. The registers are made from your own records.', 'না, আমরা তা দাবিও করি না। ওজন আপনি লিখবেন, চাইলে ওজন স্লিপের ছবি রাখবেন। রেজিস্টার তৈরি হয় আপনার নিজের হিসাব থেকে।')),
                $faq($raw('Which printer do I need?', 'কোন প্রিন্টার লাগবে?'), $raw('A 58 mm or 80 mm Bluetooth receipt printer with the Android app, or any printer at the computer. Without one, a slip is shared as a picture.', 'Android অ্যাপে ৫৮ বা ৮০ মিমি Bluetooth রসিদ প্রিন্টার, কম্পিউটারে যেকোনো প্রিন্টার। প্রিন্টার না থাকলে স্লিপ ছবি হিসেবে পাঠানো যায়।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You are told in time. After that everything can still be opened and exported; only new entries stop.', 'আগে থেকে কয়েকবার জানানো হয়। এরপর পুরোনো সব দেখা ও নামানো যাবে, শুধু নতুন লেখা বন্ধ থাকবে।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('A thousand maunds milled. What did a kilogram cost?', 'হাজার মণ ধান ভাঙল। এক কেজি চালে খরচ কত পড়ল?'),
                    'before_label' => $raw('With a book', 'খাতার হিসাবে'), 'after_label' => $raw('With Rice Mill Manager', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('Wet paddy is bought by guess', 'ভেজা ধান কেনা হয় আন্দাজে'),
                        $line('The yield falls and nobody knows with which paddy', 'ফলন কমে, কোন ধানে কমল কেউ জানে না'),
                        $line('The collector has the money, the book has another sum', 'আদায়কারীর হাতে এক টাকা, খাতায় আরেক'),
                        $line('The last day for the government rice comes too soon', 'সরকারি চালের শেষ তারিখ চলে আসে, চাল বাকি'),
                        $line('An inspection is announced and the papers are in five places', 'পরিদর্শনের খবর এলে কাগজ খুঁজতে দিন যায়'),
                    ],
                    'solutions' => [
                        $line('Moisture in, and the kilograms and taka that go off are there', 'আর্দ্রতা দিলেই কত কেজি, কত টাকা বাদ তা দেখায়'),
                        $line('Yield by variety, seller, shift and machine side by side', 'জাত, বিক্রেতা, শিফট ও মেশিন ধরে ফলন পাশাপাশি'),
                        $line('His money stands apart until you have counted it', 'আপনি গুনে বুঝে না নেওয়া পর্যন্ত তাঁর হাতের টাকা আলাদা'),
                        $line('Tons left and tons a day, every morning', 'কত টন বাকি, দিনে কত লাগবে, রোজ সকালে সামনে'),
                        $line('Licences, stock and registers in one press', 'লাইসেন্স, মজুদ ও রেজিস্টার এক চাপে'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('How much goes off for moisture? The needle shows it', 'আর্দ্রতায় কত বাদ? কাঁটাই দেখাবে'),
                    'body' => $raw('<p>Enter what the moisture meter says. The needle moves, and beside it stand the kilograms and the taka that go off. The same line is printed on the slip of the farmer.</p>', '<p>মিটারে যা দেখলেন লিখুন। কাঁটা নড়বে, পাশে আসবে কত কেজি ও কত টাকা বাদ গেল। একই লাইন কৃষকের স্লিপেও ছাপা হয়।</p>'),
                    'points' => [$line('By the dry weight, or by your own table', 'শুকনা ওজনের সূত্রে, বা আপনার নিজের তালিকায়'), $line('Dry paddy never gets extra weight', 'শুকনা ধানে বাড়তি ওজন যোগ হয় না')],
                    'image' => $picture('moisture'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'paper', 'heading' => $raw('Follow one lot to the last kilogram', 'একটি চালান, শেষ কেজি পর্যন্ত'),
                    'body' => $raw('<p>Paddy is always rice, khud, kura, tush, what dried away and what is missing. If it does not add up, it is red. It is never hidden.</p>', '<p>ধান মানে চাল, খুদ, কুঁড়া, তুষ, শুকিয়ে কমা আর ঘাটতি। না মিললে লাল দেখায়, লুকায় না।</p>'), 'points' => [],
                    'image' => $picture('flow'), 'image_whole' => true, 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'heading' => $raw('The godown, seen from above', 'উপর থেকে দেখা গুদাম'),
                    'body' => $raw('<p>Which stack holds which variety, how many bags, and which should go first. Press a stack to open it.</p>', '<p>কোন খামালে কোন জাত, কয় বস্তা, কোনটা আগে বের করা দরকার। খামালে চাপ দিলে ভেতরের সব হিসাব।</p>'), 'points' => [],
                    'image' => $picture('godown'), 'image_whole' => true, 'image_side' => 'right',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('For the hat, the mill and the gate', 'হাট, মিল আর গেট, সবখানের জন্য')]],
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    ['icon' => 'user-plus', 'title' => $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), 'text' => $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')],
                    ['icon' => 'inbox-stack', 'title' => $raw('Write the godown of today', 'আজকের গুদাম লিখুন'), 'text' => $raw('The kind of your mill, and how much paddy and rice there is. It can be done later too.', 'মিলের ধরন বাছুন, কত ধান-চাল আছে লিখুন। পরেও করা যায়।')],
                    ['icon' => 'check-circle', 'title' => $raw('Buy the first paddy', 'প্রথম ধান কিনুন'), 'text' => $raw('Whose paddy, how much and how good, money. That is all.', 'কার ধান, কত ও কেমন, টাকা। এই তিন ধাপেই শেষ।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone app, cloud or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Take what your mill uses.', 'মিলে যা লাগে সেটুকুই নিন।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $raw('When a package ends, nothing is deleted. Old slips, dues and reports can still be opened and exported.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। পুরোনো স্লিপ, বাকি ও রিপোর্ট দেখা ও নামানো যায়।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Write today\'s paddy in it', 'আজকের ধান কেনাটা এখানে লিখে দেখুন'), 'text' => $raw('By night you know what came, what was milled, the yield and the cash.', 'রাতে দেখবেন কত ধান এলো, কত ভাঙল, ফলন কত, ক্যাশে কত।'),
                    'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#trial', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
            ]),
            'seo' => $json(['title' => $raw('Rice mill software for Bangladesh: paddy, yield, stock and dues', 'রাইস মিল সফটওয়্যার: ধান কেনা, ফলন, গুদাম ও বাকির হিসাব'), 'description' => $raw(
                'Paddy purchase slips with moisture, yield and cost of a kilogram, godown, sales, dues and government contracts for rice mills, chatals and arots in Bangladesh. Phone app and cloud, in Bangla. 14 days free.',
                'অটো রাইস মিল, হাসকিং মিল, চাতাল, আড়ত ও চালের পাইকারের ধান কেনা, ফলন, খরচ, গুদাম, বাকি ও সরকারি চুক্তির হিসাব এক অ্যাপে। বাংলায়, অফলাইনেও চলে। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 640, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^(geckox-mill|rice-mill-manager)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $all = $line('Buying, milling, godown, sales, dues, contracts, papers, wages, accounts and reports', 'ধান কেনা, ভাঙানো, গুদাম, বিক্রি, বাকি, চুক্তি, কাগজ, মজুরি, হিসাব ও রিপোর্ট');
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Cloud version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $packages = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For a small mill or a buyer', 'ছোট মিল বা ধান ক্রেতার জন্য'), [499, 2790, 4990],
                [$all, $app, ['included' => false] + $web, $line('1 mill, 3 people, 3 devices', '১টি মিল, ৩ জন, ৩টি ডিভাইস'), $line('2 GB for pictures', 'ছবির জন্য ২ GB')]],
            'web' => [$raw('Cloud only', 'শুধু ক্লাউড'), $raw('For an office with a computer', 'অফিসে কম্পিউটার থাকলে'), [799, 4490, 7990],
                [$all, ['included' => false] + $app, $web, $line('1 mill, 5 people, 5 devices', '১টি মিল, ৫ জন, ৫টি ডিভাইস'), $line('5 GB for pictures', 'ছবির জন্য ৫ GB')]],
            'both' => [$raw('Phone app + cloud', 'মোবাইল + ক্লাউড'), $raw('For the whole mill', 'পুরো মিলের জন্য'), [1199, 6690, 11990],
                [$all, $app, $web, $line('3 mills or godowns, 15 people, 15 devices', '৩টি মিল বা গুদাম, ১৫ জন, ১৫টি ডিভাইস'), $line('10 GB for pictures', 'ছবির জন্য ১০ GB')]],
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
