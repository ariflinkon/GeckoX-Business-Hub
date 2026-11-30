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
                'heading' => $t("Ads that bring buyers.\nSoftware that runs the business.", "অ্যাডে আসে ক্রেতা।\nসফটওয়্যারে চলে ব্যবসা।"),
                'subheading' => $t(
                    'GeckoX runs your Meta, Google and TikTok ads and builds the website, app or software behind them, including automation that answers customers for you. One team, measured by your sales.',
                    'GeckoX আপনার মেটা, গুগল আর টিকটক অ্যাড চালায়, আর তার পেছনের ওয়েবসাইট, অ্যাপ বা সফটওয়্যার বানায়, ক্রেতার প্রশ্নের উত্তর নিজে থেকে দেওয়ার অটোমেশনসহ। এক টিম, যার মাপকাঠি আপনার বিক্রি।'
                ),
                'primary_label' => $t('Get a free quote', 'ফ্রি কোটেশন নিন'), 'primary_url' => '/get-a-quote',
                'secondary_label' => $t('Packages & prices', 'প্যাকেজ ও দাম'), 'secondary_url' => '/pricing',
                'points' => array_map(fn ($p) => ['text' => $t(...$p)], [
                    ['Government trade licence 2026-03445', 'সরকারি ট্রেড লাইসেন্স ২০২৬-০৩৪৪৫'],
                    ['Pay by bKash, Nagad, Rocket or card', 'বিকাশ, নগদ, রকেট বা কার্ডে পেমেন্ট'],
                    ['A reply within one business day', 'এক কর্মদিবসের মধ্যে উত্তর'],
                    ['Support in Bangla and English', 'বাংলা ও ইংরেজিতে সাপোর্ট'],
                ]),
            ]),

            // Client logos: Admin → Clients. Hidden until at least one is added.
            self::b('logos', ['heading' => $t('Businesses we work with', 'যাদের সাথে কাজ করি')]),

            self::b('services', [
                'eyebrow' => $t('Services & prices', 'সার্ভিস ও দাম'),
                'heading' => $t('Clear starting prices, before you call.', 'কল করার আগেই জানুন শুরুর দাম।'),
                'subheading' => $t(
                    'Every service shows where its price starts. Your exact price is agreed in writing before work begins, and ad spend is always paid straight to the platform.',
                    'প্রতিটি সার্ভিসের শুরুর দাম দেওয়া আছে। আপনার সঠিক দাম কাজ শুরুর আগেই লিখিতভাবে ঠিক হয়, আর অ্যাডের খরচ সবসময় সরাসরি প্ল্যাটফর্মকে দেন।'
                ),
                'division' => 'all', 'style' => 'columns', 'limit' => 5, 'show_all_link' => true,
            ]),

            // Portfolio: Admin → Projects. The full list is on /work.
            self::b('projects', [
                'eyebrow' => $t('Our work', 'আমাদের কাজ'),
                'heading' => $t('Recent work for real businesses.', 'বাস্তব ব্যবসার জন্য আমাদের সাম্প্রতিক কাজ।'),
                'subheading' => $t('Campaigns, websites and software we have delivered, and what they achieved.', 'যেসব ক্যাম্পেইন, ওয়েবসাইট আর সফটওয়্যার আমরা ডেলিভার করেছি, আর তাতে যা ফল এসেছে।'),
                'division' => 'all', 'limit' => 3, 'background' => 'surface',
            ]),

            self::b('products', [
                'eyebrow' => $t('Products', 'প্রোডাক্ট'),
                'heading' => $t('Business software you can start using today.', 'আজই চালু করার মতো বিজনেস সফটওয়্যার।'),
                'subheading' => $t(
                    'Made for how businesses in Bangladesh really work: taka accounts, Bangla labels, local rules. Pay online and your licence key arrives by email straight away.',
                    'বাংলাদেশের ব্যবসা যেভাবে চলে সেভাবেই তৈরি: টাকায় হিসাব, বাংলা লেবেল, স্থানীয় নিয়ম। অনলাইনে পেমেন্ট করলেই লাইসেন্স কী সাথে সাথে ইমেইলে চলে আসে।'
                ),
                'type' => 'saas', 'limit' => 3, 'show_all_link' => true,
            ]),

            self::b('features', [
                'eyebrow' => $t('Our commitments', 'আমাদের প্রতিশ্রুতি'),
                'heading' => $t('Six promises we keep on every project.', 'প্রতিটি কাজে যে ছয়টি কথা আমরা রাখি।'),
                'columns' => 3, 'background' => 'surface',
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

            // Testimonials: Admin → Testimonials. Shown as a band in the brand colour.
            self::b('testimonials', ['eyebrow' => $t('Clients', 'ক্লায়েন্টদের কথা'), 'heading' => $t('In our clients’ words.', 'ক্লায়েন্টরা যা বলেন।')]),

            // No closing banner here: the footer opens with the call to action.
        ];
    }

    /** The four-step process, shared by the Studio and Technology pages. */
    public static function process(): array
    {
        $t = fn (string $en, string $bn) => self::t($en, $bn);

        return self::b('steps', [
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
        ]);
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
