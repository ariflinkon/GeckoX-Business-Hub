<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    protected function t(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    protected function lines(array $pairs, string $key = 'text'): array
    {
        return array_map(fn ($p) => [$key => $this->t($p[0], $p[1])], $pairs);
    }

    public function run(): void
    {
        $studio = [
            ['meta-ads', 'megaphone', 'Meta Ads (Facebook & Instagram)', 'মেটা অ্যাডস (ফেসবুক ও ইনস্টাগ্রাম)',
                'Campaigns built around sales and leads, not likes. Pixel, Conversions API and catalogue set up properly from day one.',
                'লাইক নয়, বিক্রি আর লিডকে লক্ষ্য করে ক্যাম্পেইন। প্রথম দিন থেকেই পিক্সেল, কনভার্সন API আর ক্যাটালগ ঠিকঠাক সেটআপ।', 15000, true],
            ['google-ads', 'magnifying-glass', 'Google Ads', 'গুগল অ্যাডস',
                'Search, Performance Max and YouTube campaigns for people already looking for what you sell.',
                'যারা আগে থেকেই আপনার পণ্য বা সার্ভিস খুঁজছে, তাদের জন্য সার্চ, পারফরম্যান্স ম্যাক্স আর ইউটিউব ক্যাম্পেইন।', 15000, true],
            ['tiktok-ads', 'video-camera', 'TikTok Ads', 'টিকটক অ্যাডস',
                'Short-form video ads and Spark Ads that reach younger buyers, with creative made for the feed.',
                'তরুণ ক্রেতাদের কাছে পৌঁছাতে শর্ট ভিডিও অ্যাড আর স্পার্ক অ্যাডস, ফিডের উপযোগী কনটেন্টসহ।', 12000, true],
            ['social-media-management', 'chat-bubble-left-right', 'Social Media Management', 'সোশ্যাল মিডিয়া ম্যানেজমেন্ট',
                'A monthly content calendar, designed posts and reels, and replies to comments and messages.',
                'মাসিক কনটেন্ট ক্যালেন্ডার, ডিজাইন করা পোস্ট ও রিলস, আর কমেন্ট-মেসেজের উত্তর।', 12000, false],
            ['content-creative', 'paint-brush', 'Content & Ad Creative', 'কনটেন্ট ও অ্যাড ক্রিয়েটিভ',
                'Product shoots, video ads, motion graphics and copy in Bangla and English that people stop scrolling for.',
                'প্রোডাক্ট শুট, ভিডিও অ্যাড, মোশন গ্রাফিক্স আর বাংলা-ইংরেজি কপি, যা দেখে মানুষ স্ক্রল থামায়।', null, false],
            ['marketing-strategy', 'light-bulb', 'Marketing Strategy & Audit', 'মার্কেটিং স্ট্র্যাটেজি ও অডিট',
                'We review your ad accounts, funnel and numbers, then hand you a written plan you can run with or without us.',
                'আপনার অ্যাড অ্যাকাউন্ট, ফানেল আর সংখ্যাগুলো যাচাই করে একটা লিখিত প্ল্যান দিই, যা আমাদের ছাড়াও চালাতে পারবেন।', 10000, false],
        ];
        $tech = [
            ['website-development', 'globe-alt', 'Website Development', 'ওয়েবসাইট ডেভেলপমেন্ট',
                'Fast company websites and landing pages you can edit yourself, built to rank and to convert ad traffic.',
                'দ্রুত লোড হওয়া কোম্পানি ওয়েবসাইট আর ল্যান্ডিং পেজ, যা নিজেই এডিট করতে পারবেন। সার্চে আসা আর অ্যাডের ভিজিটরকে ক্রেতা বানানোর জন্য তৈরি।', 25000, true],
            ['ecommerce', 'shopping-cart', 'E-commerce Development', 'ই-কমার্স ডেভেলপমেন্ট',
                'Online shops with bKash, Nagad and card payments, courier integration and order management.',
                'বিকাশ, নগদ ও কার্ড পেমেন্ট, কুরিয়ার ইন্টিগ্রেশন আর অর্ডার ম্যানেজমেন্টসহ অনলাইন শপ।', 45000, true],
            ['custom-software', 'cpu-chip', 'Custom Software', 'কাস্টম সফটওয়্যার',
                'ERP, inventory, accounting and workflow software shaped around how your business actually runs.',
                'আপনার ব্যবসা যেভাবে চলে, ঠিক সেভাবে বানানো ERP, ইনভেন্টরি, অ্যাকাউন্টিং আর ওয়ার্কফ্লো সফটওয়্যার।', null, true],
            ['mobile-apps', 'device-phone-mobile', 'Mobile App Development', 'মোবাইল অ্যাপ ডেভেলপমেন্ট',
                'Android and iOS apps from one codebase, published to the stores and connected to your back office.',
                'এক কোডবেস থেকে অ্যান্ড্রয়েড ও iOS অ্যাপ, স্টোরে পাবলিশ এবং আপনার ব্যাক অফিসের সাথে কানেক্টেড।', null, false],
            ['saas-development', 'cloud', 'SaaS & Product Development', 'SaaS ও প্রোডাক্ট ডেভেলপমেন্ট',
                'Subscription software with licensing, billing and customer portals, the same stack our own products run on.',
                'লাইসেন্সিং, বিলিং আর কাস্টমার পোর্টালসহ সাবস্ক্রিপশন সফটওয়্যার। আমাদের নিজেদের প্রোডাক্ট যে প্রযুক্তিতে চলে, সেই একই প্রযুক্তি।', null, false],
            ['ui-ux-design', 'swatch', 'UI/UX Design', 'UI/UX ডিজাইন',
                'Research, wireframes and clickable prototypes before a line of code is written.',
                'কোড লেখার আগেই রিসার্চ, ওয়্যারফ্রেম আর ক্লিকযোগ্য প্রোটোটাইপ।', null, false],
            ['maintenance-hosting', 'wrench-screwdriver', 'Maintenance & Hosting', 'মেইনটেন্যান্স ও হোস্টিং',
                'Updates, backups, uptime monitoring and small changes every month, so your site never goes stale.',
                'প্রতি মাসে আপডেট, ব্যাকআপ, আপটাইম মনিটরিং আর ছোটখাটো পরিবর্তন, যাতে আপনার সাইট কখনো পুরোনো না হয়।', 3000, false],
        ];

        $sort = 0;
        foreach (['studio' => $studio, 'technology' => $tech] as $division => $list) {
            foreach ($list as [$slug, $icon, $en, $bn, $exEn, $exBn, $price, $featured]) {
                Service::updateOrCreate(['slug' => $slug], [
                    'division' => $division, 'icon' => $icon, 'title' => $this->t($en, $bn), 'excerpt' => $this->t($exEn, $exBn),
                    'body' => $this->t('<p>'.$exEn.'</p><p>Every engagement starts with a short call to understand your goal, budget and timeline. You get a written plan and a fixed quote before any work begins, and one person on our team stays your point of contact throughout.</p>',
                        '<p>'.$exBn.'</p><p>প্রতিটি কাজ শুরু হয় একটা ছোট কল দিয়ে, যেখানে আপনার লক্ষ্য, বাজেট আর সময়সীমা বুঝে নিই। কাজ শুরুর আগেই লিখিত প্ল্যান আর নির্দিষ্ট কোটেশন পাবেন, আর পুরো সময় আমাদের টিমের একজন আপনার সাথে যোগাযোগ রাখবেন।</p>'),
                    'features' => $division === 'studio' ? [
                        ['title' => $this->t('Account & tracking audit', 'অ্যাকাউন্ট ও ট্র্যাকিং অডিট'), 'text' => $this->t('Pixel, events and attribution checked before we spend a taka.', 'এক টাকা খরচের আগেই পিক্সেল, ইভেন্ট আর অ্যাট্রিবিউশন যাচাই।')],
                        ['title' => $this->t('Audience & offer planning', 'অডিয়েন্স ও অফার প্ল্যানিং'), 'text' => $this->t('Who to reach, what to say, and what to sell first.', 'কাদের কাছে পৌঁছাব, কী বলব, আর আগে কী বিক্রি করব।')],
                        ['title' => $this->t('Creative testing', 'ক্রিয়েটিভ টেস্টিং'), 'text' => $this->t('Several angles tested every week; losers paused fast.', 'প্রতি সপ্তাহে কয়েকটা অ্যাঙ্গেল টেস্ট; যেগুলো কাজ করে না দ্রুত বন্ধ।')],
                        ['title' => $this->t('Weekly report in plain language', 'সহজ ভাষায় সাপ্তাহিক রিপোর্ট'), 'text' => $this->t('Spend, results and cost per result, with what we will change next.', 'খরচ, ফলাফল আর প্রতি ফলাফলের খরচ, সাথে পরের সপ্তাহে কী বদলাব।')],
                    ] : [
                        ['title' => $this->t('Discovery & scope', 'চাহিদা বোঝা ও স্কোপ'), 'text' => $this->t('A written scope with screens, features and a fixed price.', 'স্ক্রিন, ফিচার আর নির্দিষ্ট দামসহ লিখিত স্কোপ।')],
                        ['title' => $this->t('Design you approve first', 'আগে ডিজাইন অনুমোদন'), 'text' => $this->t('Clickable design before development starts.', 'ডেভেলপমেন্টের আগেই ক্লিকযোগ্য ডিজাইন।')],
                        ['title' => $this->t('Weekly demos', 'সাপ্তাহিক ডেমো'), 'text' => $this->t('See working software every week, not just at the end.', 'শুধু শেষে নয়, প্রতি সপ্তাহে চলমান সফটওয়্যার দেখুন।')],
                        ['title' => $this->t('Handover & support', 'হস্তান্তর ও সাপোর্ট'), 'text' => $this->t('Source code, admin training and 30 days of free fixes.', 'সোর্স কোড, অ্যাডমিন ট্রেনিং আর ৩০ দিনের ফ্রি ফিক্স।')],
                    ],
                    'deliverables' => $this->lines($division === 'studio'
                        ? [['Campaign plan', 'ক্যাম্পেইন প্ল্যান'], ['Ad account & pixel setup', 'অ্যাড অ্যাকাউন্ট ও পিক্সেল সেটআপ'], ['Ad copy & creative briefs', 'অ্যাড কপি ও ক্রিয়েটিভ ব্রিফ'], ['Weekly report', 'সাপ্তাহিক রিপোর্ট'], ['Monthly review call', 'মাসিক রিভিউ কল']]
                        : [['Scope & timeline', 'স্কোপ ও টাইমলাইন'], ['UI design', 'UI ডিজাইন'], ['Tested build', 'টেস্ট করা বিল্ড'], ['Source code & docs', 'সোর্স কোড ও ডকুমেন্টেশন'], ['30 days of free fixes', '৩০ দিনের ফ্রি ফিক্স']]),
                    'faqs' => $division === 'studio' ? [
                        ['question' => $this->t('Is ad spend included in your fee?', 'অ্যাডের খরচ কি আপনাদের ফি-র মধ্যে?'), 'answer' => $this->t('No. Ad spend goes straight from your card or ad account to the platform. Our fee is for planning, running and reporting.', 'না। অ্যাডের খরচ আপনার কার্ড বা অ্যাড অ্যাকাউন্ট থেকে সরাসরি প্ল্যাটফর্মে যায়। আমাদের ফি প্ল্যানিং, ক্যাম্পেইন চালানো আর রিপোর্টিং-এর জন্য।')],
                        ['question' => $this->t('How soon will I see results?', 'কত দিনে ফলাফল দেখব?'), 'answer' => $this->t('Most accounts settle in 2–4 weeks. We share the numbers weekly so you can judge for yourself.', 'বেশিরভাগ অ্যাকাউন্ট ২–৪ সপ্তাহে স্থির হয়। প্রতি সপ্তাহে সংখ্যা শেয়ার করি, যাতে আপনি নিজেই বিচার করতে পারেন।')],
                    ] : [
                        ['question' => $this->t('Do I own the code?', 'কোডের মালিকানা কি আমার?'), 'answer' => $this->t('Yes. Custom work is handed over with full source code once the final invoice is paid.', 'হ্যাঁ। শেষ ইনভয়েস পরিশোধের পর কাস্টম কাজের পুরো সোর্স কোড হস্তান্তর করা হয়।')],
                        ['question' => $this->t('Can you work with my existing website?', 'আমার আগের ওয়েবসাইট নিয়ে কাজ করবেন?'), 'answer' => $this->t('Yes. We audit it first and tell you honestly whether to fix or rebuild.', 'হ্যাঁ। আগে অডিট করে সোজাসুজি বলব ঠিক করা ভালো নাকি নতুন করে বানানো।')],
                    ],
                    'starting_price' => $price,
                    'price_note' => $price ? ($division === 'studio' ? $this->t('per month, ad spend separate', 'প্রতি মাসে, অ্যাড খরচ আলাদা') : ($slug === 'maintenance-hosting' ? $this->t('per month', 'প্রতি মাসে') : $this->t('one-time, final price after scoping', 'এককালীন, স্কোপ ঠিক হলে চূড়ান্ত দাম'))) : null,
                    'is_featured' => $featured, 'is_active' => true, 'sort' => $sort++,
                ]);
            }
        }

        // Software products as listed in the License Dashboard (codes must match there).
        // Prices are left at 0 and plans switched off until real prices are entered in Admin → Catalog → Products.
        $products = [
            ['pharmacy-stock-expiry-manager', 'PSEM', 'Pharmacy Stock & Expiry Manager Pro', 'ফার্মেসি স্টক ও এক্সপায়ারি ম্যানেজার প্রো',
                'Stock, batches, expiry alerts and accounts for pharmacies, in an Excel-based tool that works offline.',
                'ফার্মেসির স্টক, ব্যাচ, মেয়াদোত্তীর্ণের সতর্কতা আর হিসাব, অফলাইনে চলা Excel-ভিত্তিক টুলে।',
                [['Monthly', 'মাসিক', 'monthly', 'term:1'], ['Yearly', 'বাৎসরিক', 'yearly', 'term:12'], ['Lifetime', 'আজীবন', 'lifetime', 'lifetime']]],
            ['inventory-business-manager', 'INVENTPRO', 'Inventory & Business Manager Pro', 'ইনভেন্টরি ও বিজনেস ম্যানেজার প্রো',
                'Purchases, sales, stock and due tracking for shops and small distributors.',
                'দোকান আর ছোট ডিস্ট্রিবিউটরদের জন্য ক্রয়, বিক্রয়, স্টক আর বাকির হিসাব।',
                [['Monthly', 'মাসিক', 'monthly', 'term:1'], ['Yearly', 'বাৎসরিক', 'yearly', 'term:12'], ['Lifetime', 'আজীবন', 'lifetime', 'lifetime']]],
            ['samabay-samiti-manager', 'SAMITIPRO', 'Samabay Samiti Manager Pro', 'সমবায় সমিতি ম্যানেজার প্রো',
                'Member savings, loans and instalments for cooperative societies, fully in Bangla.',
                'সমবায় সমিতির সদস্য সঞ্চয়, ঋণ আর কিস্তির হিসাব, সম্পূর্ণ বাংলায়।',
                [['Yearly', 'বাৎসরিক', 'yearly', 'term:12'], ['Lifetime', 'আজীবন', 'lifetime', 'lifetime']]],
            ['woo-order-flow', 'OFGX', 'Woo-Order Flow System', 'উ-অর্ডার ফ্লো সিস্টেম',
                'Order confirmation, courier booking and status tracking for WooCommerce shops.',
                'WooCommerce শপের অর্ডার কনফার্মেশন, কুরিয়ার বুকিং আর স্ট্যাটাস ট্র্যাকিং।',
                [['Monthly', 'মাসিক', 'monthly', 'term:1'], ['Yearly', 'বাৎসরিক', 'yearly', 'term:12']]],
            ['jobwork-pro', 'geckox-jobwork', 'GeckoX Jobwork Pro', 'GeckoX জবওয়ার্ক প্রো',
                'Jobwork orders, deliveries and reconciliation for garments subcontractors. Self-hosted, on subscription.',
                'গার্মেন্টস সাবকন্ট্রাক্টরদের জবওয়ার্ক অর্ডার, ডেলিভারি আর হিসাব মেলানো। নিজস্ব সার্ভারে, সাবস্ক্রিপশনে।',
                [['Starter', 'স্টার্টার', 'yearly', 'plan:starter'], ['Business', 'বিজনেস', 'yearly', 'plan:business'], ['Enterprise', 'এন্টারপ্রাইজ', 'yearly', 'plan:enterprise']]],
            ['grocery-super-shop-pro', 'geckox-grocery', 'Grocery & Super Shop Pro', 'গ্রোসারি ও সুপার শপ প্রো',
                'POS, inventory, purchases and multi-branch reports for grocery and super shops. Self-hosted or on GeckoX cloud.',
                'গ্রোসারি ও সুপার শপের জন্য POS, ইনভেন্টরি, ক্রয় আর একাধিক শাখার রিপোর্ট। নিজস্ব সার্ভারে বা GeckoX ক্লাউডে।',
                [['Starter', 'স্টার্টার', 'yearly', 'plan:starter'], ['Business', 'বিজনেস', 'yearly', 'plan:business'], ['Enterprise', 'এন্টারপ্রাইজ', 'yearly', 'plan:enterprise']]],
        ];

        foreach ($products as $i => [$slug, $code, $en, $bn, $tagEn, $tagBn, $plans]) {
            $product = Product::updateOrCreate(['slug' => $slug], [
                'division' => 'technology', 'type' => 'saas', 'name' => $this->t($en, $bn), 'tagline' => $this->t($tagEn, $tagBn),
                'license_product_code' => $code, 'is_active' => true, 'is_featured' => $i < 3, 'sort' => $i,
                'features' => [
                    ['icon' => 'key', 'title' => $this->t('Instant license', 'সাথে সাথে লাইসেন্স'), 'text' => $this->t('Your key arrives by email the moment payment clears.', 'পেমেন্ট হওয়ার সাথে সাথেই ইমেইলে কী পৌঁছে যায়।')],
                    ['icon' => 'language', 'title' => $this->t('Made for Bangladesh', 'বাংলাদেশের জন্য তৈরি'), 'text' => $this->t('Taka, Bangla labels and local business rules built in.', 'টাকা, বাংলা লেবেল আর স্থানীয় ব্যবসার নিয়ম আগে থেকেই আছে।')],
                    ['icon' => 'lifebuoy', 'title' => $this->t('Real support', 'সত্যিকারের সাপোর্ট'), 'text' => $this->t('Phone and WhatsApp help from the people who build it.', 'যারা বানিয়েছে তাদের কাছ থেকেই ফোন আর হোয়াটসঅ্যাপে সাহায্য।')],
                ],
            ]);
            if ($product->plans()->doesntExist()) {
                foreach ($plans as $j => [$pEn, $pBn, $period, $spec]) {
                    $product->plans()->create([
                        'name' => $this->t($pEn, $pBn), 'price_bdt' => 0, 'billing_period' => $period, 'license_plan_code' => $spec,
                        'is_popular' => $j === 1, 'is_active' => false, 'sort' => $j, 'requires_license' => true,
                    ]);
                }
            }
        }

        // Marketing packages sold online without a license (suggested prices: review before launch).
        $pkg = Product::updateOrCreate(['slug' => 'meta-ads-management'], [
            'division' => 'studio', 'type' => 'package', 'name' => $this->t('Meta Ads Management', 'মেটা অ্যাডস ম্যানেজমেন্ট'),
            'tagline' => $this->t('Monthly Facebook & Instagram ad management. Ad spend is paid separately to Meta.', 'মাসিক ফেসবুক ও ইনস্টাগ্রাম অ্যাড ম্যানেজমেন্ট। অ্যাডের খরচ আলাদাভাবে মেটাকে দেবেন।'),
            'is_active' => true, 'is_featured' => true, 'sort' => 20,
        ]);
        if ($pkg->plans()->doesntExist()) {
            $f = fn (array $items) => array_map(fn ($x) => ['text' => $this->t($x[0], $x[1]), 'included' => $x[2] ?? true], $items);
            $pkg->plans()->createMany([
                ['name' => $this->t('Starter', 'স্টার্টার'), 'summary' => $this->t('For a new page testing ads', 'নতুন পেজ যারা অ্যাড টেস্ট করছে'), 'price_bdt' => 15000, 'price_usd' => 150, 'billing_period' => 'monthly', 'requires_license' => false, 'sort' => 0,
                    'features' => $f([['Up to ৳50,000 monthly ad spend', 'মাসিক ৳৫০,০০০ পর্যন্ত অ্যাড খরচ'], ['2 campaigns', '২টি ক্যাম্পেইন'], ['Pixel & Conversions API setup', 'পিক্সেল ও কনভার্সন API সেটআপ'], ['Weekly report', 'সাপ্তাহিক রিপোর্ট'], ['Ad creative design', 'অ্যাড ক্রিয়েটিভ ডিজাইন', false]])],
                ['name' => $this->t('Growth', 'গ্রোথ'), 'summary' => $this->t('For shops selling every day', 'যারা প্রতিদিন বিক্রি করছে'), 'price_bdt' => 30000, 'price_usd' => 300, 'billing_period' => 'monthly', 'requires_license' => false, 'is_popular' => true, 'sort' => 1,
                    'features' => $f([['Up to ৳2,00,000 monthly ad spend', 'মাসিক ৳২,০০,০০০ পর্যন্ত অ্যাড খরচ'], ['Unlimited campaigns', 'আনলিমিটেড ক্যাম্পেইন'], ['8 ad creatives a month', 'মাসে ৮টি অ্যাড ক্রিয়েটিভ'], ['Catalogue & retargeting', 'ক্যাটালগ ও রিটার্গেটিং'], ['Weekly report + monthly call', 'সাপ্তাহিক রিপোর্ট + মাসিক কল']])],
                ['name' => $this->t('Scale', 'স্কেল'), 'summary' => $this->t('For brands running Meta, Google & TikTok', 'যারা মেটা, গুগল ও টিকটক একসাথে চালায়'), 'price_bdt' => 60000, 'price_usd' => 600, 'billing_period' => 'monthly', 'requires_license' => false, 'sort' => 2,
                    'features' => $f([['Ad spend above ৳2,00,000', '৳২,০০,০০০-এর বেশি অ্যাড খরচ'], ['Meta + Google + TikTok', 'মেটা + গুগল + টিকটক'], ['16 creatives incl. video', 'ভিডিওসহ ১৬টি ক্রিয়েটিভ'], ['Landing page tests', 'ল্যান্ডিং পেজ টেস্ট'], ['Dedicated strategist', 'ডেডিকেটেড স্ট্র্যাটেজিস্ট']])],
            ]);
        }
    }
}
