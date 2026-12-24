<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Factory production and wages under Products, Cloud software: product page /factory-production-wages and a free trial. It is
 * made hidden; switching it on is the go-live step. The paid packages have no price here: geckox:tool-prices brings them from
 * the tool's own price table, and that first copy also opens the free trial: until then the page only takes enquiries. What the hourly catalogue sync or an administrator made is left as it is.
 */
return new class extends Migration
{
    private const CODE = 'geckox-karkhana';

    private const SLUG = 'factory-production-wages';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $step = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $picture = fn (string $name) => '/images/tools/'.self::CODE."/$name.jpg";
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'garments')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Production & Wages', 'উৎপাদন ও মজুরি')),
            'tagline' => $json($raw('Attendance, piece work, advances and wages of a small factory in one place.', 'ছোট কারখানার হাজিরা, পিসের কাজ, অগ্রিম ও মজুরি এক জায়গায়।')),
            'features' => $json([
                $feature('banknotes', $raw('Wages without arguments', 'ঝামেলা ছাড়া মজুরি'), $raw('Piece, daily, hourly or monthly. Every slip shows which work gave which amount.', 'পিস, দৈনিক, ঘণ্টা বা মাসিক, সব নিয়মে। প্রতিটি স্লিপে লেখা থাকে কোন কাজে কত টাকা।')),
                $feature('device-phone-mobile', $raw('Phone app, also without internet', 'নেট ছাড়াও ফোনের অ্যাপ'), $raw('The supervisor scans a QR and enters the count. It is sent when the internet is back.', 'সুপারভাইজার QR স্ক্যান করে সংখ্যা লেখেন। নেট এলে নিজে থেকেই যায়।')),
                $feature('calendar-days', $raw('Attendance and leave', 'হাজিরা ও ছুটি'), $raw('Everyone present with one tap, then change only who was late or away. Files of attendance machines can be read too.', 'এক চাপে সবাই উপস্থিত, তারপর যিনি আসেননি শুধু তাঁরটা বদলান। হাজিরা মেশিনের ফাইলও তোলা যায়।')),
                $feature('currency-bangladeshi', $raw('Advances and instalments', 'অগ্রিম ও কিস্তি'), $raw('An advance is taken back from the wages in instalments, within the limit you set.', 'অগ্রিমের টাকা কিস্তিতে মজুরি থেকে কাটে, আপনার ঠিক করা সীমার মধ্যে।')),
                $feature('table-cells', $raw('Orders and production board', 'অর্ডার ও উৎপাদন বোর্ড'), $raw('See which lot is at which step, what is stuck and which delivery is at risk.', 'কোন লট কোন ধাপে, কোথায় আটকে আছে আর কোন ডেলিভারি দেরি হতে পারে, এক নজরে।')),
                $feature('cube', $raw('Materials and wastage', 'কাঁচামাল ও অপচয়'), $raw('What was given to a lot, what came back and what was used above the recipe.', 'লটে কত মাল গেল, কত ফেরত এল, আর হিসাবের চেয়ে কত বেশি লাগল।')),
                $feature('calculator', $raw('Cost and profit of each lot', 'প্রতি লটের খরচ ও লাভ'), $raw('Material, wages and overheads come together by themselves.', 'মাল, মজুরি ও অন্য খরচ নিজে থেকেই একসাথে হয়।')),
                $feature('document-text', $raw('Slips on paper and WhatsApp', 'কাগজে ও WhatsApp-এ স্লিপ'), $raw('A4, A5 and small receipt paper, or a link the worker opens on a phone.', 'A4, A5 বা ছোট রসিদের কাগজে ছাপান, অথবা শ্রমিককে লিংক পাঠান।')),
                $feature('users', $raw('Each person sees only their part', 'যার যতটুকু, সে ততটুকু দেখে'), $raw('A supervisor never sees salaries or profit.', 'সুপারভাইজার কখনো বেতন বা লাভ দেখে না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Which factories is it for?', 'কোন কারখানার জন্য?'), $raw('Small factories that make things step by step: sewing and subcontract, shoes and bags, and others. You choose your kind at the start and change the steps as you like.', 'ধাপে ধাপে কাজ হয় এমন ছোট কারখানা: সেলাই ও সাব-কন্ট্রাক্ট, জুতা ও ব্যাগ এবং অন্যান্য। শুরুতে ধরন বাছবেন, ধাপগুলো নিজের মতো বদলানো যায়।')),
                $faq($raw('Mobile or cloud: which one do I need?', 'মোবাইল না ক্লাউড, কোনটি নেব?'), $raw('Both hold the same records. Mobile is for the Android app, cloud is for the browser of a computer or any phone. You can add the other one later.', 'দুটোতে একই হিসাব। মোবাইল মানে Android ফোনের অ্যাপ, ক্লাউড মানে কম্পিউটার বা যেকোনো ফোনের ব্রাউজার। পরে অন্যটিও যোগ করা যায়।')),
                $faq($raw('Do my workers need a phone?', 'শ্রমিকদের কি ফোন লাগবে?'), $raw('No. The owner or supervisor writes the work. A worker can get the slip on paper.', 'না। কাজ লেখেন মালিক বা সুপারভাইজার। শ্রমিক কাগজে স্লিপ পেতে পারেন।')),
                $faq($raw('I keep my records in Excel. Can I bring them?', 'আমার হিসাব Excel-এ। আনা যাবে?'), $raw('Yes. The list of workers can be brought from Excel, also when it was written in Bijoy.', 'হ্যাঁ। শ্রমিকের তালিকা Excel থেকে তোলা যায়, বিজয়ে লেখা হলেও।')),
                $faq($raw('What happens when the package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still see and export everything. New entries start again when you renew.', 'আগের সব হিসাব দেখা ও নামানো যাবে। নবায়ন করলে নতুন এন্ট্রি আবার চালু হবে।')),
            ]),
            'landing' => $json([
                ['type' => 'media_text', 'data' => [
                    'heading' => $raw('The count goes in where the work is done', 'কাজ যেখানে, হিসাবও সেখানেই'),
                    'body' => $raw('<p>Choose the worker, write the pieces, done. The rate, the wage and the lot are worked out from that one entry.</p>', '<p>শ্রমিক বাছুন, কত পিস লিখুন, শেষ। রেট, মজুরি ও লটের হিসাব ওই একটি এন্ট্রি থেকেই হয়ে যায়।</p>'),
                    'image' => $picture('phones'), 'image_side' => 'right',
                ]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $raw('Real screens, with an invented factory', 'আসল স্ক্রিন, বানানো কারখানা'), 'images' => [
                    ['image' => $picture('wages'), 'caption' => $raw('Wages of the week: big changes from last time are marked', 'সপ্তাহের মজুরি: গতবারের চেয়ে অনেক আলাদা হলে চিহ্ন থাকে')],
                    ['image' => $picture('attendance'), 'caption' => $raw('The attendance book of the month', 'মাসের হাজিরা খাতা')],
                    ['image' => $picture('orders'), 'caption' => $raw('Orders: how much is done and what may be late', 'অর্ডার: কত হয়েছে আর কোনটি দেরি হতে পারে')],
                    ['image' => $picture('cost'), 'caption' => $raw('What one piece really cost, lot by lot', 'লট ধরে প্রতি পিসের আসল খরচ')],
                ]]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'steps', 'data' => ['background' => 'surface', 'heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    $step('building-storefront', $raw('Choose your kind of factory', 'কারখানার ধরন বাছুন'), $raw('The usual steps of the work are ready.', 'কাজের সাধারণ ধাপগুলো তৈরি থাকে।')),
                    $step('users', $raw('Add workers and rates', 'শ্রমিক ও রেট দিন'), $raw('Write the names, or bring them from Excel.', 'নাম লিখুন, অথবা Excel থেকে তুলুন।')),
                    $step('banknotes', $raw('Enter work, see the slip', 'কাজ লিখুন, স্লিপ দেখুন'), $raw('The first slip is ready on the same day.', 'প্রথম স্লিপ সেদিনই দেখা যায়।')),
                ]]],
                ['type' => 'product_pricing', 'data' => ['heading' => $raw('Packages', 'প্যাকেজ'), 'text' => $raw('Mobile, Cloud or both, by the number of workers. Every package has all features.', 'মোবাইল, ক্লাউড বা দুটোই, শ্রমিকের সংখ্যা অনুযায়ী। সব প্যাকেজেই সব ফিচার।')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Factory production and wage software for Bangladesh', 'কারখানার উৎপাদন ও মজুরির সফটওয়্যার'), 'description' => $raw(
                'Attendance, piece work, advances, wage slips, orders, materials and the cost of each lot for small factories in Bangladesh. In Bangla, on phone and computer.',
                'বাংলাদেশের ছোট কারখানার হাজিরা, পিসের কাজ, অগ্রিম, মজুরির স্লিপ, অর্ডার, কাঁচামাল ও প্রতি লটের খরচ। বাংলায়, ফোনে ও কম্পিউটারে।',
            )]),
        ];
        $now = now();
        $old = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($old === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $id = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 540, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $id = $old->id;
            $empty = array_filter($content, fn (string $column) => in_array($old->$column ?? null, [null, '', '[]', '{}', 'null'], true), ARRAY_FILTER_USE_KEY);
            $empty === [] || DB::table('products')->where('id', $id)->update($empty + ['updated_at' => $now]);
        }
        if (! DB::table('plans')->where(['product_id' => $id, 'is_trial' => true])->exists()) {
            DB::table('plans')->insert([
                'product_id' => $id, 'name' => $json($raw('Free trial', 'ফ্রি ট্রায়াল')), 'summary' => $json($raw('App and browser, everything included', 'অ্যাপ ও ব্রাউজার, সব সুবিধাসহ')), 'price_bdt' => 0,
                'billing_period' => 'one_time', 'license_plan' => 'both-25', 'license_months' => null, 'license_hosting' => 'cloud', 'requires_license' => true, 'is_trial' => true, 'is_active' => false,
                'features' => $json([['text' => $raw('All features on phone and computer', 'ফোন ও কম্পিউটারে সব ফিচার'), 'included' => true]]), 'sort' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        Menu::flush();
    }

    public function down(): void
    {
        // Orders and licences may point at this product, so it is only hidden.
        DB::table('products')->where('license_product_code', self::CODE)->update(['is_active' => false]);
        Menu::flush();
    }
};
