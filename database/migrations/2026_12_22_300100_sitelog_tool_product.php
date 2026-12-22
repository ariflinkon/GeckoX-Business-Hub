<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Site Log in the Tools menu: product page /construction-daily-log, three packages for 1, 6 and 12 months and a 7-day
 * free trial of Pro. Prices and texts are starting values, edited in Admin → Catalog → Products. The product is made hidden;
 * switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-sitelog';

    private const SLUG = 'construction-daily-log';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'GeckoX Site Log';

    public function up(): void
    {
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'tools')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('GeckoX Site Log', 'জেকোএক্স সাইট লগ')),
            'tagline' => $json($raw(
                'Speak for a few minutes, add photos, check the draft, and send a branded daily site report as a PDF.',
                'ভয়েস নোট ও ছবি থেকে সাইট রিপোর্ট PDF। কয়েক মিনিট বলুন, ছবি দিন, খসড়া দেখে ঠিক করুন, পাঠিয়ে দিন।',
            )),
            'features' => $json([
                $feature('microphone', $raw('Speak in Bangla or English', 'বাংলা বা ইংরেজিতে বলুন'), $raw('Say what was done, who worked and what arrived. On a noisy site, type a short note instead.', 'কী কাজ হলো, কতজন ছিল, কী মাল এলো, মুখে বলুন। শব্দ বেশি থাকলে ছোট করে লিখে দিন।')),
                $feature('camera', $raw('Photos with captions', 'ছবি, সাথে ক্যাপশন'), $raw('Take several photos at once. Each gets a draft caption in Bangla and English, which you can change.', 'একসাথে কয়েকটি ছবি তুলুন। প্রতিটির খসড়া ক্যাপশন বাংলা ও ইংরেজিতে আসে, আপনি বদলাতে পারেন।')),
                $feature('clipboard-document-check', $raw('You check before it goes', 'পাঠানোর আগে আপনিই দেখেন'), $raw('Every figure shows the voice note or photo it came from. What was not said is marked as not mentioned, never guessed.', 'প্রতিটি সংখ্যা কোন ভয়েস বা ছবি থেকে এসেছে দেখা যায়। যা বলা হয়নি তা "উল্লেখ নেই" লেখা থাকে, অনুমান করা হয় না।')),
                $feature('document-text', $raw('PDF in your company\'s name', 'আপনার কোম্পানির নামে PDF'), $raw('Your logo, signatures and seal, in Bangla or English, with a code that shows whether the report is genuine.', 'আপনার লোগো, স্বাক্ষর ও সিলসহ, বাংলা বা ইংরেজিতে। রিপোর্ট আসল কি না তা QR কোড স্ক্যান করে দেখা যায়।')),
                $feature('share', $raw('Send it on WhatsApp', 'WhatsApp-এ পাঠান'), $raw('A short summary and a link in one tap. The client can open it without an account and confirm receipt.', 'এক চাপে সংক্ষিপ্ত বার্তা ও লিংক। ক্লায়েন্ট অ্যাকাউন্ট ছাড়াই খুলে প্রাপ্তি স্বীকার করতে পারেন।')),
                $feature('chart-bar', $raw('Weekly and monthly summary', 'সাপ্তাহিক ও মাসিক সারাংশ'), $raw('Approved logs add up to manpower, lost days and a materials ledger for each project.', 'অনুমোদিত লগ থেকে প্রতিটি প্রজেক্টের জনবল, বন্ধ দিন ও মালামালের হিসাব নিজে থেকেই তৈরি হয়।')),
            ]),
            'faqs' => $json([
                $faq($raw('Does it work with a weak connection?', 'নেট দুর্বল হলে চলবে?'), $raw('Yes. The voice note and photos are kept on your phone first and sent when the connection returns. Making the draft and the PDF needs a connection.', 'চলবে। ভয়েস ও ছবি আগে আপনার ফোনেই জমা থাকে, নেট ফিরলে পাঠানো হয়। খসড়া ও PDF তৈরি করতে নেট লাগে।')),
                $faq($raw('Will the AI write something I did not say?', 'আমি যা বলিনি, AI কি তা লিখে দেবে?'), $raw('It is told to leave out what it did not hear, and to mark what is unclear. It can still make mistakes, so a person must check and approve before the report is final.', 'যা শোনেনি তা বাদ দেয়, আর অস্পষ্ট হলে চিহ্ন দিয়ে রাখে। তবু ভুল হতে পারে। তাই একজন মানুষ দেখে অনুমোদন না করলে রিপোর্ট চূড়ান্ত হয় না।')),
                $faq($raw('Who hears my voice notes?', 'আমার ভয়েস কে শোনে?'), $raw('Your own team. The notes and photos are processed by an AI provider to make the draft. Our staff cannot open them unless you allow it for a limited time.', 'শুধু আপনার দল। খসড়া বানাতে ভয়েস ও ছবি একটি AI সেবাদাতার কাছে প্রক্রিয়া হয়। আপনি সীমিত সময়ের জন্য অনুমতি না দিলে আমাদের কর্মীরা তা খুলতে পারেন না।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still read, download and export everything. Only new work stops until you renew.', 'আগের সব লগ ও রিপোর্ট দেখা, ডাউনলোড ও এক্সপোর্ট করা যাবে। শুধু নতুন কাজ বন্ধ থাকবে, নবায়ন করলে আবার চালু হবে।')),
                $faq($raw('What if I use up my AI logs?', 'মাসের AI লগ শেষ হয়ে গেলে?'), $raw('You can go on writing logs by hand and making PDFs without a limit. AI logs start again on the 1st of the month.', 'হাতে লিখে লগ ও PDF বানানো চলতেই থাকবে। AI লগ আবার শুরু হয় মাসের ১ তারিখে।')),
            ]),
            'landing' => $json([
                ['type' => 'sitelog_sample', 'data' => []],
                ['type' => 'product_features', 'data' => ['heading' => $raw('From the site to the client, the same evening', 'সাইট থেকে ক্লায়েন্ট, একই সন্ধ্যায়')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Construction daily site report from voice and photos', 'ভয়েস ও ছবি থেকে দৈনিক সাইট রিপোর্ট'), 'description' => $raw(
                'Make a daily construction site report in Bangla or English from voice notes and photos. Company-branded PDF, WhatsApp summary, materials ledger and monthly summary.',
                'ভয়েস নোট ও ছবি থেকে বাংলা বা ইংরেজিতে দৈনিক সাইট রিপোর্ট। কোম্পানির নামে PDF, WhatsApp সারাংশ, মালামালের হিসাব ও মাসিক রিপোর্ট।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 510, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^geckox-site-log(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $always = [$line(true, 'Unlimited hand-written logs and PDFs', 'হাতে লেখা লগ ও PDF যত খুশি'), $line(true, 'Bangla and English reports, WhatsApp summary', 'বাংলা ও ইংরেজি রিপোর্ট, WhatsApp সারাংশ')];
        $extras = fn (bool $on) => [
            $line($on, 'Weekly and monthly summary PDF', 'সাপ্তাহিক ও মাসিক সারাংশ PDF'), $line($on, 'No GeckoX mark on reports', 'রিপোর্টে GeckoX-এর নাম থাকে না'),
        ];
        $tiers = [
            'starter' => [$raw('Starter', 'স্টার্টার'), $raw('For one site', 'একটি সাইটের জন্য'), [499, 2690, 4790], [
                $line(true, '1 active project, 2 users', '১টি চলমান প্রজেক্ট, ২ জন ব্যবহারকারী'), $line(true, '30 AI logs and 90 voice minutes a month', 'মাসে ৩০টি AI লগ ও ৯০ মিনিট ভয়েস'),
                $line(true, '10 photos per log, 2 GB', 'প্রতি লগে ১০টি ছবি, ২ GB'), ...$always, ...$extras(false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For a contractor with several sites', 'কয়েকটি সাইট চালান এমন ঠিকাদারের জন্য'), [1299, 7010, 12470], [
                $line(true, '5 active projects, 8 users', '৫টি চলমান প্রজেক্ট, ৮ জন ব্যবহারকারী'), $line(true, '150 AI logs and 450 voice minutes a month', 'মাসে ১৫০টি AI লগ ও ৪৫০ মিনিট ভয়েস'),
                $line(true, '20 photos per log, 10 GB', 'প্রতি লগে ২০টি ছবি, ১০ GB'), ...$always, ...$extras(true)]],
            'business' => [$raw('Business', 'বিজনেস'), $raw('For a bigger team', 'বড় দলের জন্য'), [2499, 13490, 23990], [
                $line(true, '20 active projects, 25 users', '২০টি চলমান প্রজেক্ট, ২৫ জন ব্যবহারকারী'), $line(true, '500 AI logs and 1,500 voice minutes a month', 'মাসে ৫০০টি AI লগ ও ১,৫০০ মিনিট ভয়েস'),
                $line(true, '30 photos per log, 40 GB', 'প্রতি লগে ৩০টি ছবি, ৪০ GB'), ...$always, ...$extras(true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('7-day free trial', '৭ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Pro, with 15 AI logs and 45 voice minutes', 'Pro-র সুবিধা, ১৫টি AI লগ ও ৪৫ মিনিট ভয়েস')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'features' => $json([
                $line(true, 'Everything in Pro for 7 days', '৭ দিন Pro-র সব সুবিধা'), $line(true, '15 AI logs and 45 voice minutes', '১৫টি AI লগ ও ৪৫ মিনিট ভয়েস'), ...$always, ...$extras(true)]), 'sort' => $sort++,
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
