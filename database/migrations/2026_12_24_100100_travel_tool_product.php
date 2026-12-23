<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Travel under Products, Cloud software: product page /travel-umrah, three packages for 1, 6 and 12 months and a 7-day
 * free trial of Pro. Prices and texts are starting values, edited in Admin → Catalog → Products. The product is made hidden;
 * switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-travel';

    private const SLUG = 'travel-umrah';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'GeckoX Travel';

    public function up(): void
    {
        ProductNicheDefaults::apply();                             // the niche for travel agencies is new
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $step = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'travel')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('GeckoX Travel', 'GeckoX ট্রাভেল')),
            'tagline' => $json($raw(
                'Bookings, visas, tickets and accounts of a travel, Hajj and Umrah agency in one place.',
                'ট্রাভেল, হজ ও উমরাহ এজেন্সির বুকিং, ভিসা, টিকেট ও হিসাব এক জায়গায়।',
            )),
            'features' => $json([
                $feature('clipboard-document-check', $raw('Booking and receipt at the counter', 'কাউন্টারেই বুকিং ও রসিদ'), $raw('Take a booking in three short steps and print a numbered receipt in Bangla with your own logo.', 'ছোট তিনটি ধাপে বুকিং নিন, আর নিজের লোগোসহ সিরিয়াল নম্বরের বাংলা রসিদ প্রিন্ট করুন।')),
                $feature('users', $raw('Batches without overbooking', 'ওভারবুকিং ছাড়া ব্যাচ'), $raw('Seats and beds are held for an unpaid booking and come back by themselves when the time is over.', 'টাকা না দেওয়া বুকিংয়ের সিট ও বেড নির্দিষ্ট সময় ধরে রাখা হয়, সময় শেষে নিজে থেকেই ছেড়ে দেয়।')),
                $feature('identification', $raw('Visa, passport and papers', 'ভিসা, পাসপোর্ট ও কাগজপত্র'), $raw('See what is missing, where each passport is and which date is close. Passport files are kept encrypted.', 'কোন কাগজ বাকি, পাসপোর্ট এখন কোথায়, কোন তারিখ কাছে, সব এক নজরে। পাসপোর্টের ফাইল এনক্রিপ্ট করে রাখা হয়।')),
                $feature('ticket', $raw('PNR and ticket ledger', 'PNR ও টিকেটের হিসাব'), $raw('Several travellers on one PNR. Exchange or refund one ticket and the others stay as they are.', 'এক PNR-এ কয়েকজন যাত্রী। একজনের টিকেট বদল বা রিফান্ড করলে বাকিদের কিছু বদলায় না।')),
                $feature('calculator', $raw('Profit of every departure', 'প্রতিটি যাত্রার লাভ'), $raw('Double-entry accounts in BDT, SAR and USD work in the background. You see dues, supplier balances and the profit of each batch.', 'পেছনে BDT, SAR ও USD-তে ডাবল-এন্ট্রি হিসাব চলে। আপনি দেখেন বকেয়া, সাপ্লায়ারের পাওনা আর প্রতিটি ব্যাচের লাভ।')),
                $feature('device-phone-mobile', $raw('For the group leader on the way', 'পথে গ্রুপ লিডারের জন্য'), $raw('Names, rooms, buses, attendance and expenses on the phone, also without internet.', 'ফোনে নাম, রুম, বাস, হাজিরা ও খরচ, ইন্টারনেট না থাকলেও।')),
            ]),
            'faqs' => $json([
                $faq($raw('Is it connected to Nusuk, e-Hajj or an airline system?', 'এটা কি Nusuk, ই-হজ বা এয়ারলাইনের সিস্টেমের সঙ্গে যুক্ত?'), $raw('No. You type those references in, or take a ready Excel file and pictures for the portal.', 'না। রেফারেন্স নম্বর আপনি নিজে লিখবেন, অথবা পোর্টালের জন্য সাজানো Excel ও ছবি নামিয়ে নেবেন।')),
                $faq($raw('Can my staff see the profit?', 'স্টাফ কি লাভ দেখতে পাবে?'), $raw('Only who you allow. The front desk takes bookings and payments but sees neither cost nor profit, also not in a file.', 'যাকে অনুমতি দেবেন শুধু সে। ফ্রন্ট ডেস্ক বুকিং ও পেমেন্ট নেয়, কিন্তু খরচ বা লাভ দেখে না, ফাইলেও না।')),
                $faq($raw('We work in Excel now. Can we bring our data?', 'এখন Excel-এ কাজ করি। তথ্য আনা যাবে?'), $raw('Yes. There is an Excel template for travellers and one for opening balances.', 'যাবে। যাত্রী ও শুরুর ব্যালেন্সের জন্য আলাদা Excel টেমপ্লেট আছে।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still see, print and download everything. New entries start again when you renew.', 'আগের সবকিছু দেখা, প্রিন্ট ও ডাউনলোড করা যাবে। নতুন এন্ট্রি আবার চালু হবে নবায়ন করলে।')),
            ]),
            'landing' => $json([
                ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    $step('briefcase', $raw('Make a package', 'প্যাকেজ বানান'), $raw('Flight, hotels, visa, food and guide. The cost and a price come out by themselves.', 'ফ্লাইট, হোটেল, ভিসা, খাবার ও গাইড দিন। খরচ ও দাম নিজে থেকে বের হবে।')),
                    $step('users', $raw('Open a batch and book', 'ব্যাচ খুলে বুকিং নিন'), $raw('Seats and rooms count down while you book.', 'বুকিং নিলে সিট ও রুম নিজে থেকেই কমে।')),
                    $step('banknotes', $raw('Take payments', 'পেমেন্ট নিন'), $raw('Receipt, dues and accounts are written together.', 'রসিদ, বকেয়া ও হিসাব একসঙ্গে লেখা হয়ে যায়।')),
                ]]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Software for travel, Hajj and Umrah agencies', 'ট্রাভেল, হজ ও উমরাহ এজেন্সির সফটওয়্যার'), 'description' => $raw(
                'Bookings, batches, visas, passports, tickets, dues and accounts for travel, Hajj and Umrah agencies in Bangladesh. Bangla receipts. Try it free for 7 days.',
                'বাংলাদেশের ট্রাভেল, হজ ও উমরাহ এজেন্সির বুকিং, ব্যাচ, ভিসা, পাসপোর্ট, টিকেট, বকেয়া ও হিসাব। বাংলা রসিদ। ৭ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 530, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^geckox-travel(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $always = [$line(true, 'Bookings, visas, tickets and full accounts', 'বুকিং, ভিসা, টিকেট ও পুরো হিসাব'), $line(true, 'Bangla receipts, PDF and Excel', 'বাংলা রসিদ, PDF ও Excel')];
        $extras = fn (bool $pro, bool $business) => [
            $line($pro, 'Leads, sub-agents, Hajj and group leader app', 'লিড, সাব-এজেন্ট, হজ ও গ্রুপ লিডারের অ্যাপ'), $line($pro, 'Payment links, bank matching and salaries', 'পেমেন্ট লিংক, ব্যাংক মিলানো ও বেতন'),
            $line($business, 'Several branches and partner agencies', 'একাধিক শাখা ও সহযোগী এজেন্সি'),
        ];
        $size = fn (string $en, string $bn) => $line(true, $en, $bn);
        $tiers = [
            'starter' => [$raw('Starter', 'স্টার্টার'), $raw('For a small office', 'ছোট অফিসের জন্য'), [999, 5390, 9590], [$size('3 users, 5 open batches', '৩ জন ইউজার, ৫টি চলমান ব্যাচ'), $size('2 GB for papers, 300 messages a month', 'কাগজপত্রে ২ GB, মাসে ৩০০ মেসেজ'), ...$always, ...$extras(false, false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For an Umrah and Hajj agency', 'উমরাহ ও হজ এজেন্সির জন্য'), [2499, 13490, 23990], [$size('10 users, 25 open batches', '১০ জন ইউজার, ২৫টি চলমান ব্যাচ'), $size('10 GB for papers, 2,000 messages a month', 'কাগজপত্রে ১০ GB, মাসে ২,০০০ মেসেজ'), ...$always, ...$extras(true, false)]],
            'business' => [$raw('Business', 'বিজনেস'), $raw('For an agency with branches', 'শাখা আছে এমন এজেন্সির জন্য'), [4999, 26990, 47990], [$size('Any number of users and batches', 'যত খুশি ইউজার ও ব্যাচ'), $size('50 GB for papers, 10,000 messages a month', 'কাগজপত্রে ৫০ GB, মাসে ১০,০০০ মেসেজ'), ...$always, ...$extras(true, true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('7-day free trial', '৭ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false,
            'features' => $json([$line(true, 'Everything in Pro for 7 days', '৭ দিন Pro-র সব সুবিধা'), ...$always, ...$extras(true, false)]), 'sort' => $sort++,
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
