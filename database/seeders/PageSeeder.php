<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Product;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    protected function t(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    protected function b(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    protected function points(array $pairs): array
    {
        return array_map(fn ($p) => ['text' => $this->t($p[0], $p[1])], $pairs);
    }

    protected function page(string $slug, array $title, array $blocks, array $extra = []): void
    {
        Page::updateOrCreate(['slug' => $slug], array_merge(['title' => $title, 'blocks' => $blocks, 'status' => 'published'], $extra));
    }

    public function run(): void
    {
        $t = fn ($en, $bn) => $this->t($en, $bn);
        $packages = Product::where('slug', 'meta-ads-management')->value('id');

        $process = $this->b('steps', [
            'eyebrow' => $t('How we work', 'যেভাবে কাজ করি'),
            'heading' => $t("One plan.\nNo surprises.", "একটাই প্ল্যান।\nকোনো চমক নেই।"),
            'subheading' => $t('The same four steps whether you hire Studio, Technology or both.', 'স্টুডিও, টেকনোলজি বা দুটোই নিন, ধাপ একই চারটা।'),
            'items' => [
                ['title' => $t('Free call', 'ফ্রি কল'), 'text' => $t('30 minutes on your goal, numbers and deadline. We say no if we are not the right fit.', '৩০ মিনিটে আপনার লক্ষ্য, সংখ্যা আর ডেডলাইন নিয়ে কথা। আমরা উপযুক্ত না হলে সোজাসুজি বলি।'), 'meta' => $t('Day 1', 'দিন ১')],
                ['title' => $t('Written plan & fixed quote', 'লিখিত প্ল্যান ও নির্দিষ্ট কোটেশন'), 'text' => $t('Scope, timeline, price and what success looks like, on paper.', 'স্কোপ, টাইমলাইন, দাম আর সফলতার মাপকাঠি, লিখিতভাবে।'), 'meta' => $t('Day 2–3', 'দিন ২–৩')],
                ['title' => $t('Build & launch', 'তৈরি ও লঞ্চ'), 'text' => $t('Weekly demos or reports. You always know what was done and what is next.', 'সাপ্তাহিক ডেমো বা রিপোর্ট। কী হলো আর এরপর কী, সবসময় জানবেন।'), 'meta' => $t('Week 1+', 'সপ্তাহ ১+')],
                ['title' => $t('Measure & improve', 'মাপা ও উন্নতি'), 'text' => $t('We track sales and leads, not vanity numbers, and adjust every month.', 'লাইক-ভিউ নয়, বিক্রি আর লিড মাপি, আর প্রতি মাসে ঠিকঠাক করি।'), 'meta' => $t('Every month', 'প্রতি মাসে')],
            ],
            'button_label' => $t('Book the free call', 'ফ্রি কল বুক করুন'), 'button_url' => '/contact', 'background' => 'surface',
        ]);
        $cta = $this->b('cta', [
            'heading' => $t("Tell us what you want to sell.\nWe will show you how.", "কী বিক্রি করতে চান বলুন।\nকীভাবে, আমরা দেখাব।"),
            'text' => $t('Free 30-minute call. Bangla or English. No obligation.', 'ফ্রি ৩০ মিনিটের কল। বাংলা বা ইংরেজিতে। কোনো বাধ্যবাধকতা নেই।'),
            'primary_label' => $t('Get a quote', 'কোটেশন নিন'), 'primary_url' => '/get-a-quote',
            'secondary_label' => $t('See products', 'প্রোডাক্ট দেখুন'), 'secondary_url' => '/products', 'style' => 'dark',
        ]);

        // ---------------------------------------------------------------- Home
        $this->page('home', $t('Home', 'হোম'), [
            $this->b('hero', [
                'style' => 'home',
                'eyebrow' => $t('Marketing + software, Dhaka', 'মার্কেটিং + সফটওয়্যার, ঢাকা'),
                'heading' => $t("We run the ads.\nWe write the code.", "অ্যাড চালাই আমরা।\nকোডও লিখি আমরা।"),
                'subheading' => $t('GeckoX is two teams under one roof. Studio brings buyers through Meta, Google and TikTok. Technology builds the website, app or software they buy from.', 'GeckoX মানে এক ছাদের নিচে দুটি টিম। স্টুডিও মেটা, গুগল আর টিকটক থেকে ক্রেতা আনে। টেকনোলজি বানায় সেই ওয়েবসাইট, অ্যাপ বা সফটওয়্যার, যেখান থেকে তারা কেনে।'),
                'primary_label' => $t('Get a quote', 'কোটেশন নিন'), 'primary_url' => '/get-a-quote',
                'secondary_label' => $t('See prices', 'দাম দেখুন'), 'secondary_url' => '/pricing',
                'points' => $this->points([['Reply within 1 business day', '১ কর্মদিবসে উত্তর'], ['Fixed quotes, in writing', 'লিখিত নির্দিষ্ট কোটেশন'], ['Bangla & English support', 'বাংলা ও ইংরেজিতে সাপোর্ট']]),
                'studio_line' => $t('Ads, content and strategy that are judged by sales.', 'যে অ্যাড, কনটেন্ট আর স্ট্র্যাটেজির বিচার হয় বিক্রি দিয়ে।'),
                'technology_line' => $t('Websites, apps and subscription software.', 'ওয়েবসাইট, অ্যাপ আর সাবস্ক্রিপশন সফটওয়্যার।'),
            ]),
            $this->b('divisions', [
                'eyebrow' => $t('Two divisions', 'দুটি বিভাগ'),
                'heading' => $t('Pick the team you need.', 'যে টিম দরকার, বেছে নিন।'),
                'subheading' => $t('Or both. Most growing businesses need traffic and a place to convert it.', 'অথবা দুটোই। বেশিরভাগ ব্যবসার দরকার ভিজিটর, আর তাদের ক্রেতা বানানোর জায়গা।'),
                'studio_title' => $t('GeckoX Studio', 'GeckoX স্টুডিও'),
                'studio_text' => $t('Performance marketing for brands that sell online. We plan, run and report on paid campaigns and the content that feeds them.', 'যারা অনলাইনে বিক্রি করে তাদের জন্য পারফরম্যান্স মার্কেটিং। পেইড ক্যাম্পেইন আর তার কনটেন্ট আমরা প্ল্যান করি, চালাই, রিপোর্ট দিই।'),
                'studio_points' => $this->points([['Meta Ads', 'মেটা অ্যাডস'], ['Google Ads', 'গুগল অ্যাডস'], ['TikTok Ads', 'টিকটক অ্যাডস'], ['Content & creative', 'কনটেন্ট ও ক্রিয়েটিভ'], ['Social media', 'সোশ্যাল মিডিয়া'], ['Strategy & audit', 'স্ট্র্যাটেজি ও অডিট']]),
                'studio_button' => $t('Explore Studio', 'স্টুডিও দেখুন'), 'studio_url' => '/studio',
                'technology_title' => $t('GeckoX Technology', 'GeckoX টেকনোলজি'),
                'technology_text' => $t('Software built by engineers who also ship their own products. Custom projects, and ready subscription tools you can start today.', 'যে ইঞ্জিনিয়াররা নিজেদের প্রোডাক্টও বানায়, তাদের তৈরি সফটওয়্যার। কাস্টম প্রজেক্ট, আর আজই শুরু করার মতো রেডি সাবস্ক্রিপশন টুল।'),
                'technology_points' => $this->points([['Websites', 'ওয়েবসাইট'], ['E-commerce', 'ই-কমার্স'], ['Custom software', 'কাস্টম সফটওয়্যার'], ['Mobile apps', 'মোবাইল অ্যাপ'], ['SaaS products', 'SaaS প্রোডাক্ট'], ['UI/UX design', 'UI/UX ডিজাইন']]),
                'technology_button' => $t('Explore Technology', 'টেকনোলজি দেখুন'), 'technology_url' => '/technology',
            ]),
            $this->b('stats', [
                'background' => 'dark',
                'items' => [
                    ['value' => ['en' => '24h'], 'label' => $t('First reply on business days', 'কর্মদিবসে প্রথম উত্তর')],
                    ['value' => ['en' => '3'], 'label' => $t('Ad platforms under one team', 'একই টিমে তিনটি অ্যাড প্ল্যাটফর্ম')],
                    ['value' => ['en' => '100%'], 'label' => $t('Source code handed over on custom work', 'কাস্টম কাজে সম্পূর্ণ সোর্স কোড হস্তান্তর')],
                    ['value' => ['en' => 'BN / EN'], 'label' => $t('Support in Bangla and English', 'বাংলা ও ইংরেজিতে সাপোর্ট')],
                ],
            ]),
            $this->b('services', ['eyebrow' => $t('Studio', 'স্টুডিও'), 'heading' => $t('Marketing services', 'মার্কেটিং সার্ভিস'), 'subheading' => $t('Paid media and the content that makes it work.', 'পেইড মিডিয়া আর তাকে কাজে লাগানোর কনটেন্ট।'), 'division' => 'studio', 'style' => 'list', 'limit' => 6, 'show_all_link' => true]),
            $this->b('products', ['eyebrow' => $t('Technology · Products', 'টেকনোলজি · প্রোডাক্ট'), 'heading' => $t('Software you can subscribe to today', 'আজই সাবস্ক্রাইব করার মতো সফটওয়্যার'), 'subheading' => $t('Built for Bangladeshi businesses. Pay online and your license arrives by email.', 'বাংলাদেশি ব্যবসার জন্য তৈরি। অনলাইনে পেমেন্ট করুন, লাইসেন্স চলে আসবে ইমেইলে।'), 'type' => 'saas', 'limit' => 3, 'show_all_link' => true, 'background' => 'surface']),
            $this->b('services', ['eyebrow' => $t('Technology · Services', 'টেকনোলজি · সার্ভিস'), 'heading' => $t('Development services', 'ডেভেলপমেন্ট সার্ভিস'), 'division' => 'technology', 'style' => 'grid', 'limit' => 6, 'show_all_link' => true]),
            $process,
            $this->b('projects', ['eyebrow' => $t('Work', 'কাজ'), 'heading' => $t('Recent work', 'সাম্প্রতিক কাজ'), 'division' => 'all', 'limit' => 4]),
            $this->b('testimonials', ['eyebrow' => $t('Clients', 'ক্লায়েন্ট'), 'heading' => $t('In their words', 'তাদের ভাষায়')]),
            $this->b('logos', ['heading' => $t('Trusted by teams across Bangladesh', 'বাংলাদেশজুড়ে যারা আমাদের ওপর ভরসা রাখে')]),
            $this->b('faq', ['eyebrow' => $t('FAQ', 'প্রশ্নোত্তর'), 'heading' => $t('Questions people ask before hiring us', 'আমাদের নেওয়ার আগে যা জানতে চান'), 'group' => 'general']),
            $this->b('posts', ['eyebrow' => $t('Journal', 'জার্নাল'), 'heading' => $t('From the blog', 'ব্লগ থেকে'), 'limit' => 3]),
            $cta,
        ], ['is_home' => true, 'sort' => 0]);

        // ---------------------------------------------------------------- Studio
        $this->page('studio', $t('GeckoX Studio', 'GeckoX স্টুডিও'), [
            $this->b('hero', [
                'style' => 'division', 'division' => 'studio',
                'heading' => $t("Ads that are judged\nby sales.", "যে অ্যাডের বিচার হয়\nবিক্রি দিয়ে।"),
                'subheading' => $t('GeckoX Studio plans, runs and reports on Meta, Google and TikTok campaigns for brands that sell online, in Bangladesh and abroad.', 'GeckoX স্টুডিও অনলাইনে বিক্রি করা ব্র্যান্ডের জন্য মেটা, গুগল আর টিকটক ক্যাম্পেইন প্ল্যান করে, চালায় আর রিপোর্ট দেয়, দেশে ও বিদেশে।'),
                'primary_label' => $t('Get a free ad account audit', 'ফ্রি অ্যাড অ্যাকাউন্ট অডিট নিন'), 'primary_url' => '/free-marketing-audit',
                'secondary_label' => $t('See packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '/studio/pricing',
                'points' => $this->points([['Pixel + Conversions API on every account', 'প্রতিটি অ্যাকাউন্টে পিক্সেল + কনভার্সন API'], ['Weekly reports in plain language', 'সহজ ভাষায় সাপ্তাহিক রিপোর্ট'], ['No lock-in contracts', 'কোনো বাধ্যতামূলক চুক্তি নেই'], ['Ad accounts stay in your name', 'অ্যাড অ্যাকাউন্ট আপনার নামেই থাকে']]),
            ]),
            $this->b('services', ['eyebrow' => $t('Services', 'সার্ভিস'), 'heading' => $t('What Studio does', 'স্টুডিও যা করে'), 'division' => 'studio', 'style' => 'grid', 'limit' => 9]),
            $this->b('features', [
                'eyebrow' => $t('Why Studio', 'কেন স্টুডিও'), 'heading' => $t('The boring parts done properly', 'যে কাজগুলো অনেকে এড়িয়ে যায়, আমরা ঠিকঠাক করি'), 'background' => 'dark', 'columns' => 3,
                'items' => [
                    ['icon' => 'cursor-arrow-rays', 'title' => $t('Tracking first', 'আগে ট্র্যাকিং'), 'text' => $t('We fix the pixel, events and attribution before spending your budget.', 'আপনার বাজেট খরচের আগে পিক্সেল, ইভেন্ট আর অ্যাট্রিবিউশন ঠিক করি।')],
                    ['icon' => 'beaker', 'title' => $t('Weekly creative tests', 'সাপ্তাহিক ক্রিয়েটিভ টেস্ট'), 'text' => $t('New angles every week. What works gets budget; what does not gets paused.', 'প্রতি সপ্তাহে নতুন অ্যাঙ্গেল। যা কাজ করে বাজেট পায়, যা করে না বন্ধ হয়।')],
                    ['icon' => 'chart-bar', 'title' => $t('Numbers you can check', 'যাচাই করার মতো সংখ্যা'), 'text' => $t('You keep admin access to every account and see the same data we see.', 'প্রতিটি অ্যাকাউন্টে আপনার অ্যাডমিন অ্যাক্সেস থাকে, আমরা যা দেখি আপনিও তা-ই দেখেন।')],
                    ['icon' => 'chat-bubble-left-right', 'title' => $t('Bangla copy that sounds human', 'মানুষের মতো শোনায় এমন বাংলা কপি'), 'text' => $t('Written by people, for buyers in Dhaka, Chattogram and the districts.', 'মানুষের লেখা, ঢাকা, চট্টগ্রাম আর জেলা শহরের ক্রেতাদের জন্য।')],
                    ['icon' => 'globe-asia-australia', 'title' => $t('Local and international', 'দেশে ও বিদেশে'), 'text' => $t('Campaigns for Bangladesh today, and for export markets when you are ready.', 'আজ বাংলাদেশের জন্য ক্যাম্পেইন, প্রস্তুত হলে রপ্তানি বাজারের জন্যও।')],
                    ['icon' => 'code-bracket', 'title' => $t('Developers next door', 'পাশেই ডেভেলপার'), 'text' => $t('Landing pages and checkout fixes happen in days, not weeks.', 'ল্যান্ডিং পেজ আর চেকআউটের সমস্যা সমাধান হয় দিনে, সপ্তাহে নয়।')],
                ],
            ]),
            $this->b('pricing', ['eyebrow' => $t('Packages', 'প্যাকেজ'), 'heading' => $t('Studio packages', 'স্টুডিও প্যাকেজ'), 'subheading' => $t('Fixed monthly prices. Ad spend is paid directly to the platform. Pick a package and pay online, or ask for a custom plan.', 'নির্দিষ্ট মাসিক দাম। অ্যাডের খরচ সরাসরি প্ল্যাটফর্মকে দেবেন। প্যাকেজ বেছে অনলাইনে পেমেন্ট করুন, অথবা কাস্টম প্ল্যান চান।'), 'division' => 'studio']),
            $process,
            $this->b('projects', ['heading' => $t('Studio work', 'স্টুডিওর কাজ'), 'division' => 'studio', 'limit' => 4]),
            $this->b('testimonials', ['heading' => $t('What clients say', 'ক্লায়েন্টরা যা বলেন'), 'division' => 'studio']),
            $this->b('faq', ['heading' => $t('Studio FAQ', 'স্টুডিও প্রশ্নোত্তর'), 'group' => 'studio', 'items' => [
                ['question' => $t('Is ad spend included?', 'অ্যাড খরচ কি অন্তর্ভুক্ত?'), 'answer' => $t('No. You pay Meta, Google or TikTok directly from your own ad account. Our fee covers the work.', 'না। নিজের অ্যাড অ্যাকাউন্ট থেকে সরাসরি মেটা, গুগল বা টিকটককে পরিশোধ করবেন। আমাদের ফি শুধু কাজের জন্য।')],
                ['question' => $t('Do you need access to my page?', 'আমার পেজের অ্যাক্সেস লাগবে?'), 'answer' => $t('Partner access through Business Manager. You stay the owner and can remove us at any time.', 'বিজনেস ম্যানেজারের মাধ্যমে পার্টনার অ্যাক্সেস। মালিকানা আপনারই থাকবে, যেকোনো সময় আমাদের সরাতে পারবেন।')],
                ['question' => $t('What is the minimum contract?', 'ন্যূনতম চুক্তি কত দিনের?'), 'answer' => $t('Month to month. We suggest three months to judge results fairly.', 'মাসভিত্তিক। ন্যায্যভাবে ফলাফল বিচারের জন্য তিন মাস রাখার পরামর্শ দিই।')],
            ]]),
            $cta,
        ], ['sort' => 1]);

        // ---------------------------------------------------------------- Technology
        $this->page('technology', $t('GeckoX Technology', 'GeckoX টেকনোলজি'), [
            $this->b('hero', [
                'style' => 'division', 'division' => 'technology',
                'heading' => $t("Software that runs\nyour business.", "যে সফটওয়্যারে চলে\nআপনার ব্যবসা।"),
                'subheading' => $t('GeckoX Technology builds websites, apps and custom systems, and ships its own subscription products used by pharmacies, shops and factories across Bangladesh.', 'GeckoX টেকনোলজি ওয়েবসাইট, অ্যাপ আর কাস্টম সিস্টেম বানায়, পাশাপাশি নিজস্ব সাবস্ক্রিপশন প্রোডাক্ট তৈরি করে, যা বাংলাদেশের ফার্মেসি, দোকান আর কারখানায় ব্যবহার হচ্ছে।'),
                'primary_label' => $t('Start a project', 'প্রজেক্ট শুরু করুন'), 'primary_url' => '/get-a-quote',
                'secondary_label' => $t('See packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '/technology/pricing',
                'points' => $this->points([['Fixed-price quotes', 'নির্দিষ্ট দামের কোটেশন'], ['Weekly demos', 'সাপ্তাহিক ডেমো'], ['You own the code', 'কোডের মালিক আপনি'], ['30 days of free fixes', '৩০ দিনের ফ্রি ফিক্স']]),
            ]),
            $this->b('services', ['eyebrow' => $t('Services', 'সার্ভিস'), 'heading' => $t('What we build', 'আমরা যা বানাই'), 'division' => 'technology', 'style' => 'list', 'limit' => 9]),
            $this->b('products', ['eyebrow' => $t('Products', 'প্রোডাক্ট'), 'heading' => $t('Ready-made software', 'রেডিমেড সফটওয়্যার'), 'subheading' => $t('Pay monthly or yearly. Licenses are issued automatically by our license server.', 'মাসিক বা বাৎসরিক পেমেন্ট। আমাদের লাইসেন্স সার্ভার স্বয়ংক্রিয়ভাবে লাইসেন্স দেয়।'), 'type' => 'saas', 'limit' => 6, 'background' => 'surface']),
            $this->b('features', [
                'eyebrow' => $t('Stack', 'প্রযুক্তি'), 'heading' => $t('Proven tools, nothing exotic', 'পরীক্ষিত প্রযুক্তি, অপ্রচলিত কিছু নয়'),
                'subheading' => $t('So any good developer can maintain it after us.', 'যাতে আমাদের পরে যেকোনো দক্ষ ডেভেলপার এটা চালাতে পারে।'), 'columns' => 4,
                'items' => [
                    ['icon' => 'code-bracket', 'title' => $t('Laravel & PHP', 'লারাভেল ও PHP'), 'text' => $t('Back ends, admin panels and APIs that run on any host.', 'যেকোনো হোস্টে চলা ব্যাকএন্ড, অ্যাডমিন প্যানেল আর API।')],
                    ['icon' => 'window', 'title' => $t('React & Next.js', 'রিঅ্যাক্ট ও নেক্সট.জেএস'), 'text' => $t('Fast interfaces for dashboards and web apps.', 'ড্যাশবোর্ড আর ওয়েব অ্যাপের দ্রুত ইন্টারফেস।')],
                    ['icon' => 'device-phone-mobile', 'title' => $t('Flutter', 'ফ্লাটার'), 'text' => $t('One codebase for Android and iOS.', 'অ্যান্ড্রয়েড ও iOS-এর জন্য একটাই কোডবেস।')],
                    ['icon' => 'shield-check', 'title' => $t('Licensing built in', 'লাইসেন্সিং বিল্ট-ইন'), 'text' => $t('Device activation, renewals and offline checks for paid software.', 'পেইড সফটওয়্যারের জন্য ডিভাইস অ্যাক্টিভেশন, রিনিউ আর অফলাইন যাচাই।')],
                ],
            ]),
            $process,
            $this->b('projects', ['heading' => $t('Technology work', 'টেকনোলজির কাজ'), 'division' => 'technology', 'limit' => 4]),
            $this->b('faq', ['heading' => $t('Technology FAQ', 'টেকনোলজি প্রশ্নোত্তর'), 'group' => 'technology', 'items' => [
                ['question' => $t('How much does a website cost?', 'একটা ওয়েবসাইটের খরচ কত?'), 'answer' => $t('Company websites start from ৳25,000. Shops and custom systems are quoted after a short scoping call.', 'কোম্পানি ওয়েবসাইট শুরু ৳২৫,০০০ থেকে। শপ আর কাস্টম সিস্টেমের দাম ছোট একটা স্কোপিং কলের পর জানাই।')],
                ['question' => $t('Can I edit the site myself?', 'নিজে কি সাইট এডিট করতে পারব?'), 'answer' => $t('Yes. Every site comes with an admin panel and a short training session.', 'হ্যাঁ। প্রতিটি সাইটের সাথে অ্যাডমিন প্যানেল আর ছোট একটা ট্রেনিং থাকে।')],
                ['question' => $t('Do you offer hosting?', 'হোস্টিং দেন?'), 'answer' => $t('We set it up on your own hosting account, or manage it for you with a maintenance plan.', 'আপনার নিজের হোস্টিং অ্যাকাউন্টে সেটআপ করে দিই, অথবা মেইনটেন্যান্স প্ল্যানে আমরাই দেখাশোনা করি।')],
            ]]),
            $cta,
        ], ['sort' => 2]);

        // ---------------------------------------------------------------- Pricing
        $this->page('pricing', $t('Pricing', 'মূল্য তালিকা'), [
            $this->b('hero', ['style' => 'centered', 'eyebrow' => $t('Pricing', 'মূল্য তালিকা'), 'heading' => $t('Clear prices, in taka.', 'স্পষ্ট দাম, টাকায়।'), 'subheading' => $t('Every package can be bought and paid for online. Bigger projects get a fixed quote in writing.', 'প্রতিটি প্যাকেজ অনলাইনে কিনে পেমেন্ট করা যায়। বড় প্রজেক্টে লিখিত নির্দিষ্ট কোটেশন।'), 'primary_label' => $t('Studio packages', 'স্টুডিও প্যাকেজ'), 'primary_url' => '#studio', 'secondary_label' => $t('Technology packages', 'টেকনোলজি প্যাকেজ'), 'secondary_url' => '#technology']),
            $this->b('pricing', ['eyebrow' => $t('GeckoX Studio', 'GeckoX স্টুডিও'), 'heading' => $t('Marketing packages', 'মার্কেটিং প্যাকেজ'), 'subheading' => $t('Monthly, cancel any time. Ad spend is separate and paid directly to the platform.', 'মাসভিত্তিক, যেকোনো সময় বাতিল করা যায়। অ্যাড খরচ আলাদা, সরাসরি প্ল্যাটফর্মকে দেবেন।'), 'division' => 'studio', 'anchor' => 'studio', 'spacing' => 'tight']),
            $this->b('pricing', ['eyebrow' => $t('GeckoX Technology', 'GeckoX টেকনোলজি'), 'heading' => $t('Website & design packages', 'ওয়েবসাইট ও ডিজাইন প্যাকেজ'), 'subheading' => $t('One-time prices. Apps, web applications and custom software are quoted after a short call.', 'এককালীন দাম। অ্যাপ, ওয়েব অ্যাপ্লিকেশন আর কাস্টম সফটওয়্যারের দাম একটা ছোট কলের পর জানাই।'), 'division' => 'technology', 'anchor' => 'technology', 'background' => 'surface']),
            $this->b('services', ['heading' => $t('Quoted projects', 'কোটেশনভিত্তিক প্রজেক্ট'), 'subheading' => $t('Starting prices. You get a written, fixed quote before any work starts.', 'শুরুর দাম। কাজ শুরুর আগে লিখিত, নির্দিষ্ট কোটেশন পাবেন।'), 'division' => 'technology', 'style' => 'grid', 'limit' => 20, 'quote_only' => true]),
            $this->b('products', ['heading' => $t('Software products', 'সফটওয়্যার প্রোডাক্ট'), 'type' => 'saas', 'limit' => 6]),
            $this->b('faq', ['heading' => $t('Billing questions', 'বিলিং প্রশ্ন'), 'group' => 'billing']),
            $cta,
        ], ['sort' => 3]);

        // ---------------------------------------------------------------- About
        $this->page('about', $t('About us', 'আমাদের সম্পর্কে'), [
            $this->b('hero', ['style' => 'split', 'eyebrow' => $t('About GeckoX', 'GeckoX সম্পর্কে'), 'heading' => $t("Small team.\nTwo crafts.", "ছোট টিম।\nদুটি দক্ষতা।"), 'subheading' => $t('We started GeckoX because businesses kept hiring one agency for ads and another for the website, and the two never talked. So we put both under one roof.', 'আমরা GeckoX শুরু করেছিলাম কারণ ব্যবসাগুলো অ্যাডের জন্য এক এজেন্সি আর ওয়েবসাইটের জন্য আরেক এজেন্সি নিত, আর দুই পক্ষ কখনো একে অপরের সাথে কথা বলত না। তাই দুটোকেই এক ছাদের নিচে এনেছি।'), 'primary_label' => $t('Work with us', 'আমাদের সাথে কাজ করুন'), 'primary_url' => '/contact', 'secondary_label' => $t('Careers', 'ক্যারিয়ার'), 'secondary_url' => '/careers']),
            $this->b('media_text', [
                'eyebrow' => $t('What we believe', 'আমরা যা বিশ্বাস করি'), 'heading' => $t('Marketing and software are one job.', 'মার্কেটিং আর সফটওয়্যার একই কাজের দুটি অংশ।'),
                'body' => $t('<p>An ad is only as good as the page it lands on, and a website is only as useful as the people who visit it. When the same team owns both, fixes happen in hours and nobody blames the other side.</p><p>We also build and sell our own software. Running real products, with real customers and renewals, keeps our client work honest: we ship what we would use ourselves.</p>', '<p>একটা অ্যাড ততটাই ভালো, যতটা ভালো তার ল্যান্ডিং পেজ; আর একটা ওয়েবসাইট ততটাই কাজের, যত মানুষ সেখানে আসে। একই টিম দুটোর দায়িত্বে থাকলে সমস্যার সমাধান হয় ঘণ্টায়, কেউ অন্যকে দোষ দেয় না।</p><p>আমরা নিজেদের সফটওয়্যারও বানাই আর বিক্রি করি। সত্যিকারের গ্রাহক আর রিনিউয়ালসহ প্রোডাক্ট চালানো আমাদের ক্লায়েন্টের কাজকে সৎ রাখে: নিজেরা যা ব্যবহার করতাম, সেটাই ডেলিভার করি।</p>'),
                'points' => $this->points([['Plain language, no jargon', 'সহজ ভাষা, কোনো জটিল শব্দ নয়'], ['Fixed quotes before work starts', 'কাজ শুরুর আগেই নির্দিষ্ট কোটেশন'], ['Your accounts and code stay yours', 'আপনার অ্যাকাউন্ট আর কোড আপনারই থাকে']]),
            ]),
            $this->b('stats', ['background' => 'dark', 'items' => [
                ['value' => ['en' => '2'], 'label' => $t('Divisions: Studio and Technology', 'বিভাগ: স্টুডিও ও টেকনোলজি')],
                ['value' => ['en' => '6+'], 'label' => $t('Software products with licensing', 'লাইসেন্সিংসহ সফটওয়্যার প্রোডাক্ট')],
                ['value' => ['en' => '24h'], 'label' => $t('First reply on business days', 'কর্মদিবসে প্রথম উত্তর')],
                ['value' => ['en' => 'BN / EN'], 'label' => $t('Bilingual team', 'দ্বিভাষিক টিম')],
            ]]),
            $this->b('team', ['eyebrow' => $t('Team', 'টিম'), 'heading' => $t('The people you will work with', 'যাদের সাথে কাজ করবেন')]),
            $cta,
        ], ['sort' => 4]);

        // ---------------------------------------------------------------- Contact
        $this->page('contact', $t('Contact', 'যোগাযোগ'), [
            $this->b('contact', ['eyebrow' => $t('Contact', 'যোগাযোগ'), 'heading' => $t("Let's talk.", 'চলুন কথা বলি।'), 'subheading' => $t('Tell us a little about your business and what you need. We reply within one business day, usually sooner.', 'আপনার ব্যবসা আর প্রয়োজন সম্পর্কে একটু জানান। এক কর্মদিবসের মধ্যে, সাধারণত তারও আগে, উত্তর দেব।'), 'spacing' => 'loose']),
            $this->b('faq', ['heading' => $t('Before you write', 'লেখার আগে'), 'group' => 'general', 'background' => 'surface']),
        ], ['sort' => 5]);

        // ---------------------------------------------------------------- FAQ
        $this->page('faq', $t('FAQ', 'প্রশ্নোত্তর'), [
            $this->b('hero', ['style' => 'centered', 'eyebrow' => $t('Help', 'সাহায্য'), 'heading' => $t('Frequently asked questions', 'সচরাচর জিজ্ঞাসা'), 'spacing' => 'tight']),
            $this->b('faq', ['heading' => $t('General', 'সাধারণ'), 'group' => 'general']),
            $this->b('faq', ['heading' => $t('Billing & licenses', 'বিলিং ও লাইসেন্স'), 'group' => 'billing', 'background' => 'surface']),
            $cta,
        ], ['sort' => 6]);

        // ---------------------------------------------------------------- Ad landing page example
        $this->page('free-marketing-audit', $t('Free marketing audit', 'ফ্রি মার্কেটিং অডিট'), [
            $this->b('lead_form', [
                'eyebrow' => $t('Free · 30 minutes', 'ফ্রি · ৩০ মিনিট'),
                'heading' => $t('Find out where your ad budget is leaking.', 'আপনার অ্যাড বাজেট কোথায় নষ্ট হচ্ছে, জেনে নিন।'),
                'subheading' => $t('We review your Meta or Google ad account and tell you the three changes that will move sales the most.', 'আপনার মেটা বা গুগল অ্যাড অ্যাকাউন্ট দেখে বলে দেব কোন তিনটি পরিবর্তনে বিক্রি সবচেয়ে বেশি বাড়বে।'),
                'points' => $this->points([['Pixel & tracking check', 'পিক্সেল ও ট্র্যাকিং যাচাই'], ['Audience and creative review', 'অডিয়েন্স ও ক্রিয়েটিভ রিভিউ'], ['A short written summary you keep', 'আপনার জন্য ছোট লিখিত সারাংশ']]),
                'division' => 'studio', 'compact' => true, 'button_label' => $t('Book my free audit', 'আমার ফ্রি অডিট বুক করুন'), 'spacing' => 'loose',
            ]),
            $this->b('stats', ['background' => 'dark', 'spacing' => 'tight', 'items' => [
                ['value' => ['en' => '30 min'], 'label' => $t('Call length', 'কলের সময়')],
                ['value' => ['en' => '৳0'], 'label' => $t('Cost to you', 'আপনার খরচ')],
                ['value' => ['en' => '24h'], 'label' => $t('Written summary after the call', 'কলের পর লিখিত সারাংশ')],
            ]]),
        ], ['layout' => 'landing', 'sort' => 20, 'seo' => ['noindex' => true]]);

        // ---------------------------------------------------------------- Division pricing pages
        foreach (['studio' => [$t('Studio pricing', 'স্টুডিও মূল্য তালিকা'), $t('Marketing packages, priced in taka.', 'মার্কেটিং প্যাকেজ, টাকায় দাম।'), $t('Pick a package and pay online with EPS, bKash or Nagad. Ad spend is paid directly to Meta, Google or TikTok.', 'প্যাকেজ বেছে EPS, বিকাশ বা নগদে অনলাইনে পেমেন্ট করুন। অ্যাড খরচ সরাসরি মেটা, গুগল বা টিকটককে দেবেন।')],
                  'technology' => [$t('Technology pricing', 'টেকনোলজি মূল্য তালিকা'), $t('Website and design packages.', 'ওয়েবসাইট ও ডিজাইন প্যাকেজ।'), $t('Fixed one-time prices for websites, shops and design. Apps and custom software are quoted after a short call.', 'ওয়েবসাইট, অনলাইন শপ আর ডিজাইনের নির্দিষ্ট এককালীন দাম। অ্যাপ ও কাস্টম সফটওয়্যারের দাম একটা ছোট কলের পর।')]] as $div => [$title, $head, $sub]) {
            $this->page($div.'/pricing', $title, [
                $this->b('hero', ['style' => 'centered', 'eyebrow' => config("geckox.divisions.$div"), 'heading' => $head, 'subheading' => $sub, 'spacing' => 'tight']),
                $this->b('pricing', ['division' => $div, 'spacing' => 'tight']),
                $div === 'technology' ? $this->b('services', ['heading' => $t('Quoted projects', 'কোটেশনভিত্তিক প্রজেক্ট'), 'subheading' => $t('Starting prices. You get a written, fixed quote before any work starts.', 'শুরুর দাম। কাজ শুরুর আগে লিখিত, নির্দিষ্ট কোটেশন পাবেন।'), 'division' => 'technology', 'style' => 'grid', 'limit' => 20, 'quote_only' => true, 'background' => 'surface']) : $this->b('faq', ['heading' => $t('Billing questions', 'বিলিং প্রশ্ন'), 'group' => 'billing', 'background' => 'surface']),
                $cta,
            ], ['sort' => 4]);
        }

        // ---------------------------------------------------------------- Lead page
        $this->page('get-a-quote', $t('Get a quote', 'কোটেশন নিন'), [
            $this->b('lead_form', [
                'eyebrow' => $t('Free quote · reply within 1 business day', 'ফ্রি কোটেশন · ১ কর্মদিবসে উত্তর'),
                'heading' => $t('Tell us what you need.', 'কী দরকার, আমাদের জানান।'),
                'subheading' => $t('Ads, a website, an app or custom software: share a few details and we send a written plan and a fixed price.', 'অ্যাড, ওয়েবসাইট, অ্যাপ বা কাস্টম সফটওয়্যার: কয়েকটা তথ্য দিন, আমরা লিখিত প্ল্যান আর নির্দিষ্ট দাম পাঠাব।'),
                'points' => $this->points([['A real person reads every message', 'প্রতিটি মেসেজ একজন মানুষ পড়েন'], ['Written scope and fixed price', 'লিখিত স্কোপ ও নির্দিষ্ট দাম'], ['No obligation, no spam', 'কোনো বাধ্যবাধকতা নেই, স্প্যাম নেই'], ['Prefer to talk? WhatsApp us', 'কথা বলতে চান? হোয়াটসঅ্যাপ করুন']]),
                'button_label' => $t('Send my request', 'আমার অনুরোধ পাঠান'), 'spacing' => 'loose',
            ]),
            $this->b('steps', ['heading' => $t('What happens next', 'এরপর কী হবে'), 'background' => 'surface', 'items' => [
                ['title' => $t('We read your brief', 'আপনার ব্রিফ পড়ি'), 'text' => $t('Within one business day, by phone or WhatsApp.', 'এক কর্মদিবসের মধ্যে, ফোন বা হোয়াটসঅ্যাপে।')],
                ['title' => $t('Short call', 'ছোট একটা কল'), 'text' => $t('15–30 minutes to understand the goal and budget.', '১৫–৩০ মিনিটে লক্ষ্য আর বাজেট বোঝা।')],
                ['title' => $t('Written quote', 'লিখিত কোটেশন'), 'text' => $t('Scope, timeline and a fixed price in writing.', 'স্কোপ, সময় আর নির্দিষ্ট দাম লিখিতভাবে।')],
                ['title' => $t('Start', 'কাজ শুরু'), 'text' => $t('Pay the first milestone online and we begin.', 'প্রথম কিস্তি অনলাইনে দিলেই কাজ শুরু।')],
            ]]),
        ], ['sort' => 7]);

        // ---------------------------------------------------------------- Cost calculator
        $type = fn ($en, $bn, $price, $pages) => ['label' => $t($en, $bn), 'price' => $price, 'pages' => $pages];
        $extra = fn ($en, $bn, $price) => ['label' => $t($en, $bn), 'price' => $price];
        $this->page('cost-calculator', $t('Website cost calculator', 'ওয়েবসাইট খরচ ক্যালকুলেটর'), [
            $this->b('estimator', [
                'eyebrow' => $t('Free estimate in 30 seconds', '৩০ সেকেন্ডে ফ্রি হিসাব'),
                'heading' => $t('How much will my website cost?', 'আমার ওয়েবসাইট বানাতে কত খরচ হবে?'),
                'subheading' => $t('Pick the type of project, the number of pages and the features you need. You see a price range right away, and we send a fixed quote after a short call.', 'প্রজেক্টের ধরন, পেজের সংখ্যা আর দরকারি ফিচার বাছুন। সাথে সাথে একটা দামের রেঞ্জ দেখবেন, ছোট একটা কলের পর আমরা নির্দিষ্ট কোটেশন পাঠাব।'),
                'types' => [
                    $type('Landing page', 'ল্যান্ডিং পেজ', 6000, 1),
                    $type('Portfolio / personal', 'পোর্টফোলিও / পার্সোনাল', 8000, 3),
                    $type('Business website', 'বিজনেস ওয়েবসাইট', 15000, 5),
                    $type('E-commerce store', 'ই-কমার্স স্টোর', 35000, 10),
                    $type('News portal / magazine', 'নিউজ পোর্টাল / ম্যাগাজিন', 30000, 10),
                    $type('Web application', 'ওয়েব অ্যাপ্লিকেশন', 80000, 10),
                ],
                'page_price' => 1500,
                'extras' => [
                    $extra('Bangla + English', 'বাংলা + ইংরেজি', 5000),
                    $extra('Online payment (bKash, Nagad, card)', 'অনলাইন পেমেন্ট (বিকাশ, নগদ, কার্ড)', 8000),
                    $extra('Courier integration (Pathao, Steadfast)', 'কুরিয়ার ইন্টিগ্রেশন (পাঠাও, স্টেডফাস্ট)', 6000),
                    $extra('SEO setup', 'এসইও সেটআপ', 5000),
                    $extra('Logo and brand design', 'লোগো ও ব্র্যান্ড ডিজাইন', 4000),
                    $extra('Admin panel / CRM', 'অ্যাডমিন প্যানেল / সিআরএম', 15000),
                    $extra('Blog', 'ব্লগ', 3000),
                    $extra('Live chat / WhatsApp', 'লাইভ চ্যাট / হোয়াটসঅ্যাপ', 1500),
                ],
                'spread' => 15, 'spacing' => 'loose',
            ]),
            $this->b('faq', ['heading' => $t('Billing questions', 'বিলিং প্রশ্ন'), 'group' => 'billing', 'background' => 'surface']),
        ], ['sort' => 8]);

        // ---------------------------------------------------------------- Legal
        $legal = [
            ['privacy-policy', $t('Privacy Policy', 'গোপনীয়তা নীতি'),
                '<p><em>Last updated: '.now()->format('j F Y').'</em></p><h2>What we collect</h2><p>When you contact us or buy from us we collect your name, email, phone number and company, plus the details of your order. We also use cookies and advertising pixels (Meta, Google, TikTok) to measure our ads.</p><h2>How we use it</h2><p>To reply to you, deliver products and licenses, send invoices and improve our marketing. We do not sell your data.</p><h2>Payments</h2><p>Card and mobile banking payments are processed by EPS. We never see or store your card number.</p><h2>Your choices</h2><p>You can ask us to correct or delete your data at any time by emailing us.</p>',
                '<p><em>সর্বশেষ আপডেট: '.now()->format('j F Y').'</em></p><h2>আমরা যা সংগ্রহ করি</h2><p>যোগাযোগ বা কেনাকাটার সময় আপনার নাম, ইমেইল, ফোন নম্বর, প্রতিষ্ঠানের নাম আর অর্ডারের বিবরণ সংগ্রহ করি। আমাদের বিজ্ঞাপনের ফলাফল মাপতে কুকি ও অ্যাড পিক্সেল (মেটা, গুগল, টিকটক) ব্যবহার করি।</p><h2>যেভাবে ব্যবহার করি</h2><p>আপনাকে উত্তর দিতে, প্রোডাক্ট ও লাইসেন্স পৌঁছে দিতে, ইনভয়েস পাঠাতে আর আমাদের মার্কেটিং উন্নত করতে। আমরা আপনার তথ্য বিক্রি করি না।</p><h2>পেমেন্ট</h2><p>কার্ড ও মোবাইল ব্যাংকিং পেমেন্ট প্রসেস করে EPS। আমরা আপনার কার্ড নম্বর দেখি না, সংরক্ষণও করি না।</p><h2>আপনার অধিকার</h2><p>ইমেইল করে যেকোনো সময় আপনার তথ্য সংশোধন বা মুছে ফেলার অনুরোধ করতে পারেন।</p>'],
            ['terms', $t('Terms of Service', 'শর্তাবলি'),
                '<p><em>Last updated: '.now()->format('j F Y').'</em></p><h2>Services</h2><p>Scope, price and timeline for services are set out in a written quote. Work starts after the agreed advance payment.</p><h2>Software licenses</h2><p>A license lets you use the software on the number of devices or installations in your plan, for the period you paid for. Licenses may not be resold or shared.</p><h2>Ad spend</h2><p>Advertising budgets are paid by you directly to the ad platforms and are not part of our fees.</p><h2>Liability</h2><p>We are not liable for indirect losses. Our total liability is limited to the fees you paid in the previous three months.</p>',
                '<p><em>সর্বশেষ আপডেট: '.now()->format('j F Y').'</em></p><h2>সার্ভিস</h2><p>সার্ভিসের স্কোপ, দাম আর সময়সীমা লিখিত কোটেশনে উল্লেখ থাকে। নির্ধারিত অগ্রিম পরিশোধের পর কাজ শুরু হয়।</p><h2>সফটওয়্যার লাইসেন্স</h2><p>লাইসেন্স দিয়ে আপনি প্ল্যানে উল্লেখিত সংখ্যক ডিভাইস বা ইনস্টলেশনে, যত সময়ের জন্য পরিশোধ করেছেন তত সময় সফটওয়্যার ব্যবহার করতে পারবেন। লাইসেন্স পুনরায় বিক্রি বা শেয়ার করা যাবে না।</p><h2>অ্যাড খরচ</h2><p>বিজ্ঞাপনের বাজেট আপনি সরাসরি অ্যাড প্ল্যাটফর্মকে পরিশোধ করবেন; এটা আমাদের ফি-র অংশ নয়।</p><h2>দায়বদ্ধতা</h2><p>পরোক্ষ ক্ষতির জন্য আমরা দায়ী নই। আমাদের সর্বোচ্চ দায় আগের তিন মাসে পরিশোধিত ফি পর্যন্ত সীমিত।</p>'],
            ['refund-policy', $t('Refund Policy', 'রিফান্ড নীতি'),
                '<p><em>Last updated: '.now()->format('j F Y').'</em></p><h2>Software</h2><p>If a product does not work as described, contact us within 7 days of purchase. If we cannot fix it, we refund the payment and deactivate the license.</p><h2>Services</h2><p>Advance payments for work already started are not refundable. Monthly marketing packages can be cancelled before the next billing date.</p><h2>How refunds are paid</h2><p>Refunds go back through the original payment method within 7–10 working days.</p>',
                '<p><em>সর্বশেষ আপডেট: '.now()->format('j F Y').'</em></p><h2>সফটওয়্যার</h2><p>প্রোডাক্ট বর্ণনা অনুযায়ী কাজ না করলে কেনার ৭ দিনের মধ্যে যোগাযোগ করুন। আমরা ঠিক করতে না পারলে টাকা ফেরত দিয়ে লাইসেন্স বন্ধ করে দেব।</p><h2>সার্ভিস</h2><p>যে কাজ শুরু হয়ে গেছে তার অগ্রিম ফেরতযোগ্য নয়। মাসিক মার্কেটিং প্যাকেজ পরের বিলিং তারিখের আগে বাতিল করা যায়।</p><h2>যেভাবে টাকা ফেরত দেওয়া হয়</h2><p>৭–১০ কর্মদিবসের মধ্যে যে পদ্ধতিতে পরিশোধ করেছিলেন সেই পদ্ধতিতেই টাকা ফেরত যায়।</p>'],
        ];
        foreach ($legal as $i => [$slug, $title, $en, $bn]) {
            $this->page($slug, $title, [
                $this->b('rich_text', ['heading' => $title, 'content' => $t($en, $bn), 'spacing' => 'loose']),
            ], ['sort' => 30 + $i]);
        }
    }
}
