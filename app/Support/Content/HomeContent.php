<?php

namespace App\Support\Content;

/**
 * The homepage, as written for launch (ajl, 2026-11-30: final copy, Bangla + English).
 * Order is built for a first visit: what we do and where to click (hero), then each
 * offer, then why to trust us, how it works, answers, and one clear next step.
 * Everything stays editable in Admin → Pages → Home.
 */
class HomeContent
{
    private static function t(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    private static function b(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    public static function blocks(): array
    {
        $t = fn (string $en, string $bn) => self::t($en, $bn);

        return [
            self::b('hero', [
                'style' => 'home',
                'eyebrow' => $t('Marketing & software company · Mymensingh, Bangladesh', 'মার্কেটিং ও সফটওয়্যার কোম্পানি · ময়মনসিংহ, বাংলাদেশ'),
                'badge_tag' => $t('New', 'নতুন'),
                'badge_label' => $t('Ready-made business software, now on subscription', 'রেডিমেড বিজনেস সফটওয়্যার, এখন সাবস্ক্রিপশনে'),
                'badge_url' => '/products',
                'heading' => $t("Ads, software and AI\nthat grow your sales.", "অ্যাড, সফটওয়্যার আর AI,\nযা আপনার বিক্রি বাড়ায়।"),
                'subheading' => $t(
                    'GeckoX runs your Meta, Google and TikTok ads, builds the website, app or software behind them, and automates the busywork with AI. One team, measured by your sales.',
                    'GeckoX আপনার মেটা, গুগল আর টিকটক অ্যাড চালায়, তার পেছনের ওয়েবসাইট, অ্যাপ বা সফটওয়্যার বানায়, আর AI দিয়ে রোজকার একঘেয়ে কাজ অটোমেট করে। এক টিম, যার মাপকাঠি আপনার বিক্রি।'
                ),
                'primary_label' => $t('Get a free quote', 'ফ্রি কোটেশন নিন'), 'primary_url' => '/get-a-quote',
                'secondary_label' => $t('Packages & prices', 'প্যাকেজ ও দাম'), 'secondary_url' => '/pricing',
                'points' => array_map(fn ($p) => ['text' => $t(...$p)], [
                    ['Government trade licence 2026-03445', 'সরকারি ট্রেড লাইসেন্স ২০২৬-০৩৪৪৫'],
                    ['Pay by bKash, Nagad, Rocket or card', 'বিকাশ, নগদ, রকেট বা কার্ডে পেমেন্ট'],
                    ['A reply within one business day', 'এক কর্মদিবসের মধ্যে উত্তর'],
                    ['Support in Bangla and English', 'বাংলা ও ইংরেজিতে সাপোর্ট'],
                ]),
                'stack_label' => $t('Platforms we work in', 'যেসব প্ল্যাটফর্মে কাজ করি'),
                'stack' => array_map(fn ($p) => ['text' => $t($p, $p)], [
                    'Meta Ads', 'Google Ads', 'TikTok Ads', 'Google Analytics 4', 'Search Console', 'Laravel', 'React',
                    'Flutter', 'WordPress', 'WooCommerce', 'WhatsApp Business', 'bKash', 'Nagad',
                ]),
            ]),

            self::b('bento', [
                'eyebrow' => $t('What we do', 'আমরা যা করি'),
                'heading' => $t('Everything your business runs on, from one team.', 'ব্যবসা চালাতে যা যা লাগে, এক টিমের কাছেই।'),
                'subheading' => $t(
                    'Hire one service or all of them. When you hire more than one, they work from one plan and one set of numbers.',
                    'একটা সার্ভিস নিন বা সবগুলো। একাধিক নিলে সবাই কাজ করে এক প্ল্যানে, এক হিসাবে।'
                ),
                'background' => 'dark',
                'items' => [
                    ['visual' => 'ads', 'span' => 7, 'url' => '/studio',
                        'label' => $t('Studio · Ads', 'স্টুডিও · অ্যাড'),
                        'title' => $t('Performance ads on Meta, Google and TikTok', 'মেটা, গুগল ও টিকটকে পারফরম্যান্স অ্যাড'),
                        'text' => $t('Tracking set up first, new creative tested every week, and budget moved to whatever brings orders.', 'আগে ট্র্যাকিং ঠিক করা, প্রতি সপ্তাহে নতুন ক্রিয়েটিভ টেস্ট, আর বাজেট যায় সেখানে, যেখান থেকে অর্ডার আসে।')],
                    ['visual' => 'web', 'span' => 5, 'url' => '/technology',
                        'label' => $t('Technology · Web', 'টেকনোলজি · ওয়েব'),
                        'title' => $t('Websites and online shops that load fast', 'দ্রুত লোড হওয়া ওয়েবসাইট ও অনলাইন শপ'),
                        'text' => $t('bKash, Nagad and card checkout, an admin panel you can run yourself, and pages built for search.', 'বিকাশ, নগদ আর কার্ডে চেকআউট, নিজে চালাতে পারবেন এমন অ্যাডমিন প্যানেল, আর সার্চের জন্য তৈরি পেজ।')],
                    ['visual' => 'code', 'span' => 5, 'url' => '/technology',
                        'label' => $t('Technology · Software', 'টেকনোলজি · সফটওয়্যার'),
                        'title' => $t('Custom software and apps', 'কাস্টম সফটওয়্যার ও অ্যাপ'),
                        'text' => $t('Inventory, POS, CRM or a mobile app, built around how your team already works. The full source code is yours.', 'ইনভেন্টরি, POS, CRM বা মোবাইল অ্যাপ, আপনার টিম যেভাবে কাজ করে সেভাবেই তৈরি। সম্পূর্ণ সোর্স কোড আপনার।')],
                    ['visual' => 'flow', 'span' => 7, 'url' => '/get-a-quote',
                        'label' => $t('AI automation', 'AI অটোমেশন'),
                        'title' => $t('AI that answers customers and takes orders', 'AI, যা ক্রেতার প্রশ্নের উত্তর দেয় আর অর্ডার নেয়'),
                        'text' => $t('It replies on WhatsApp and Messenger, saves each order and keeps buyers updated by SMS, so nobody has to sit by the phone all day.', 'হোয়াটসঅ্যাপ আর মেসেঞ্জারে উত্তর দেয়, প্রতিটি অর্ডার সেভ করে, আর SMS-এ ক্রেতাকে আপডেট রাখে। সারাদিন ফোন হাতে কাউকে বসে থাকতে হয় না।')],
                    ['visual' => 'seo', 'span' => 5, 'url' => '/studio',
                        'label' => $t('Studio · SEO', 'স্টুডিও · SEO'),
                        'title' => $t('Found on Google when buyers search', 'ক্রেতা খুঁজলেই গুগলে আপনি'),
                        'text' => $t('Keyword research, pages and articles written for real searches, and local SEO for your area.', 'কিওয়ার্ড রিসার্চ, আসল সার্চ ধরে লেখা পেজ ও আর্টিকেল, আর আপনার এলাকার লোকাল SEO।')],
                    ['visual' => 'products', 'span' => 7, 'url' => '/products',
                        'label' => $t('Products', 'প্রোডাক্ট'),
                        'title' => $t('Ready-made software, licensed in minutes', 'রেডিমেড সফটওয়্যার, মিনিটেই লাইসেন্স'),
                        'text' => $t('Pay online and your licence key arrives by email. Manage devices and invoices from your own account.', 'অনলাইনে পেমেন্ট করলেই লাইসেন্স কী ইমেইলে চলে আসে। ডিভাইস আর ইনভয়েস সামলান নিজের অ্যাকাউন্ট থেকে।')],
                ],
            ]),

            self::b('services', [
                'eyebrow' => $t('Services & prices', 'সার্ভিস ও দাম'),
                'heading' => $t('Clear starting prices, before you call.', 'কল করার আগেই জানুন শুরুর দাম।'),
                'subheading' => $t(
                    'Every service shows where its price starts. Your exact price is agreed in writing before work begins, and ad spend is always paid straight to the platform.',
                    'প্রতিটি সার্ভিসের শুরুর দাম দেওয়া আছে। আপনার সঠিক দাম কাজ শুরুর আগেই লিখিতভাবে ঠিক হয়, আর অ্যাডের খরচ সবসময় সরাসরি প্ল্যাটফর্মকে দেন।'
                ),
                'division' => 'all', 'style' => 'columns', 'limit' => 5, 'show_all_link' => true,
            ]),

            self::b('products', [
                'eyebrow' => $t('Products', 'প্রোডাক্ট'),
                'heading' => $t('Business software you can start using today.', 'আজই চালু করার মতো বিজনেস সফটওয়্যার।'),
                'subheading' => $t(
                    'Made for how businesses in Bangladesh really work: taka accounts, Bangla labels, local rules. Pay online and your licence key arrives by email straight away.',
                    'বাংলাদেশের ব্যবসা যেভাবে চলে সেভাবেই তৈরি: টাকায় হিসাব, বাংলা লেবেল, স্থানীয় নিয়ম। অনলাইনে পেমেন্ট করলেই লাইসেন্স কী সাথে সাথে ইমেইলে চলে আসে।'
                ),
                'type' => 'saas', 'limit' => 6, 'show_all_link' => true, 'background' => 'surface',
            ]),

            self::b('features', [
                'eyebrow' => $t('Our commitments', 'আমাদের প্রতিশ্রুতি'),
                'heading' => $t('Six promises we keep on every project.', 'প্রতিটি কাজে যে ছয়টি কথা আমরা রাখি।'),
                'background' => 'dark', 'columns' => 3,
                'items' => [
                    ['icon' => 'shield-check', 'title' => $t('Your accounts stay yours', 'আপনার অ্যাকাউন্ট আপনারই থাকে'),
                        'text' => $t('Ad accounts, pages, domains and hosting are registered in your name. We work through partner access you can remove at any time.', 'অ্যাড অ্যাকাউন্ট, পেজ, ডোমেইন আর হোস্টিং আপনার নামেই থাকে। আমরা কাজ করি পার্টনার অ্যাক্সেসে, যা আপনি যেকোনো সময় সরিয়ে দিতে পারেন।')],
                    ['icon' => 'code-bracket', 'title' => $t('You own the code', 'কোডের মালিক আপনি'),
                        'text' => $t('Custom work is handed over with the full source code and admin access. Nothing is held back.', 'কাস্টম কাজ হস্তান্তরের সময় সম্পূর্ণ সোর্স কোড আর অ্যাডমিন অ্যাক্সেস পাবেন। কিছুই আটকে রাখা হয় না।')],
                    ['icon' => 'document-text', 'title' => $t('A fixed price before we start', 'কাজের আগেই নির্দিষ্ট দাম'),
                        'text' => $t('Scope, timeline and price are agreed in writing. Anything extra is quoted first, never added to the bill later.', 'কাজের পরিধি, সময় আর দাম আগে লিখিতভাবে ঠিক হয়। বাড়তি কিছু লাগলে আগে কোটেশন, পরে বিলে যোগ করা হয় না।')],
                    ['icon' => 'chart-bar', 'title' => $t('Reports you can check', 'যাচাই করার মতো রিপোর্ট'),
                        'text' => $t('Weekly numbers in plain language, from the same dashboards you can open yourself.', 'সহজ ভাষায় সাপ্তাহিক রিপোর্ট, সেই একই ড্যাশবোর্ড থেকে, যা আপনি নিজেও খুলে দেখতে পারেন।')],
                    ['icon' => 'chat-bubble-left-right', 'title' => $t('A real person replies', 'উত্তর দেন একজন মানুষ'),
                        'text' => $t('Phone, WhatsApp or email, answered within one business day by someone who knows your project.', 'ফোন, হোয়াটসঅ্যাপ বা ইমেইল, এক কর্মদিবসের মধ্যে উত্তর দেন এমন একজন, যিনি আপনার কাজটা জানেন।')],
                    ['icon' => 'credit-card', 'title' => $t('Pay the way you prefer', 'যেভাবে সুবিধা, সেভাবে পেমেন্ট'),
                        'text' => $t('bKash, Nagad, Rocket or bank card, with a proper invoice for every payment.', 'বিকাশ, নগদ, রকেট বা ব্যাংক কার্ড, আর প্রতিটি পেমেন্টের সঠিক ইনভয়েস।')],
                ],
            ]),

            self::b('steps', [
                'eyebrow' => $t('How we work', 'কাজের ধারা'),
                'heading' => $t('From first call to results, in four steps.', 'প্রথম কল থেকে ফলাফল, চার ধাপে।'),
                'subheading' => $t('The same process whether you hire Studio, Technology or both.', 'স্টুডিও, টেকনোলজি বা দুটোই নিন, প্রক্রিয়া একই।'),
                'items' => [
                    ['title' => $t('A 30-minute call', '৩০ মিনিটের কল'),
                        'text' => $t('We learn your product, customers, numbers and deadline. If we are not the right fit, we will tell you.', 'আপনার প্রোডাক্ট, ক্রেতা, সংখ্যা আর সময়সীমা বুঝে নিই। আমরা উপযুক্ত না হলে সেটাও সরাসরি বলি।'),
                        'meta' => $t('Day 1', 'দিন ১')],
                    ['title' => $t('Written plan and fixed quote', 'লিখিত প্ল্যান ও নির্দিষ্ট কোটেশন'),
                        'text' => $t('What we will do, by when, for how much, and how we will measure success.', 'কী করব, কবে নাগাদ, কত খরচে, আর সফলতা কীভাবে মাপব।'),
                        'meta' => $t('Day 2–3', 'দিন ২–৩')],
                    ['title' => $t('Build and launch', 'তৈরি ও চালু'),
                        'text' => $t('Weekly demos for software, weekly reports for campaigns. You see progress, not promises.', 'সফটওয়্যারে সাপ্তাহিক ডেমো, ক্যাম্পেইনে সাপ্তাহিক রিপোর্ট। প্রতিশ্রুতি নয়, অগ্রগতি দেখবেন।'),
                        'meta' => $t('Week 1 onwards', 'সপ্তাহ ১ থেকে')],
                    ['title' => $t('Measure and improve', 'মাপা ও উন্নতি'),
                        'text' => $t('We track sales, leads and cost per order, then adjust every month.', 'বিক্রি, লিড আর প্রতি অর্ডারের খরচ মাপি, তারপর প্রতি মাসে ঠিকঠাক করি।'),
                        'meta' => $t('Every month', 'প্রতি মাসে')],
                ],
                'button_label' => $t('Book a free call', 'ফ্রি কল বুক করুন'), 'button_url' => '/contact',
            ]),

            self::b('projects', ['eyebrow' => $t('Work', 'কাজ'), 'heading' => $t('Selected work', 'বাছাই করা কাজ'), 'division' => 'all', 'limit' => 4, 'background' => 'surface']),
            self::b('testimonials', ['eyebrow' => $t('Clients', 'ক্লায়েন্ট'), 'heading' => $t('What clients say', 'ক্লায়েন্টরা যা বলেন')]),

            self::b('faq', [
                'eyebrow' => $t('Questions', 'প্রশ্নোত্তর'),
                'heading' => $t('Before you get in touch', 'যোগাযোগের আগে যা জানতে চান'),
                'subheading' => $t('Still unsure? Call or WhatsApp us; a real person will answer.', 'আরও কিছু জানার থাকলে ফোন বা হোয়াটসঅ্যাপ করুন, একজন মানুষই উত্তর দেবেন।'),
                'items' => [
                    ['question' => $t('What is the difference between GeckoX Studio and GeckoX Technology?', 'GeckoX স্টুডিও আর GeckoX টেকনোলজির পার্থক্য কী?'),
                        'answer' => $t('Studio handles marketing: ads on Meta, Google and TikTok, content and SEO. Technology builds websites, apps and software, and sells our ready-made products. Hire one or both; with both, the two teams work from the same plan.',
                            'স্টুডিও দেখে মার্কেটিং: মেটা, গুগল ও টিকটক অ্যাড, কনটেন্ট আর SEO। টেকনোলজি তৈরি করে ওয়েবসাইট, অ্যাপ আর সফটওয়্যার, আর বিক্রি করে আমাদের রেডিমেড প্রোডাক্ট। একটি বা দুটোই নিতে পারেন; দুটো নিলে দুই টিম একই প্ল্যানে কাজ করে।')],
                    ['question' => $t('How much does a website or campaign cost?', 'ওয়েবসাইট বা ক্যাম্পেইনের খরচ কত?'),
                        'answer' => $t('Every service page shows a starting price, and packages can be paid for online. For custom work you get a fixed written quote after a free call, before anything starts.',
                            'প্রতিটি সার্ভিস পেজে শুরুর দাম দেওয়া আছে, আর প্যাকেজগুলোর পেমেন্ট অনলাইনেই করা যায়। কাস্টম কাজের জন্য ফ্রি কলের পর, কাজ শুরুর আগেই লিখিত নির্দিষ্ট কোটেশন পাবেন।')],
                    ['question' => $t('Is ad spend included in Studio packages?', 'স্টুডিও প্যাকেজে কি অ্যাডের খরচ ধরা আছে?'),
                        'answer' => $t('No. You pay Meta, Google or TikTok directly from your own ad account, so every taka of ad spend is visible to you. Our fee covers the work.',
                            'না। নিজের অ্যাড অ্যাকাউন্ট থেকে সরাসরি মেটা, গুগল বা টিকটককে পরিশোধ করেন, তাই অ্যাডের প্রতিটি টাকার হিসাব আপনার সামনেই থাকে। আমাদের ফি শুধু কাজের জন্য।')],
                    ['question' => $t('How do I get my software licence after paying?', 'পেমেন্টের পর সফটওয়্যারের লাইসেন্স কীভাবে পাব?'),
                        'answer' => $t('Your licence key is emailed the moment payment clears and also appears in your GeckoX account, where you can download invoices and manage your devices.',
                            'পেমেন্ট হওয়ার সাথে সাথে লাইসেন্স কী ইমেইলে চলে যায়, আর আপনার GeckoX অ্যাকাউন্টেও দেখা যায়। সেখান থেকে ইনভয়েস ডাউনলোড আর ডিভাইস ম্যানেজ করতে পারবেন।')],
                    ['question' => $t('Do you work with businesses outside Mymensingh?', 'ময়মনসিংহের বাইরের ব্যবসার সাথে কাজ করেন?'),
                        'answer' => $t('Yes. Our office is in Mymensingh, and we work with clients across Bangladesh and abroad over phone, WhatsApp and video calls. You are welcome to visit us in person.',
                            'হ্যাঁ। আমাদের অফিস ময়মনসিংহে, আর ফোন, হোয়াটসঅ্যাপ ও ভিডিও কলে সারা দেশের ও দেশের বাইরের ক্লায়েন্টদের সাথে কাজ করি। চাইলে অফিসে এসেও দেখা করতে পারেন।')],
                    ['question' => $t('What do you need from me to get started?', 'শুরু করতে আমার কাছ থেকে কী লাগবে?'),
                        'answer' => $t('A short brief: what you sell, who buys it and what you want to achieve. For ads, partner access to your Business Manager; for a website, your logo, content and domain if you have them. We help with anything missing.',
                            'ছোট একটা ধারণা: কী বিক্রি করেন, কারা কেনে, আর কী অর্জন করতে চান। অ্যাডের জন্য বিজনেস ম্যানেজারে পার্টনার অ্যাক্সেস; ওয়েবসাইটের জন্য লোগো, কনটেন্ট আর ডোমেইন থাকলে সেটা। যা নেই, তাতে আমরা সাহায্য করি।')],
                ],
            ]),

            self::b('posts', ['eyebrow' => $t('Insights', 'লেখা ও গাইড'), 'heading' => $t('Notes on ads, websites and software', 'অ্যাড, ওয়েবসাইট আর সফটওয়্যার নিয়ে আমাদের লেখা'), 'limit' => 3]),

            // No closing banner here: the footer opens with the call to action.
        ];
    }

    public static function seo(): array
    {
        return [
            'title' => self::t('GeckoX · Digital marketing & software company in Bangladesh', 'GeckoX · বাংলাদেশের ডিজিটাল মার্কেটিং ও সফটওয়্যার কোম্পানি'),
            'description' => self::t(
                'GeckoX runs Meta, Google and TikTok ads, builds websites, apps and business software, and sets up AI automation for companies across Bangladesh. Based in Mymensingh. Free quote in one business day.',
                'GeckoX মেটা, গুগল ও টিকটক অ্যাড চালায়, ওয়েবসাইট, অ্যাপ ও বিজনেস সফটওয়্যার তৈরি করে, আর সারা বাংলাদেশের ব্যবসার জন্য AI অটোমেশন সেট আপ করে। অফিস ময়মনসিংহে। এক কর্মদিবসে ফ্রি কোটেশন।'
            ),
        ];
    }
}
