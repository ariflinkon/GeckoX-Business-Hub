<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Salon & Parlour under Products, Cloud software: product page /salon-parlour-software, three packages for 1, 6 and 12 months and
 * a 7-day free trial of Pro. Prices and texts are starting values, edited in Admin → Catalog → Products. The product is made hidden;
 * switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-salon';

    private const SLUG = 'salon-parlour-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Salon & Parlour';

    public function up(): void
    {
        ProductNicheDefaults::apply();                             // the niche for salons is new
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $step = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'beauty')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Salon & Parlour', 'সেলুন ও পার্লার')),
            'tagline' => $json($raw(
                'Bookings, walk-ins, bills and the day sheet of a salon or beauty parlour in one place.',
                'সেলুন ও বিউটি পার্লারের বুকিং, ওয়াক-ইন, বিল ও দিনের হিসাব এক জায়গায়।',
            )),
            'features' => $json([
                $feature('calendar-days', $raw('A booking board for the day', 'সারা দিনের বুকিং বোর্ড'), $raw('One column for each person. Drag a booking to change its time. The same person or chair is never booked twice.', 'প্রতি স্টাফের আলাদা কলাম। টেনে সময় বদলান। একই স্টাফ বা চেয়ার একই সময়ে দুবার বুক হয় না।')),
                $feature('clock', $raw('Work while the colour sets', 'রঙের অপেক্ষায় অন্য কাজ'), $raw('Setting time is kept apart, so the same person can take another customer in between.', 'রঙ বসার সময়টা আলাদা রাখা থাকে, তাই সেই ফাঁকে একই স্টাফ আরেকজনের কাজ নিতে পারেন।')),
                $feature('queue-list', $raw('Tokens for walk-ins', 'ওয়াক-ইনের টোকেন'), $raw('A number and an estimated wait for each. The TV shows only numbers, no names.', 'সিরিয়াল নম্বর ও আনুমানিক অপেক্ষার সময়। টিভিতে শুধু নম্বর দেখায়, নাম নয়।')),
                $feature('link', $raw('Your own booking page', 'নিজের অনলাইন বুকিং পেজ'), $raw('Customers choose a service and a free time from a link or QR. It is a booking once you accept it.', 'লিংক বা QR থেকে কাস্টমার সার্ভিস ও ফাঁকা সময় বেছে অনুরোধ পাঠান। আপনি গ্রহণ করলে তবেই বুকিং।')),
                $feature('receipt-percent', $raw('Bills in Bangla', 'বাংলায় বিল ও রসিদ'), $raw('Services and products on one bill, discount limits, tips, split payment and dues. Prints on 58 mm, 80 mm and A4.', 'এক বিলে সার্ভিস ও পণ্য, ছাড়ের সীমা, টিপস, ভাগ করে পেমেন্ট ও বকেয়া। ৫৮ মি.মি., ৮০ মি.মি. ও A4 প্রিন্ট।')),
                $feature('signal-slash', $raw('Works without internet', 'ইন্টারনেট না থাকলেও চলে'), $raw('Bills and tokens go on, and are sent by themselves when the connection is back.', 'বিল ও টোকেন চলতে থাকে, সংযোগ ফিরলে নিজে থেকেই জমা হয়ে যায়।')),
                $feature('sparkles', $raw('Bridal files and home service', 'ব্রাইডাল ও হোম সার্ভিস'), $raw('Holud, wedding and reception in one quotation, with instalments and the team of each day.', 'হলুদ, বিয়ে ও বউভাত এক কোটেশনে। কিস্তি আর কোন দিন কে যাবেন, সব লেখা থাকে।')),
                $feature('users', $raw('Commission and wages', 'কমিশন ও বেতন'), $raw('Commission is worked out from each bill. Attendance, leave, advances and tips go into one slip.', 'প্রতি বিল থেকে কমিশন নিজে হিসাব হয়। হাজিরা, ছুটি, অগ্রিম ও টিপস মিলে এক স্লিপ।')),
                $feature('cube', $raw('Stock down to the gram', 'গ্রাম ধরে স্টক'), $raw('Each service takes its materials from the stock. Expired goods cannot be used.', 'কোন সার্ভিসে কতটুকু লাগল তা স্টক থেকে কমে। মেয়াদ শেষ পণ্য ব্যবহার করা যায় না।')),
                $feature('gift', $raw('Packages, membership and gift cards', 'প্যাকেজ, মেম্বারশিপ ও গিফট কার্ড'), $raw('Money taken ahead is kept apart from income until the service is given.', 'আগে নেওয়া টাকা সেবা না দেওয়া পর্যন্ত আয় থেকে আলাদা থাকে।')),
                $feature('banknotes', $raw('Cash, expenses and profit', 'ক্যাশ, খরচ ও লাভ'), $raw('Count the drawer at night, write rent and bills, and see the profit of the month.', 'রাতে ক্যাশ মেলান, ভাড়া ও বিল লিখুন, মাস শেষে লাভ দেখুন।')),
                $feature('shield-check', $raw('Private notes and pictures', 'গোপন তথ্য ও ছবি'), $raw('Allergies, colour formulas and before and after pictures are encrypted. A picture is shown only with consent.', 'এলার্জি, রঙের ফর্মুলা ও আগে-পরের ছবি এনক্রিপ্ট থাকে। অনুমতি ছাড়া কোনো ছবি প্রচারে যায় না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can my staff see the phone numbers of customers?', 'স্টাফ কি কাস্টমারের ফোন নম্বর দেখতে পাবে?'), $raw('No. Staff see only their own work of the day, without numbers, the customer list or the income.', 'না। স্টাফ শুধু নিজের দিনের কাজ দেখে। ফোন নম্বর, কাস্টমারের তালিকা বা মোট আয় দেখে না।')),
                $faq($raw('How do my staff sign in?', 'কর্মচারীরা কীভাবে ঢুকবে?'), $raw('You connect the phone or computer once with a code. After that everybody chooses a name and enters a PIN.', 'আপনি কোড দিয়ে ফোন বা কম্পিউটারটি একবার যুক্ত করবেন। এরপর যে যার নাম বেছে PIN দিয়ে ঢুকবে।')),
                $faq($raw('Does the bKash or Nagad payment come to you?', 'bKash বা Nagad-এর টাকা কি আপনাদের কাছে আসে?'), $raw('No. The advance goes straight to your own number. The customer writes the TrxID and you check it.', 'না। অগ্রিমের টাকা সরাসরি আপনার নিজের নম্বরে যায়। কাস্টমার TrxID লিখে দেন, আপনি মিলিয়ে নেন।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still see and print everything. New entries start again when you renew.', 'আগের সবকিছু দেখা ও প্রিন্ট করা যাবে। নতুন এন্ট্রি আবার চালু হবে নবায়ন করলে।')),
            ]),
            'landing' => $json([
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    $step('building-storefront', $raw('Choose your kind of business', 'ব্যবসার ধরন বাছুন'), $raw('A list of services with times is ready. You only add the prices.', 'সময়সহ সার্ভিসের তালিকা তৈরি থাকে। আপনি শুধু দাম লিখবেন।')),
                    $step('users', $raw('Add your staff', 'কর্মচারী যোগ করুন'), $raw('A name, what they do and a PIN.', 'নাম, কোন কাজ করেন আর একটি PIN।')),
                    $step('calendar-days', $raw('Take the first booking', 'প্রথম বুকিং নিন'), $raw('Or give a token to whoever walks in.', 'অথবা যিনি এসে গেছেন তাঁকে টোকেন দিন।')),
                ]]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Salon and beauty parlour software', 'সেলুন ও বিউটি পার্লার সফটওয়্যার'), 'description' => $raw(
                'Booking board, online booking page, bridal files, bills, commission, stock and accounts for salons and beauty parlours in Bangladesh. In Bangla. Try it free for 7 days.',
                'বাংলাদেশের সেলুন ও বিউটি পার্লারের বুকিং বোর্ড, অনলাইন বুকিং পেজ, ব্রাইডাল, বিল, কমিশন, স্টক ও হিসাব। বাংলায়। ৭ দিন ফ্রি।',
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
            if (preg_match('/^geckox-salon(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $always = [$line(true, 'Booking board, tokens and online booking page', 'বুকিং বোর্ড, টোকেন ও অনলাইন বুকিং পেজ'), $line(true, 'Bills, dues and day sheet', 'বিল, বকেয়া ও দিনের হিসাব'), $line(true, 'WhatsApp share buttons', 'WhatsApp-এ শেয়ারের বাটন'),
            $line(true, 'Stock, commission, wages and accounts', 'স্টক, কমিশন, বেতন ও হিসাব'), $line(true, 'Packages, membership and gift cards', 'প্যাকেজ, মেম্বারশিপ ও গিফট কার্ড')];
        $bridal = fn (bool $in) => $line($in, 'Bridal files and home service', 'ব্রাইডাল ও হোম সার্ভিস');
        $size = fn (string $en, string $bn) => $line(true, $en, $bn);
        $tiers = [
            'starter' => [$raw('Starter', 'স্টার্টার'), $raw('For a small salon', 'ছোট সেলুন বা পার্লারের জন্য'), [499, 2690, 4790], [$size('Up to 3 staff', '৩ জন পর্যন্ত কর্মচারী'), ...$always, $bridal(false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For a busy parlour', 'ব্যস্ত পার্লারের জন্য'), [999, 5390, 9590], [$size('Up to 12 staff', '১২ জন পর্যন্ত কর্মচারী'), ...$always, $bridal(true)]],
            'business' => [$raw('Business', 'বিজনেস'), $raw('For a large team', 'বড় টিমের জন্য'), [1999, 10790, 19190], [$size('Any number of staff', 'যত খুশি কর্মচারী'), $size('Any number of branches', 'যত খুশি শাখা'), ...$always, $bridal(true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('7-day free trial', '৭ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false,
            'features' => $json([$line(true, 'Everything in Pro for 7 days', '৭ দিন Pro-র সব সুবিধা'), ...$always, $bridal(true)]), 'sort' => $sort++,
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
