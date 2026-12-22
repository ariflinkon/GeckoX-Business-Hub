<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tender Match Engine, the first tool in the Tools menu: product page /tenders, three packages for 1, 6 and 12 months and a
 * 7-day free trial. Prices and texts are starting values, edited in Admin → Catalog → Products. Nothing is overwritten
 * when a product with this license code or address already exists.
 */
return new class extends Migration
{
    private const CODE = 'geckox-tender';

    public function up(): void
    {
        if (DB::table('products')->where('license_product_code', self::CODE)->orWhere('slug', 'tenders')->exists()) {
            return;
        }
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');

        $product = DB::table('products')->insertGetId([
            'division' => 'technology', 'type' => 'saas', 'slug' => 'tenders',
            'product_category_id' => DB::table('product_categories')->where('slug', 'tools')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Tender Match Engine', 'টেন্ডার ম্যাচ ইঞ্জিন')),
            'tagline' => $json($raw(
                'Find the government tenders that fit your company, see what falls short, and never miss a closing date.',
                'আপনার কোম্পানির সাথে মেলে এমন সরকারি টেন্ডার খুঁজুন, কোথায় ঘাটতি দেখুন, আর শেষ তারিখ মিস করবেন না।',
            )),
            'features' => $json([
                $feature('funnel', $raw('Tenders that fit you', 'আপনার কাজের টেন্ডার'), $raw('Give your work type, district and company name. The list is then sorted by how well each tender fits.', 'কাজের ধরন, জেলা আর কোম্পানির নাম দিন। এরপর কোন টেন্ডার আপনার সাথে কতটা মেলে সেই ক্রমে তালিকা আসে।')),
                $feature('scale', $raw('Requirements next to your figures', 'শর্তের পাশে আপনার অঙ্ক'), $raw('Turnover, experience and liquid assets asked in the notice are shown beside what your company has, with the shortfall in taka.', 'নোটিশে চাওয়া টার্নওভার, অভিজ্ঞতা ও তরল সম্পদ আপনার কোম্পানির অঙ্কের পাশে দেখায়, কত টাকা কম তাও।')),
                $feature('clipboard-document-check', $raw('Document checklist', 'কাগজের চেকলিস্ট'), $raw('A checklist and the submission steps for every tender, in plain Bangla.', 'প্রতিটি টেন্ডারের জন্য কাগজের তালিকা আর জমা দেওয়ার ধাপ, সহজ বাংলায়।')),
                $feature('bell-alert', $raw('Closing date reminders', 'শেষ তারিখের রিমাইন্ডার'), $raw('Reminders 3 days and 1 day before a saved tender closes, and its dates in your own calendar.', 'সেভ করা টেন্ডারের শেষ তারিখের ৩ দিন ও ১ দিন আগে মনে করিয়ে দেয়। তারিখ আপনার ক্যালেন্ডারেও যায়।')),
                $feature('document-magnifying-glass', $raw('Read the tender document', 'টেন্ডার ডকুমেন্ট বিশ্লেষণ'), $raw('Open the PDF in your browser and confirm the requirements found in it. The file itself is not uploaded.', 'PDF আপনার ব্রাউজারেই খোলে, পাওয়া শর্তগুলো আপনি নিশ্চিত করেন। ফাইলটা আমাদের সার্ভারে যায় না।')),
                $feature('user-group', $raw('Work as a team', 'দল নিয়ে কাজ'), $raw('Give tasks, keep notes and follow each tender from decision to result.', 'কাজ ভাগ করে দিন, নোট রাখুন, সিদ্ধান্ত থেকে ফলাফল পর্যন্ত প্রতিটি টেন্ডার এক জায়গায়।')),
            ]),
            'faqs' => $json([
                $faq($raw('Where does the tender data come from?', 'টেন্ডারের তথ্য কোথা থেকে আসে?'), $raw('From the public pages of the government e-GP portal. Always check the official notice before you submit; every tender links to it.', 'সরকারি e-GP পোর্টালের পাবলিক পাতা থেকে। জমা দেওয়ার আগে সবসময় মূল নোটিশ মিলিয়ে নিন, প্রতিটি টেন্ডারে তার লিংক থাকে।')),
                $faq($raw('Is it a guarantee that I qualify?', 'টুল যোগ্য বললেই কি আমি যোগ্য?'), $raw('No. It helps you decide. The procuring entity alone decides who qualifies.', 'না। এটি সিদ্ধান্ত নিতে সাহায্য করে। চূড়ান্ত যোগ্যতা নির্ধারণ করে শুধু ক্রয়কারী প্রতিষ্ঠান।')),
                $faq($raw('Do you need my e-GP password?', 'আমার e-GP পাসওয়ার্ড লাগবে?'), $raw('Never. Do not give it to anyone, including us. You submit your tender yourself on the e-GP portal.', 'কখনোই না। আমাদেরসহ কাউকেই দেবেন না। টেন্ডার জমা দেবেন আপনি নিজে, e-GP পোর্টালে।')),
                $faq($raw('What happens after the 7 days?', '৭ দিন পর কী হবে?'), $raw('Nothing is charged. Your saved work stays, and full details open again when you buy a package.', 'কোনো টাকা কাটে না। আপনার সেভ করা কাজ থেকে যায়, প্যাকেজ কিনলে পুরো বিবরণ আবার খোলে।')),
                $faq($raw('Which tenders does it match?', 'কোন ধরনের টেন্ডার মেলায়?'), $raw('The list covers works, goods and services. Matching with your company is for works tenders for now.', 'তালিকায় পূর্ত কাজ, পণ্য ও সেবা সব আছে। কোম্পানির সাথে মেলানো আপাতত পূর্ত কাজের টেন্ডারের জন্য।')),
            ]),
            'landing' => $json([
                ['type' => 'tender_list', 'data' => []],
                ['type' => 'tender_sample', 'data' => []],
                ['type' => 'product_features', 'data' => ['heading' => $raw('From finding a tender to submitting it', 'টেন্ডার খোঁজা থেকে জমা পর্যন্ত')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Government tenders matched to your company', 'সরকারি টেন্ডার, আপনার কোম্পানির সাথে মিলিয়ে'), 'description' => $raw(
                'Open government tenders in Bangladesh by category and district, with eligibility checks, a document checklist and closing date reminders.',
                'বাংলাদেশের চলমান সরকারি টেন্ডার ধরন ও জেলা অনুযায়ী, সাথে যোগ্যতার শর্ত মেলানো, কাগজের চেকলিস্ট ও শেষ তারিখের রিমাইন্ডার।',
            )]),
            'is_featured' => false, 'is_active' => true, 'sort' => 500, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $line = fn (bool $included, string $en, string $bn) => ['text' => $raw($en, $bn), 'included' => $included];
        $common = [$line(true, 'All tenders, matching and alerts', 'সব টেন্ডার, মিল ও অ্যালার্ট'), $line(true, 'Checklist, steps and calendar', 'চেকলিস্ট, ধাপ ও ক্যালেন্ডার')];
        $extras = fn (bool $on) => [
            $line($on, 'Telegram alerts', 'Telegram অ্যালার্ট'), $line($on, 'Joint venture calculator', 'জয়েন্ট ভেঞ্চার হিসাব'),
            $line($on, 'Team tasks', 'দলের কাজ ভাগ'), $line($on, 'Export to Excel', 'Excel-এ ডাউনলোড'),
        ];
        $tiers = [
            'starter' => [$raw('Starter', 'স্টার্টার'), $raw('For one person', 'একজনের জন্য'), [499, 2690, 4790], [
                ...$common, $line(true, '1 user', '১ জন ব্যবহারকারী'), $line(true, '5 document analyses a month', 'মাসে ৫টি ডকুমেন্ট বিশ্লেষণ'), ...$extras(false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For a company that bids regularly', 'যে কোম্পানি নিয়মিত টেন্ডার করে'), [1299, 7010, 12470], [
                ...$common, $line(true, '3 users', '৩ জন ব্যবহারকারী'), $line(true, '30 document analyses a month', 'মাসে ৩০টি ডকুমেন্ট বিশ্লেষণ'), ...$extras(true)]],
            'business' => [$raw('Business', 'বিজনেস'), $raw('For several companies or a bigger team', 'একাধিক কোম্পানি বা বড় দলের জন্য'), [2499, 13490, 23990], [
                ...$common, $line(true, '3 companies, 10 users', '৩টি কোম্পানি, ১০ জন ব্যবহারকারী'), $line(true, '100 document analyses a month', 'মাসে ১০০টি ডকুমেন্ট বিশ্লেষণ'), ...$extras(true)]],
        ];
        $plan = fn (array $row) => DB::table('plans')->insert($row + [
            'product_id' => $product, 'requires_license' => true, 'license_hosting' => 'cloud', 'is_active' => true, 'is_popular' => false, 'is_trial' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $sort = 1;
        $plan([
            'name' => $json($raw('7-day free trial', '৭ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'is_trial' => true, 'features' => $json($tiers['pro'][3]), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($tiers as $code => [$name, $summary, $prices, $features]) {
                $plan([
                    'name' => $json($name), 'summary' => $json($summary), 'price_bdt' => $prices[array_search($months, [1, 6, 12], true)], 'billing_period' => $period,
                    'license_plan' => $code, 'license_months' => $months, 'is_popular' => $code === 'pro', 'features' => $json($features), 'sort' => $sort++,
                ]);
            }
        }
        Menu::flush();
    }

    public function down(): void
    {
        // Orders and licenses may point at this product, so it is only hidden.
        DB::table('products')->where('license_product_code', self::CODE)->update(['is_active' => false]);
        Menu::flush();
    }
};
