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

    /** @var list<string>|null when set, only these pages are written (used by content migrations) */
    protected ?array $only = null;

    public function only(array $slugs): static
    {
        $this->only = $slugs;

        return $this;
    }

    protected function page(string $slug, array $title, array $blocks, array $extra = []): void
    {
        if ($this->only !== null && ! in_array($slug, $this->only, true)) {
            return;
        }
        Page::updateOrCreate(['slug' => $slug], array_merge(['title' => $title, 'blocks' => $blocks, 'status' => 'published'], $extra));
    }

    public function run(): void
    {
        $t = fn ($en, $bn) => $this->t($en, $bn);
        $packages = Product::where('slug', 'meta-ads-management')->value('id');

        // The same four steps as the homepage, so every page tells one story.
        $process = collect(\App\Support\Content\HomeContent::blocks())->firstWhere('type', 'steps');
        $process['data']['background'] = 'surface';

        // ---------------------------------------------------------------- Home
        $this->page('home', $t('Home', 'হোম'), \App\Support\Content\HomeContent::blocks(), [
            'is_home' => true, 'sort' => 0, 'seo' => ['description' => \App\Support\Content\HomeContent::seo()['description']],
        ]);

        // ---------------------------------------------------------------- Studio
        $this->page('studio', $t('GeckoX Studio', 'GeckoX স্টুডিও'), [
            $this->b('hero', [
                'style' => 'division', 'division' => 'studio',
                'heading' => $t("Ads that are judged\nby sales.", "যে অ্যাডের বিচার হয়\nবিক্রি দিয়ে।"),
                'subheading' => $t('GeckoX Studio plans, runs and reports on Meta, Google and TikTok campaigns for businesses that sell online, with the content and tracking that make them pay off.', 'GeckoX স্টুডিও অনলাইনে বিক্রি করা ব্যবসার জন্য মেটা, গুগল আর টিকটক ক্যাম্পেইন প্ল্যান করে, চালায় আর রিপোর্ট দেয়, সাথে দেয় সেই কনটেন্ট আর ট্র্যাকিং, যাতে খরচের টাকা ফেরত আসে।'),
                'primary_label' => $t('Get a free ad account audit', 'ফ্রি অ্যাড অ্যাকাউন্ট অডিট নিন'), 'primary_url' => '/free-marketing-audit',
                'secondary_label' => $t('Packages & prices', 'প্যাকেজ ও দাম'), 'secondary_url' => '/studio/pricing',
                'points' => $this->points([['Pixel and Conversions API on every account', 'প্রতিটি অ্যাকাউন্টে পিক্সেল ও কনভার্সন API'], ['Weekly reports in plain language', 'সহজ ভাষায় সাপ্তাহিক রিপোর্ট'], ['Month to month, no lock-in', 'মাসভিত্তিক, কোনো বাধ্যতামূলক চুক্তি নেই'], ['Ad accounts stay in your name', 'অ্যাড অ্যাকাউন্ট আপনার নামেই থাকে']]),
            ]),
            $this->b('services', ['eyebrow' => $t('Services', 'সার্ভিস'), 'heading' => $t('Everything Studio does', 'স্টুডিও যা যা করে'), 'subheading' => $t('Hire one service or combine them. Each page shows what is included and what it costs.', 'একটা সার্ভিস নিন বা কয়েকটা মিলিয়ে নিন। প্রতিটি পেজে কী কী থাকছে আর খরচ কত, দুটোই লেখা আছে।'), 'division' => 'studio', 'style' => 'grid', 'limit' => 12]),
            $this->b('features', [
                'eyebrow' => $t('Why Studio', 'কেন স্টুডিও'), 'heading' => $t('The groundwork most agencies skip.', 'যে ভিত্তির কাজ অনেক এজেন্সি এড়িয়ে যায়।'), 'background' => 'dark', 'columns' => 3,
                'items' => [
                    ['icon' => 'cursor-arrow-rays', 'title' => $t('Tracking before spending', 'খরচের আগে ট্র্যাকিং'), 'text' => $t('We fix the pixel, events and attribution before a single taka of your budget goes out.', 'আপনার বাজেটের একটি টাকাও খরচের আগে পিক্সেল, ইভেন্ট আর অ্যাট্রিবিউশন ঠিক করি।')],
                    ['icon' => 'beaker', 'title' => $t('New creative every week', 'প্রতি সপ্তাহে নতুন ক্রিয়েটিভ'), 'text' => $t('Fresh angles are tested weekly. Winners get more budget; the rest are switched off.', 'প্রতি সপ্তাহে নতুন অ্যাঙ্গেল টেস্ট হয়। যেটা কাজ করে সেটা বেশি বাজেট পায়, বাকিগুলো বন্ধ হয়।')],
                    ['icon' => 'chart-bar', 'title' => $t('Numbers you can check', 'যাচাই করার মতো সংখ্যা'), 'text' => $t('You keep admin access to every account and see exactly the data we see.', 'প্রতিটি অ্যাকাউন্টে আপনার অ্যাডমিন অ্যাক্সেস থাকে, আমরা যা দেখি আপনিও হুবহু তা-ই দেখেন।')],
                    ['icon' => 'chat-bubble-left-right', 'title' => $t('Bangla copy that sounds human', 'মানুষের মতো শোনায় এমন বাংলা কপি'), 'text' => $t('Written by people who know how buyers in Bangladesh talk, from Dhaka to the districts.', 'যারা জানে বাংলাদেশের ক্রেতারা কীভাবে কথা বলে, ঢাকা থেকে জেলা শহর পর্যন্ত, তাদের লেখা।')],
                    ['icon' => 'globe-asia-australia', 'title' => $t('Local today, export when ready', 'আজ দেশে, প্রস্তুত হলে বিদেশে'), 'text' => $t('Campaigns for Bangladesh now, and for markets abroad when your business is ready.', 'এখন বাংলাদেশের জন্য ক্যাম্পেইন, আর ব্যবসা প্রস্তুত হলে বিদেশের বাজারের জন্যও।')],
                    ['icon' => 'code-bracket', 'title' => $t('Developers in the same team', 'একই টিমে ডেভেলপার'), 'text' => $t('Landing pages and checkout fixes take days, not weeks, because GeckoX Technology sits next door.', 'GeckoX টেকনোলজি একই টিমে, তাই ল্যান্ডিং পেজ বা চেকআউটের সমস্যা মেটে দিনে, সপ্তাহে নয়।')],
                ],
            ]),
            $this->b('pricing', ['eyebrow' => $t('Packages', 'প্যাকেজ'), 'heading' => $t('Studio packages', 'স্টুডিও প্যাকেজ'), 'subheading' => $t('Fixed monthly fees, paid online. Ad spend goes directly to the platform from your own account.', 'নির্দিষ্ট মাসিক ফি, অনলাইনে পেমেন্ট। অ্যাডের খরচ আপনার নিজের অ্যাকাউন্ট থেকে সরাসরি প্ল্যাটফর্মে যায়।'), 'division' => 'studio']),
            $process,
            $this->b('projects', ['eyebrow' => $t('Work', 'কাজ'), 'heading' => $t('Studio work', 'স্টুডিওর কাজ'), 'division' => 'studio', 'limit' => 4]),
            $this->b('testimonials', ['heading' => $t('What clients say', 'ক্লায়েন্টরা যা বলেন'), 'division' => 'studio']),
            $this->b('faq', ['eyebrow' => $t('Questions', 'প্রশ্নোত্তর'), 'heading' => $t('Studio questions', 'স্টুডিও নিয়ে প্রশ্ন'), 'group' => 'studio', 'items' => [
                ['question' => $t('Is ad spend included?', 'অ্যাডের খরচ কি ধরা আছে?'), 'answer' => $t('No. You pay Meta, Google or TikTok directly from your own ad account, so every taka is visible to you. Our fee covers the work.', 'না। নিজের অ্যাড অ্যাকাউন্ট থেকে সরাসরি মেটা, গুগল বা টিকটককে পরিশোধ করেন, তাই প্রতিটি টাকার হিসাব আপনার সামনে থাকে। আমাদের ফি শুধু কাজের জন্য।')],
                ['question' => $t('Do you need access to my page?', 'আমার পেজের অ্যাক্সেস লাগবে?'), 'answer' => $t('Partner access through Meta Business Manager or Google Ads. You stay the owner and can remove us at any time.', 'মেটা বিজনেস ম্যানেজার বা গুগল অ্যাডসে পার্টনার অ্যাক্সেস। মালিকানা আপনারই থাকে, যেকোনো সময় আমাদের সরিয়ে দিতে পারেন।')],
                ['question' => $t('Is there a minimum contract?', 'ন্যূনতম চুক্তির মেয়াদ আছে?'), 'answer' => $t('No, packages run month to month. We suggest three months to judge results fairly, because the first weeks go into testing.', 'না, প্যাকেজ মাসভিত্তিক। ন্যায্যভাবে ফলাফল বিচারের জন্য তিন মাস রাখার পরামর্শ দিই, কারণ প্রথম কয়েক সপ্তাহ টেস্টিংয়ে যায়।')],
                ['question' => $t('How soon will I see results?', 'কত দিনে ফল দেখব?'), 'answer' => $t('Most accounts show a clear trend within two to four weeks, once tracking is fixed and the first creative tests are in.', 'ট্র্যাকিং ঠিক হয়ে প্রথম ক্রিয়েটিভ টেস্টগুলো চালু হলে বেশিরভাগ অ্যাকাউন্টে দুই থেকে চার সপ্তাহের মধ্যে পরিষ্কার একটা প্রবণতা দেখা যায়।')],
            ]]),
        ], ['sort' => 1]);

        // ---------------------------------------------------------------- Technology
        $this->page('technology', $t('GeckoX Technology', 'GeckoX টেকনোলজি'), [
            $this->b('hero', [
                'style' => 'division', 'division' => 'technology',
                'heading' => $t("Software that runs\nyour business.", "যে সফটওয়্যারে চলে\nআপনার ব্যবসা।"),
                'subheading' => $t('GeckoX Technology builds websites, online shops, apps and custom software, and makes ready-made business software for pharmacies, shops, cooperatives and factories.', 'GeckoX টেকনোলজি ওয়েবসাইট, অনলাইন শপ, অ্যাপ আর কাস্টম সফটওয়্যার তৈরি করে, আর ফার্মেসি, দোকান, সমবায় সমিতি ও কারখানার জন্য বানায় রেডিমেড বিজনেস সফটওয়্যার।'),
                'primary_label' => $t('Start a project', 'প্রজেক্ট শুরু করুন'), 'primary_url' => '/get-a-quote',
                'secondary_label' => $t('Packages & prices', 'প্যাকেজ ও দাম'), 'secondary_url' => '/technology/pricing',
                'points' => $this->points([['A fixed price, in writing', 'লিখিত নির্দিষ্ট দাম'], ['Weekly demos while we build', 'কাজ চলাকালীন সাপ্তাহিক ডেমো'], ['Full source code at handover', 'হস্তান্তরে সম্পূর্ণ সোর্স কোড'], ['Admin panel and training included', 'অ্যাডমিন প্যানেল ও ট্রেনিং সহ']]),
            ]),
            $this->b('services', ['eyebrow' => $t('Services', 'সার্ভিস'), 'heading' => $t('What we build', 'আমরা যা তৈরি করি'), 'subheading' => $t('Every project starts with a written scope and a fixed price. Prices shown are where each one starts.', 'প্রতিটি প্রজেক্ট শুরু হয় লিখিত স্কোপ আর নির্দিষ্ট দাম দিয়ে। দেখানো দামগুলো শুরুর দাম।'), 'division' => 'technology', 'style' => 'list', 'limit' => 20]),
            $this->b('products', ['eyebrow' => $t('Products', 'প্রোডাক্ট'), 'heading' => $t('Ready-made software', 'রেডিমেড সফটওয়্যার'), 'subheading' => $t('Subscribe online and start the same day. Your licence key arrives by email the moment you pay.', 'অনলাইনে সাবস্ক্রাইব করে সেদিনই শুরু করুন। পেমেন্টের সাথে সাথে লাইসেন্স কী ইমেইলে চলে আসে।'), 'type' => 'saas', 'limit' => 6, 'show_all_link' => true, 'background' => 'surface']),
            $this->b('features', [
                'eyebrow' => $t('How we build', 'যেভাবে তৈরি করি'), 'heading' => $t('Built for real users in Bangladesh.', 'বাংলাদেশের আসল ব্যবহারকারীদের কথা ভেবে তৈরি।'), 'columns' => 4,
                'items' => [
                    ['icon' => 'bolt', 'title' => $t('Fast on mobile data', 'মোবাইল ডেটাতেও দ্রুত'), 'text' => $t('Pages are built to load quickly on 4G and budget phones, where most of your buyers are.', 'পেজগুলো 4G আর সাধারণ ফোনেও দ্রুত খোলে, যেখানে আপনার বেশিরভাগ ক্রেতা থাকে।')],
                    ['icon' => 'language', 'title' => $t('Bangla done properly', 'সঠিক বাংলা'), 'text' => $t('Clean Bangla fonts, typing and search, side by side with English.', 'পরিষ্কার বাংলা ফন্ট, টাইপিং আর সার্চ, ইংরেজির পাশাপাশি।')],
                    ['icon' => 'cog-6-tooth', 'title' => $t('An admin panel you can use', 'সহজ অ্যাডমিন প্যানেল'), 'text' => $t('Change text, prices and products yourself after a short training session.', 'ছোট একটা ট্রেনিংয়ের পর লেখা, দাম আর প্রোডাক্ট নিজেই বদলাতে পারবেন।')],
                    ['icon' => 'wrench-screwdriver', 'title' => $t('Easy to maintain', 'রক্ষণাবেক্ষণে সহজ'), 'text' => $t('Well-known, documented tools, so any good developer can take over after us.', 'পরিচিত ও ডকুমেন্টেড টুল, যাতে আমাদের পরে যেকোনো দক্ষ ডেভেলপার কাজ ধরতে পারেন।')],
                ],
            ]),
            $process,
            $this->b('projects', ['eyebrow' => $t('Work', 'কাজ'), 'heading' => $t('Technology work', 'টেকনোলজির কাজ'), 'division' => 'technology', 'limit' => 4]),
            $this->b('faq', ['eyebrow' => $t('Questions', 'প্রশ্নোত্তর'), 'heading' => $t('Technology questions', 'টেকনোলজি নিয়ে প্রশ্ন'), 'group' => 'technology', 'items' => [
                ['question' => $t('How much does a website cost?', 'একটা ওয়েবসাইটের খরচ কত?'), 'answer' => $t('A landing page starts at ৳6,000, a business website at ৳15,000 and an online shop at ৳35,000. Custom software is quoted after a short scoping call, always as a fixed price in writing.', 'ল্যান্ডিং পেজ শুরু ৳৬,০০০ থেকে, বিজনেস ওয়েবসাইট ৳১৫,০০০ আর অনলাইন শপ ৳৩৫,০০০ থেকে। কাস্টম সফটওয়্যারের দাম ছোট একটা কলের পর জানাই, সবসময় লিখিত নির্দিষ্ট দামে।')],
                ['question' => $t('How long does it take?', 'কত দিন লাগে?'), 'answer' => $t('A landing page takes about a week and a business website two to four weeks. Larger systems are planned in milestones, with a demo at the end of each one.', 'ল্যান্ডিং পেজে মোটামুটি এক সপ্তাহ, বিজনেস ওয়েবসাইটে দুই থেকে চার সপ্তাহ। বড় সিস্টেম কয়েকটি ধাপে ভাগ করা হয়, প্রতিটি ধাপ শেষে ডেমো দেখানো হয়।')],
                ['question' => $t('Can I edit the site myself?', 'নিজে কি সাইট এডিট করতে পারব?'), 'answer' => $t('Yes. Every site comes with an admin panel and a short training session, so you can change text, images and prices yourself.', 'হ্যাঁ। প্রতিটি সাইটের সাথে অ্যাডমিন প্যানেল আর ছোট একটা ট্রেনিং থাকে, যাতে লেখা, ছবি আর দাম নিজেই বদলাতে পারেন।')],
                ['question' => $t('Do you provide hosting and a domain?', 'হোস্টিং আর ডোমেইন দেন?'), 'answer' => $t('We register them in your name and set everything up, or manage them for you on a maintenance plan.', 'আপনার নামেই রেজিস্টার করে সব সেটআপ করে দিই, অথবা মেইনটেন্যান্স প্ল্যানে আমরাই দেখাশোনা করি।')],
            ]]),
        ], ['sort' => 2]);

        // ---------------------------------------------------------------- Pricing
        $this->page('pricing', $t('Pricing', 'মূল্য তালিকা'), [
            $this->b('hero', ['style' => 'centered', 'eyebrow' => $t('Pricing', 'মূল্য তালিকা'), 'heading' => $t('Clear prices, in taka.', 'স্পষ্ট দাম, টাকায়।'), 'subheading' => $t('Packages can be bought and paid for online with bKash, Nagad, Rocket or card. Larger projects get a fixed quote in writing before any work starts.', 'প্যাকেজগুলো বিকাশ, নগদ, রকেট বা কার্ডে অনলাইনেই কেনা যায়। বড় প্রজেক্টে কাজ শুরুর আগেই লিখিত নির্দিষ্ট কোটেশন পাবেন।'), 'primary_label' => $t('Marketing packages', 'মার্কেটিং প্যাকেজ'), 'primary_url' => '#studio', 'secondary_label' => $t('Website packages', 'ওয়েবসাইট প্যাকেজ'), 'secondary_url' => '#technology']),
            $this->b('pricing', ['eyebrow' => $t('GeckoX Studio', 'GeckoX স্টুডিও'), 'heading' => $t('Marketing packages', 'মার্কেটিং প্যাকেজ'), 'subheading' => $t('Monthly, cancel any time. Ad spend is separate and paid directly to the platform.', 'মাসভিত্তিক, যেকোনো সময় বাতিল করা যায়। অ্যাডের খরচ আলাদা, সরাসরি প্ল্যাটফর্মকে দেবেন।'), 'division' => 'studio', 'anchor' => 'studio', 'spacing' => 'tight']),
            $this->b('pricing', ['eyebrow' => $t('GeckoX Technology', 'GeckoX টেকনোলজি'), 'heading' => $t('Website and design packages', 'ওয়েবসাইট ও ডিজাইন প্যাকেজ'), 'subheading' => $t('One-time prices. Apps, web applications and custom software are quoted after a short call.', 'এককালীন দাম। অ্যাপ, ওয়েব অ্যাপ্লিকেশন আর কাস্টম সফটওয়্যারের দাম ছোট একটা কলের পর জানাই।'), 'division' => 'technology', 'anchor' => 'technology', 'background' => 'surface']),
            $this->b('services', ['eyebrow' => $t('Custom work', 'কাস্টম কাজ'), 'heading' => $t('Quoted projects', 'কোটেশনভিত্তিক প্রজেক্ট'), 'subheading' => $t('These start at the prices shown. You get a fixed quote in writing before any work starts.', 'এগুলো দেখানো দাম থেকে শুরু। কাজ শুরুর আগেই লিখিত নির্দিষ্ট কোটেশন পাবেন।'), 'division' => 'technology', 'style' => 'grid', 'limit' => 20, 'quote_only' => true]),
            $this->b('products', ['eyebrow' => $t('Products', 'প্রোডাক্ট'), 'heading' => $t('Software products', 'সফটওয়্যার প্রোডাক্ট'), 'subheading' => $t('Monthly, yearly or lifetime licences, delivered by email the moment you pay.', 'মাসিক, বাৎসরিক বা আজীবন লাইসেন্স, পেমেন্টের সাথে সাথে ইমেইলে।'), 'type' => 'saas', 'limit' => 6, 'show_all_link' => true, 'background' => 'surface']),
            $this->b('faq', ['eyebrow' => $t('Billing', 'বিলিং'), 'heading' => $t('Billing questions', 'বিলিং নিয়ে প্রশ্ন'), 'group' => 'billing']),
        ], ['sort' => 3]);

        // ---------------------------------------------------------------- About
        $this->page('about', $t('About us', 'আমাদের সম্পর্কে'), [
            $this->b('hero', ['style' => 'split', 'eyebrow' => $t('About GeckoX', 'GeckoX সম্পর্কে'), 'heading' => $t("One team for marketing\nand software.", "মার্কেটিং আর সফটওয়্যারের\nএকটাই টিম।"), 'subheading' => $t('Businesses kept hiring one agency for ads and another for the website, and the two never talked. So we put both under one roof in Mymensingh, and built GeckoX around one question: did it bring in sales?', 'ব্যবসাগুলো অ্যাডের জন্য এক এজেন্সি আর ওয়েবসাইটের জন্য আরেক এজেন্সি নিত, আর দুই পক্ষ কখনো একে অপরের সাথে কথা বলত না। তাই ময়মনসিংহে দুটোকে এক ছাদের নিচে এনেছি, আর GeckoX গড়েছি একটা প্রশ্নকে ঘিরে: এতে বিক্রি বাড়ল কি?'), 'primary_label' => $t('Work with us', 'আমাদের সাথে কাজ করুন'), 'primary_url' => '/contact', 'secondary_label' => $t('Careers', 'ক্যারিয়ার'), 'secondary_url' => '/careers']),
            $this->b('media_text', [
                'eyebrow' => $t('What we believe', 'আমরা যা বিশ্বাস করি'), 'heading' => $t('Marketing and software are one job.', 'মার্কেটিং আর সফটওয়্যার একই কাজের দুটি অংশ।'),
                'body' => $t('<p>An ad is only as good as the page it lands on, and a website is only as useful as the people who visit it. When the same team owns both, problems are fixed in hours and nobody blames the other side.</p><p>We also build and sell our own software. Running real products, with real customers and renewals, keeps our client work honest: we deliver what we would use ourselves.</p>', '<p>একটা অ্যাড ততটাই ভালো, যতটা ভালো তার ল্যান্ডিং পেজ; আর একটা ওয়েবসাইট ততটাই কাজের, যত মানুষ সেখানে আসে। একই টিম দুটোর দায়িত্বে থাকলে সমস্যার সমাধান হয় ঘণ্টায়, কেউ অন্যকে দোষ দেয় না।</p><p>আমরা নিজেদের সফটওয়্যারও বানাই আর বিক্রি করি। সত্যিকারের গ্রাহক আর রিনিউয়ালসহ প্রোডাক্ট চালানো আমাদের ক্লায়েন্টের কাজকে সৎ রাখে: নিজেরা যা ব্যবহার করতাম, সেটাই দিই।</p>'),
                'points' => $this->points([['Plain language, no jargon', 'সহজ ভাষা, কোনো জটিল শব্দ নয়'], ['A fixed price before work starts', 'কাজ শুরুর আগেই নির্দিষ্ট দাম'], ['Your accounts and code stay yours', 'আপনার অ্যাকাউন্ট আর কোড আপনারই থাকে'], ['We use what we sell', 'যা বিক্রি করি, নিজেরাও তা ব্যবহার করি']]),
            ]),
            $this->b('features', [
                'eyebrow' => $t('Company facts', 'প্রতিষ্ঠানের তথ্য'), 'heading' => $t('A registered business you can visit.', 'নিবন্ধিত প্রতিষ্ঠান, চাইলে সরাসরি আসতে পারেন।'), 'columns' => 4, 'background' => 'surface',
                'items' => [
                    ['icon' => 'shield-check', 'title' => $t('Trade licence 2026-03445', 'ট্রেড লাইসেন্স ২০২৬-০৩৪৪৫'), 'text' => $t('Issued by Mymensingh City Corporation.', 'ময়মনসিংহ সিটি কর্পোরেশন থেকে ইস্যু করা।')],
                    ['icon' => 'map-pin', 'title' => $t('Office in Mymensingh', 'অফিস ময়মনসিংহে'), 'text' => $t('40/5 Gohalikandi, Mymensingh Sadar, Mymensingh.', '৪০/৫ গোহালিকান্দি, ময়মনসিংহ সদর, ময়মনসিংহ।')],
                    ['icon' => 'squares-2x2', 'title' => $t('Two divisions', 'দুটি বিভাগ'), 'text' => $t('GeckoX Studio for marketing, GeckoX Technology for websites and software.', 'মার্কেটিংয়ের জন্য GeckoX স্টুডিও, ওয়েবসাইট ও সফটওয়্যারের জন্য GeckoX টেকনোলজি।')],
                    ['icon' => 'language', 'title' => $t('Bangla and English', 'বাংলা ও ইংরেজি'), 'text' => $t('We write, report and support in both languages.', 'দুই ভাষাতেই লিখি, রিপোর্ট দিই আর সাপোর্ট করি।')],
                ],
            ]),
            $this->b('team', ['eyebrow' => $t('Team', 'টিম'), 'heading' => $t('The people you will work with', 'যাদের সাথে কাজ করবেন')]),
        ], ['sort' => 4]);

        // ---------------------------------------------------------------- Contact
        $this->page('contact', $t('Contact', 'যোগাযোগ'), [
            $this->b('contact', ['eyebrow' => $t('Contact', 'যোগাযোগ'), 'heading' => $t("Let's talk.", 'চলুন কথা বলি।'), 'subheading' => $t('Tell us a little about your business and what you need. A real person replies within one business day, usually much sooner.', 'আপনার ব্যবসা আর প্রয়োজন সম্পর্কে একটু জানান। এক কর্মদিবসের মধ্যে, সাধারণত অনেক আগেই, একজন মানুষ উত্তর দেবেন।'), 'spacing' => 'loose']),
            $this->b('faq', ['eyebrow' => $t('Questions', 'প্রশ্নোত্তর'), 'heading' => $t('Before you write', 'লেখার আগে'), 'group' => 'general', 'background' => 'surface']),
        ], ['sort' => 5]);

        // ---------------------------------------------------------------- FAQ
        $this->page('faq', $t('FAQ', 'প্রশ্নোত্তর'), [
            $this->b('hero', ['style' => 'centered', 'eyebrow' => $t('Help', 'সাহায্য'), 'heading' => $t('Answers to common questions', 'সাধারণ প্রশ্নের উত্তর'), 'subheading' => $t('Cannot find yours? Call or WhatsApp us and a real person will answer.', 'আপনার প্রশ্নটা খুঁজে পাচ্ছেন না? ফোন বা হোয়াটসঅ্যাপ করুন, একজন মানুষই উত্তর দেবেন।'), 'spacing' => 'tight']),
            $this->b('faq', ['eyebrow' => $t('General', 'সাধারণ'), 'heading' => $t('Working with GeckoX', 'GeckoX-এর সাথে কাজ'), 'group' => 'general']),
            $this->b('faq', ['eyebrow' => $t('Billing', 'বিলিং'), 'heading' => $t('Payments and licences', 'পেমেন্ট ও লাইসেন্স'), 'group' => 'billing', 'background' => 'surface']),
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
                $div === 'technology' ? $this->b('services', ['heading' => $t('Quoted projects', 'কোটেশনভিত্তিক প্রজেক্ট'), 'subheading' => $t('These start at the prices shown. You get a fixed quote in writing before any work starts.', 'এগুলো দেখানো দাম থেকে শুরু। কাজ শুরুর আগেই লিখিত নির্দিষ্ট কোটেশন পাবেন।'), 'division' => 'technology', 'style' => 'grid', 'limit' => 20, 'quote_only' => true, 'background' => 'surface']) : $this->b('faq', ['heading' => $t('Billing questions', 'বিলিং নিয়ে প্রশ্ন'), 'group' => 'billing', 'background' => 'surface']),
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
