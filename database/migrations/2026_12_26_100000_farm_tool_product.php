<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Farm (poultry and dairy) under Products, Cloud software: product page /poultry-dairy-farm-software, three packages (phone, web, both) in three sizes
 * for 1, 6 and 12 months, one for dealers, a free step that is off, and a 14-day free trial with phone and web. No price is written here: every
 * package is off sale until an administrator fills the table in Admin → Catalog → the product → Prices. The product is made hidden; switching it on
 * is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-farm';

    private const SLUG = 'poultry-dairy-farm-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Farm';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $picture = fn (string $name) => '/images/tools/'.self::CODE."/$name.jpg";

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'agriculture')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Farm', 'খামার')),
            'tagline' => $json($raw(
                'The book of a poultry and dairy farm: daily work, real cost, vaccines, cattle, milk, sales and debts, on the phone and on the web.',
                'পোল্ট্রি ও ডেইরি খামারের পুরো খাতা: দৈনিক লেখা, আসল খরচ, টিকা, গরু, দুধ, বিক্রি ও দেনা-পাওনা, মোবাইলে ও ওয়েবে।',
            )),
            'features' => $json([
                $feature('pencil-square', $raw('A day in half a minute', 'আধা মিনিটে এক দিনের হিসাব'), $raw('Deaths, feed, water and heat on one screen with large keys. "As yesterday" fills in what is the same.', 'মৃত্যু, খাদ্য, পানি ও তাপ এক স্ক্রিনে, বড় বোতামে। যা একই, "গতকালের মতোই" চাপলে বসে যায়।')),
                $feature('signal-slash', $raw('Works without internet', 'ইন্টারনেট ছাড়াই চলে'), $raw('Write in the shed. What you wrote goes up by itself when the line is back.', 'শেডে বসেই লিখুন। লাইন ফিরলে লেখা নিজে উঠে যায়।')),
                $feature('scale', $raw('The price below which you lose', 'কত দরে বেচলে লোকসান'), $raw('Chicks, feed, medicine and power are added up day by day, down to one kilogram, one egg and one litre.', 'বাচ্চা, খাদ্য, ওষুধ ও বিদ্যুৎ প্রতিদিন যোগ হয়ে এক কেজি, এক ডিম বা এক লিটারের আসল খরচ দেখায়।')),
                $feature('lock-closed', $raw('A lock after medicine', 'ওষুধের পর তালা'), $raw('Milk, eggs and meat cannot be sold until the days on the label are over. If the days are not known, the vet has to say.', 'লেবেলে লেখা দিন না পেরোলে দুধ, ডিম ও মাংস বেচা যায় না। দিন জানা না থাকলে ডাক্তারকে জিজ্ঞেস করতে বলে।')),
                $feature('calendar-days', $raw('Heat, breeding and calving on their day', 'গরম, বীজ ও প্রসব, ঠিক দিনে'), $raw('Every cow has a ring that shows where she stands and what comes next.', 'প্রতিটি গাভীর একটি চক্র আছে। এখন কোথায় আছে, সামনে কী, এক নজরে।')),
                $feature('bell-alert', $raw('Signs before it is late', 'দেরি হওয়ার আগে সংকেত'), $raw('Feed or water below the week before is told on the same day, with what to look at. It names no disease; that is for the vet.', 'আগের সপ্তাহের চেয়ে খাদ্য বা পানি কমলে সেদিনই জানায়, কী কী দেখবেন তা-সহ। রোগের নাম বলে না, সেটা ডাক্তারের কাজ।')),
                $feature('banknotes', $raw('Debts, dealers and instalments', 'দেনা, ডিলার ও কিস্তি'), $raw('The book of the dealer beside your own shows which line differs. Buying on credit shows what it really costs.', 'ডিলারের খাতা আর নিজের খাতা পাশাপাশি রেখে কোন লাইনে গরমিল তা দেখায়। বাকিতে কিনলে আসলে কত বেশি লাগে, সেটাও।')),
                $feature('users', $raw('Workers see only their work', 'কর্মী দেখে শুধু নিজের কাজ'), $raw('They come in with a PIN, write for their own shed, and see no price and no profit.', 'PIN দিয়ে ঢোকে, নিজের শেডের হিসাব লেখে। দর বা লাভ দেখে না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('The phone app does. You can write for days without a line, and it is all sent when the line is back. The web needs internet.', 'মোবাইল অ্যাপ চলবে। কয়েক দিন লাইন না থাকলেও লিখতে পারবেন, লাইন ফিরলে সব নিজে উঠে যাবে। ওয়েবে ইন্টারনেট লাগে।')),
                $faq($raw('Phone app, web or both?', 'মোবাইল, ওয়েব, নাকি দুটোই?'), $raw('The whole daily work is in each of them. Without internet, scanning, reminders and the Bluetooth scale are only in the app. The wide book of all houses and pasting from Excel are only on the web.', 'মূল কাজ পুরোটাই যেকোনো একটিতে চলে। ইন্টারনেট ছাড়া লেখা, স্ক্যান, স্মারক ও Bluetooth দাঁড়িপাল্লা শুধু অ্যাপে। সব শেডের বড় ছক ও Excel থেকে বসানো শুধু ওয়েবে।')),
                $faq($raw('We have birds and cattle. Which size?', 'মুরগি আর গরু দুটোই আছে। কোন আকার নেব?'), $raw('The larger of the two steps. Going over the size never stops the daily work; only a new batch or a bought animal waits for a larger package.', 'দুটির মধ্যে যেটি বড় ধাপ, সেটি। আকার পেরোলেও দৈনিক লেখা থামে না। শুধু নতুন ব্যাচ বা কেনা গরু তুলতে বড় প্যাকেজ লাগে।')),
                $faq($raw('Does it name diseases or doses?', 'এটা কি রোগ বা ওষুধের মাত্রা বলে দেয়?'), $raw('No. It shows what has changed and puts together what the vet needs to know. The vet decides.', 'না। কী বদলেছে তা দেখায়, আর ডাক্তারকে যা জানাতে হবে তা গুছিয়ে দেয়। সিদ্ধান্ত ডাক্তারের।')),
                $faq($raw('Will it make my farm profitable?', 'এটা চালালে কি লাভ হবে?'), $raw('Nobody can promise that. It shows what a kilogram, an egg or a litre costs you, so that you decide with numbers.', 'সেই কথা কেউ দিতে পারে না। এক কেজি, এক ডিম বা এক লিটারে আপনার আসল খরচ কত তা দেখায়, যাতে হিসাব দেখে সিদ্ধান্ত নিতে পারেন।')),
                $faq($raw('Who sees my debts and deaths?', 'আমার দেনা ও মৃত্যুর হিসাব কে দেখে?'), $raw('You, and those you let in, each as far as you allow. No dealer, company or bank sees anything without your permission.', 'আপনি, আর যাঁকে যতটুকু অনুমতি দেবেন তিনি। আপনার অনুমতি ছাড়া ডিলার, কোম্পানি বা ব্যাংক কিছুই দেখে না।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that you can read and download everything, but not write. Reminders of vaccines and calving for running batches and cows go on.', 'আরও ৭ দিন সময় পাবেন। এরপর সব দেখা ও নামানো যাবে, নতুন লেখা যাবে না। চলমান ব্যাচের টিকা ও গাভীর প্রসবের স্মারক চলতেই থাকবে।')),
            ]),
            'landing' => $json([
                ['type' => 'media_text', 'data' => [
                    'heading' => $raw('Sell today, or keep them?', 'আজ বেচব, না রাখব?'),
                    'body' => $raw('<p>Write the price of the day. The next seven days stand beside each other, worked out from your own weights and your own feed. You can change every number it goes by.</p>', '<p>আজকের দর লিখুন। আপনার নিজের ওজন ও খাদ্যের হিসাব ধরে সামনের সাত দিন পাশাপাশি দেখায়। যে সংখ্যা ধরে হিসাব, তার প্রতিটি বদলে দেখা যায়।</p>'),
                    'image' => $picture('keep'), 'image_side' => 'right',
                ]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $raw('Real screens, invented farm', 'আসল স্ক্রিন, বানানো খামার'), 'images' => [
                    ['image' => $picture('phone'), 'caption' => $raw('On the phone: the work of today, the keys for the daily book, the line of a flock and the ring of a cow', 'মোবাইলে: আজকের কাজ, দৈনিক লেখার বোতাম, ঝাঁকের রেখা ও গাভীর চক্র')],
                    ['image' => $picture('flock'), 'caption' => $raw('The line of the flock beside the batch before it', 'ঝাঁকের রেখা, পাশে আগের ব্যাচ')],
                    ['image' => $picture('cow'), 'caption' => $raw('The ring of a cow: days since calving, the next heat, milk', 'গাভীর চক্র: প্রসবের পর কত দিন, পরের গরম, দুধ')],
                    ['image' => $picture('today'), 'caption' => $raw('What has to be done now, and all houses in one table', 'এখনকার কাজ, আর সব শেড এক ছকে')],
                ]]],
                ['type' => 'chick_cost', 'data' => []],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'compare', 'data' => ['heading' => $raw('What is where', 'কোনটা কোথায়'), 'col_us' => $raw('Phone + web', 'মোবাইল + ওয়েব'), 'col_a' => $raw('Phone app', 'মোবাইল অ্যাপ'), 'col_b' => $raw('Web', 'ওয়েব'), 'rows' => array_map(
                    fn (array $r): array => ['label' => $raw($r[0], $r[1]), 'us' => 'yes', 'a' => $r[2], 'b' => $r[3]], [
                        ['The daily book, vaccines, sales, money and reports', 'দৈনিক লেখা, টিকা, বিক্রি, টাকা ও রিপোর্ট', 'yes', 'yes'],
                        ['Medicine lock, warning signs, download of your data', 'ওষুধের তালা, আগাম সংকেত, নিজের তথ্য নামানো', 'yes', 'yes'],
                        ['Writing without internet', 'ইন্টারনেট ছাড়া লেখা', 'yes', 'no'],
                        ['Reminders, scanning and the Bluetooth scale', 'স্মারক, স্ক্যান ও Bluetooth দাঁড়িপাল্লা', 'yes', 'no'],
                        ['The wide book of all houses with the keyboard', 'কীবোর্ডে সব শেডের বড় ছক', 'no', 'yes'],
                        ['Pasting from Excel', 'Excel থেকে বসানো', 'no', 'yes'],
                    ])]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Phone, web or both', 'মোবাইল, ওয়েব বা দুটোই'), 'text' => $raw('The price goes by the size of the farm. What keeps animals and people safe is in every package.', 'দাম খামারের আকার ধরে। পশু ও মানুষের নিরাপত্তার সবকিছু প্রতিটি প্যাকেজে আছে।')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Poultry and dairy farm software for Bangladesh', 'পোল্ট্রি ও ডেইরি খামারের হিসাবের সফটওয়্যার'), 'description' => $raw(
                'Daily book, cost per kilogram, vaccines, eggs, cattle, milk, sales and debts of poultry and dairy farms in Bangladesh. Phone app and web, in Bangla. 14 days free.',
                'বাংলাদেশের পোল্ট্রি ও ডেইরি খামারের দৈনিক হিসাব, কেজিপ্রতি খরচ, টিকা, ডিম, গরু, দুধ, বিক্রি ও দেনা-পাওনা। মোবাইল অ্যাপ ও ওয়েব, বাংলায়। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 550, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^geckox-farm(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $parts = fn (bool $phone, bool $web) => [
            $line(true, 'Daily book, batches or cattle, vaccines, sales, money, reports and export', 'দৈনিক লেখা, ব্যাচ বা গরু, টিকা, বিক্রি, টাকা, রিপোর্ট ও export'),
            $line(true, 'Medicine lock, warning signs and the antibiotic book', 'ওষুধের মেয়াদের তালা, আগাম সংকেত ও অ্যান্টিবায়োটিকের খাতা'),
            $line($phone, 'Phone app: works without internet, reminders, scanning, Bluetooth scale', 'মোবাইল অ্যাপ: ইন্টারনেট ছাড়া চলে, স্মারক, স্ক্যান, Bluetooth দাঁড়িপাল্লা'),
            $line($web, 'Web: the wide book of all houses, pasting from Excel, comparisons', 'ওয়েব: সব শেডের বড় ছক, Excel থেকে বসানো, তুলনা'),
        ];
        $packages = [
            'mobile' => [$raw('Phone app', 'মোবাইল অ্যাপ'), $raw('For work in the shed', 'শেডে দাঁড়িয়ে কাজের জন্য'), $parts(true, false)],
            'web' => [$raw('Web', 'ওয়েব'), $raw('For the computer in the office', 'অফিসের কম্পিউটারের জন্য'), $parts(false, true)],
            'both' => [$raw('Phone app + web', 'মোবাইল অ্যাপ + ওয়েব'), $raw('Both, with the same data', 'দুটোই, একই তথ্য'), $parts(true, true)],
        ];
        $sizes = ['s' => [$raw('up to 2,000 birds or 10 cattle', '২,০০০ পাখি বা ১০ গরু পর্যন্ত'), '3', '৩'], 'm' => [$raw('up to 10,000 birds or 50 cattle', '১০,০০০ পাখি বা ৫০ গরু পর্যন্ত'), '8', '৮'],
            'l' => [$raw('up to 30,000 birds or 200 cattle', '৩০,০০০ পাখি বা ২০০ গরু পর্যন্ত'), '20', '২০']];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Phone app and web, both switched on', 'মোবাইল ও ওয়েব দুটোই চালু')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'both-m', 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'is_active' => true, 'features' => $json($parts(true, true)), 'sort' => $sort++,
        ]);
        $paid = ['price_bdt' => 0, 'is_trial' => false, 'is_active' => false];
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($packages as $code => [$name, $summary, $features]) {
                foreach ($sizes as $size => [$words, $phones, $bangla]) {
                    $this->plan($product, $paid + [
                        'name' => $json(['en' => "{$name['en']}, {$words['en']}", 'bn' => "{$name['bn']}, {$words['bn']}"]), 'summary' => $json($summary), 'billing_period' => $period,
                        'license_plan' => "$code-$size", 'license_months' => $months, 'is_popular' => "$code-$size" === 'both-m',
                        'features' => $json([$line(true, ucfirst($words['en']), $words['bn']), ...($code === 'web' ? [] : [$line(true, "Up to $phones phones", "{$bangla}টি পর্যন্ত ফোন")]), ...$features]), 'sort' => $sort++,
                    ]);
                }
            }
            $this->plan($product, $paid + [
                'name' => $json($raw('Dealer and company', 'ডিলার ও কোম্পানি')), 'summary' => $json($raw('For those who give chicks and feed to many farms', 'যাঁরা অনেক খামারে বাচ্চা ও খাদ্য দেন')), 'billing_period' => $period,
                'license_plan' => 'dealer', 'license_months' => $months, 'is_popular' => false,
                'features' => $json([$line(true, 'Up to 100 contract farms', '১০০টি পর্যন্ত চুক্তির খামার'), $line(true, 'Any number of birds, cattle and phones', 'পাখি, গরু ও ফোনের সংখ্যায় সীমা নেই'), ...$parts(true, true)]), 'sort' => $sort++,
            ]);
        }
        $this->plan($product, $paid + [
            'name' => $json($raw('Very small, free', 'খুব ছোট, ফ্রি')), 'summary' => $json($raw('To begin with', 'শুরু করার জন্য')), 'billing_period' => 'yearly', 'license_plan' => 'free', 'license_months' => 12, 'is_popular' => false,
            'features' => $json([$line(true, 'One batch or 3 cattle', '১টি ব্যাচ বা ৩টি গরু'), $line(true, 'Up to 2 phones', '২টি পর্যন্ত ফোন'), ...$parts(true, true)]), 'sort' => $sort++,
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
