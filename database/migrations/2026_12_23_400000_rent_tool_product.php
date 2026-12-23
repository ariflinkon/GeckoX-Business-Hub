<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Landlord & Rent Manager under Products, Cloud software, in the new niche "Property & rent": product page
 * /landlord-rent-manager, three packages for 1, 6 and 12 months and a 14-day free trial of Pro. Prices and texts are starting
 * values, edited in Admin → Catalog → Products. The product is made hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-rent';

    private const SLUG = 'landlord-rent-manager';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'GeckoX Landlord & Rent Manager';

    public function up(): void
    {
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');

        [$en, $bn, $icon] = ProductNicheDefaults::NICHES['property'];
        DB::table('product_niches')->insertOrIgnore([
            'slug' => 'property', 'name' => $json($raw($en, $bn)), 'icon' => $icon, 'sort' => 1 + (int) DB::table('product_niches')->max('sort'), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->where('menu', 'products')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'property')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('GeckoX Landlord & Rent Manager', 'জেকোএক্স বাড়িওয়ালা ও ভাড়া ম্যানেজার')),
            'tagline' => $json($raw(
                'Know who has paid, how much cash the caretaker holds, and what to show the tax office.',
                'কে ভাড়া দিয়েছে, কেয়ারটেকারের হাতে কত টাকা, আর কর অফিসে কী দেখাবেন, সব এক জায়গায়।',
            )),
            'features' => $json([
                $feature('banknotes', $raw('Caretaker cash handover', 'কেয়ারটেকারের ক্যাশ হ্যান্ডওভার'), $raw('Money in the caretaker\'s hand is shown as his until he hands it over and you confirm. You see how much, and since when.', 'কেয়ারটেকার টাকা তুললে তা তার হাতেই দেখায়। সে জমা দিলে আর আপনি বুঝে পেয়েছেন বললে তবেই তা আপনার। কত টাকা, কবে থেকে, সব দেখা যায়।')),
                $feature('document-check', $raw('Tax file, July to June', 'ট্যাক্স ফাইল, জুলাই থেকে জুন'), $raw('Rent by unit and month, costs and holding tax in one PDF and Excel for your tax lawyer, with bank deposit slips beside the rent.', 'ইউনিট ও মাস ধরে ভাড়া, খরচ ও হোল্ডিং ট্যাক্স এক PDF ও Excel-এ, আপনার কর আইনজীবীর জন্য। ভাড়ার পাশেই ব্যাংকে জমার স্লিপ।')),
                $feature('scale', $raw('Rule guard for Dhaka North', 'ঢাকা উত্তরের নিয়ম গার্ড'), $raw('Warns before you take too much advance or raise the rent too early, and shows the first allowed date.', 'বেশি অগ্রিম নিলে বা সময়ের আগে ভাড়া বাড়াতে গেলে আগেই জানায়, আর কবে থেকে বাড়ানো যাবে তা দেখায়।')),
                $feature('building-office-2', $raw('Run buildings for many owners', 'অনেক মালিকের বাড়ি চালান'), $raw('For rent collection and property management: commission per building and a monthly statement for each owner.', 'ভাড়া তোলা ও বাড়ি দেখাশোনার ব্যবসার জন্য। বাড়িপ্রতি কমিশন, আর প্রত্যেক মালিকের মাসিক হিসাব।')),
                $feature('document-text', $raw('All bills in one click', 'এক চাপে সব বিল'), $raw('Rent, electricity by sub-meter, gas, water and service charge. Old dues come forward by themselves.', 'ভাড়া, সাব-মিটারের বিদ্যুৎ, গ্যাস, পানি ও সার্ভিস চার্জ। আগের বকেয়া নিজে থেকেই যোগ হয়।')),
                $feature('chat-bubble-left-right', $raw('Receipt to the tenant at once', 'ভাড়াটিয়া সাথে সাথে রিসিপ্ট পান'), $raw('On WhatsApp or SMS, with a private page where the tenant sees bills, receipts and dues without an account.', 'WhatsApp বা SMS-এ। ভাড়াটিয়া অ্যাকাউন্ট ছাড়াই নিজের পাতায় বিল, রিসিপ্ট ও বকেয়া দেখেন।')),
                $feature('signal-slash', $raw('Works on a weak network', 'নেট দুর্বল হলেও চলে'), $raw('The caretaker takes rent and meter readings without a connection. They go by themselves when it returns.', 'কেয়ারটেকার নেট ছাড়াই ভাড়া ও মিটার রিডিং নিতে পারেন। নেট ফিরলে নিজে থেকেই চলে যায়।')),
                $feature('home-modern', $raw('Homes, shops, mess and hostel', 'বাসা, দোকান, মেস ও হোস্টেল'), $raw('Flats, seats, shops, offices, garages and daily rent, with agreements and notices in Bangla.', 'ফ্ল্যাট, সিট, দোকান, অফিস, গ্যারেজ ও দৈনিক ভাড়া। সাথে বাংলা চুক্তিপত্র ও নোটিশ।')),
            ]),
            'faqs' => $json([
                $faq($raw('Does the rent go through GeckoX?', 'ভাড়ার টাকা কি GeckoX-এর কাছে যায়?'), $raw('No. Rent goes straight to your own cash, bank or bKash. GeckoX only keeps the account of it.', 'না। ভাড়া সরাসরি আপনার নিজের ক্যাশ, ব্যাংক বা বিকাশে যায়। GeckoX শুধু হিসাব রাখে।')),
                $faq($raw('Does my caretaker need an account?', 'কেয়ারটেকারের কি অ্যাকাউন্ট লাগবে?'), $raw('No. You send a link on WhatsApp, and the caretaker sets a 6-digit PIN. Profit and bank balance are never shown to a caretaker.', 'না। আপনি WhatsApp-এ একটি লিংক পাঠাবেন, কেয়ারটেকার ৬ সংখ্যার PIN দিয়ে ঢুকবেন। লাভ বা ব্যাংকের হিসাব কেয়ারটেকার দেখতে পান না।')),
                $faq($raw('Can I bring my old khata?', 'পুরোনো খাতার হিসাব আনা যাবে?'), $raw('Yes. Fill in the Excel template with units, tenants, deposits and old dues. Mistakes are shown by row before anything is saved.', 'যাবে। Excel ছকে ইউনিট, ভাড়াটিয়া, জামানত ও পুরোনো বকেয়া লিখে দিন। সেভ হওয়ার আগেই কোন সারিতে কী ভুল তা দেখায়।')),
                $faq($raw('Is the tax file legal advice?', 'ট্যাক্স ফাইল কি আইনি পরামর্শ?'), $raw('No. It helps with information and sums. Show it to your tax lawyer before you file a return.', 'না। এটি তথ্য ও হিসাবে সহায়তা, আইনি বা কর পরামর্শ নয়। রিটার্ন দেওয়ার আগে আপনার কর আইনজীবীকে দেখিয়ে নিন।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still read, print and download everything. Only new work stops until you renew.', 'আগের সব হিসাব দেখা, প্রিন্ট ও ডাউনলোড করা যাবে। শুধু নতুন কাজ বন্ধ থাকবে, নবায়ন করলে আবার চালু হবে।')),
            ]),
            'landing' => $json([
                ['type' => 'rent_sample', 'data' => []],
                ['type' => 'product_features', 'data' => ['heading' => $raw('From the first of the month to the tax file', 'মাসের প্রথম দিন থেকে ট্যাক্স ফাইল পর্যন্ত')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('House rent and landlord software for Bangladesh', 'বাড়ি ভাড়ার হিসাব ও বাড়িওয়ালার সফটওয়্যার'), 'description' => $raw(
                'Rent bills, money receipts, caretaker cash handover, sub-meter bills, dues and a tax file for landlords in Bangladesh. In Bangla, on the phone.',
                'ভাড়ার বিল, মানি রিসিপ্ট, কেয়ারটেকারের ক্যাশ, সাব-মিটার বিল, বকেয়া ও ট্যাক্স ফাইল। বাংলায়, মোবাইলেই।',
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
            if (preg_match('/^geckox-landlord-rent-manager(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $always = [
            $line(true, 'Bills, receipts, dues, deposits and agreements', 'বিল, রিসিপ্ট, বকেয়া, জামানত ও চুক্তিপত্র'), $line(true, 'Caretaker cash handover, works offline', 'কেয়ারটেকারের ক্যাশ হ্যান্ডওভার, নেট ছাড়াও চলে'),
            $line(true, 'WhatsApp and SMS from your own phone', 'নিজের ফোন থেকে WhatsApp ও SMS'), $line(true, 'Rule guard for Dhaka North', 'ঢাকা উত্তরের নিয়ম গার্ড'),
        ];
        $extras = fn (bool $pro, bool $business) => [
            $line($pro, 'Tax file with bank proof', 'ব্যাংক প্রমাণসহ ট্যাক্স ফাইল'), $line($pro, 'Co-owners and building fund', 'শরিক মালিক ও বিল্ডিং ফান্ড'),
            $line($pro, 'Your own logo, no GeckoX mark', 'নিজের লোগো, GeckoX-এর নাম থাকে না'), $line($business, 'Many owners, commission and statements', 'অনেক মালিক, কমিশন ও মাসিক হিসাব'),
        ];
        $tiers = [
            'starter' => [$raw('Starter', 'হোম'), $raw('For your own house', 'নিজের বাড়ির জন্য'), [299, 1599, 2990], [
                $line(true, 'Up to 10 units, 1 caretaker', '১০টি পর্যন্ত ইউনিট, ১ জন কেয়ারটেকার'), $line(true, '1 GB for papers and photos', 'কাগজ ও ছবির জন্য ১ GB'), ...$always, ...$extras(false, false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For bigger houses and markets', 'বড় বাড়ি ও মার্কেটের জন্য'), [699, 3799, 6990], [
                $line(true, 'Up to 30 units, 5 caretakers or managers', '৩০টি পর্যন্ত ইউনিট, ৫ জন কেয়ারটেকার বা ম্যানেজার'), $line(true, '150 messages a month through GeckoX, 5 GB', 'মাসে ১৫০টি মেসেজ GeckoX থেকে, ৫ GB'), ...$always, ...$extras(true, false)]],
            'business' => [$raw('Business', 'সার্ভিস ব্যবসা'), $raw('For those who run buildings for others', 'অন্যের বাড়ি যারা চালান'), [1999, 10999, 19990], [
                $line(true, 'Up to 100 units, 20 caretakers or managers', '১০০টি পর্যন্ত ইউনিট, ২০ জন কেয়ারটেকার বা ম্যানেজার'), $line(true, '600 messages a month through GeckoX, 20 GB', 'মাসে ৬০০টি মেসেজ GeckoX থেকে, ২০ GB'), ...$always, ...$extras(true, true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false,
            'features' => $json([$line(true, 'Everything in Pro for 14 days', '১৪ দিন Pro-র সব সুবিধা'), $line(true, 'Up to 30 units', '৩০টি পর্যন্ত ইউনিট'), ...$always, ...$extras(true, false)]), 'sort' => $sort++,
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
