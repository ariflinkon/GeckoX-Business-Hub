<?php

namespace App\Support\Content;

/**
 * The homepage, as written for launch (ajl, 2026-11-30: final copy, Bangla + English).
 * Order is built for a first visit (ajl, 2026-12-01, after BairesDev, Superside and Brain Station 23): what we do
 * (hero + facts), who we work with, prices, work, products on a deep-green band, an honest comparison, the process,
 * then clients' words and the footer's call to action on deep green.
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

    /** The hero's two slides, one per division (ajl, 2026-12-02: after Brain Station 23's moving first section). */
    public static function heroSlides(): array
    {
        $t = fn (string $en, string $bn) => self::t($en, $bn);
        $stat = fn (string $en, string $bn) => ['text' => $t($en, $bn)];

        return [
            [
                'division' => 'studio',
                'heading' => $t("Ads that bring buyers.\nMeasured by your sales.", "অ্যাডে আসে ক্রেতা।\nমাপকাঠি আপনার বিক্রি।"),
                'subheading' => $t(
                    'GeckoX Studio runs your Meta, Google and TikTok ads, with the Pixel and Conversions API set up properly from day one, and tells you every week what your money brought in.',
                    'GeckoX Studio আপনার মেটা, গুগল আর টিকটক অ্যাড চালায়। প্রথম দিন থেকেই পিক্সেল আর কনভার্সন API ঠিকভাবে সেটআপ থাকে, আর প্রতি সপ্তাহে জানায় আপনার টাকায় কী ফল এল।'
                ),
                'button_label' => $t('Studio services', 'স্টুডিওর সার্ভিস'), 'button_url' => '/studio',
                'stats' => [
                    $stat('3 ad platforms | Meta, Google and TikTok', '৩টি অ্যাড প্ল্যাটফর্ম | মেটা, গুগল আর টিকটক'),
                    $stat('Day one | Pixel and Conversions API in place', 'প্রথম দিনেই | পিক্সেল আর কনভার্সন API সেটআপ'),
                ],
            ],
            [
                'division' => 'technology',
                'heading' => $t("Software that runs\nthe business.", "সফটওয়্যারে চলে\nপুরো ব্যবসা।"),
                'subheading' => $t(
                    'GeckoX Technology builds websites, apps and business software, including automation that answers customers for you. Made for taka accounts, Bangla labels and how businesses here really work.',
                    'GeckoX Technology ওয়েবসাইট, অ্যাপ আর বিজনেস সফটওয়্যার বানায়, ক্রেতার প্রশ্নের উত্তর নিজে থেকে দেওয়ার অটোমেশনসহ। টাকায় হিসাব, বাংলা লেবেল আর এখানকার ব্যবসা যেভাবে চলে, সেভাবেই তৈরি।'
                ),
                'button_label' => $t('Technology services', 'টেকনোলজির সার্ভিস'), 'button_url' => '/technology',
                'stats' => [
                    $stat('One team | Website, app and software', 'এক টিম | ওয়েবসাইট, অ্যাপ আর সফটওয়্যার'),
                    $stat('Bangla & English | Support by phone and WhatsApp', 'বাংলা ও ইংরেজি | ফোন আর হোয়াটসঅ্যাপে সাপোর্ট'),
                ],
            ],
        ];
    }

    public static function blocks(): array
    {
        $t = fn (string $en, string $bn) => self::t($en, $bn);

        return [
            self::b('hero', [
                'style' => 'home',
                'slides' => self::heroSlides(),
                'heading' => $t("Ads that bring buyers.\nSoftware that runs the business.", "অ্যাডে আসে ক্রেতা।\nসফটওয়্যারে চলে ব্যবসা।"),
                'subheading' => $t(
                    'GeckoX runs your Meta, Google and TikTok ads and builds the website, app or software behind them, including automation that answers customers for you. One team, measured by your sales.',
                    'GeckoX আপনার মেটা, গুগল আর টিকটক অ্যাড চালায়, আর তার পেছনের ওয়েবসাইট, অ্যাপ বা সফটওয়্যার বানায়, ক্রেতার প্রশ্নের উত্তর নিজে থেকে দেওয়ার অটোমেশনসহ। এক টিম, যার মাপকাঠি আপনার বিক্রি।'
                ),
                'primary_label' => $t('Get a free quote', 'ফ্রি কোটেশন নিন'), 'primary_url' => '/get-a-quote',
                'secondary_label' => $t('Packages & prices', 'প্যাকেজ ও দাম'), 'secondary_url' => '/pricing',
                'points' => array_map(fn ($p) => ['text' => $t(...$p)], [
                    ['Trade licence no. 2026-03445', 'ট্রেড লাইসেন্স নং ২০২৬-০৩৪৪৫'],
                    ['Pay by bKash, Nagad, Rocket or card', 'বিকাশ, নগদ, রকেট বা কার্ডে পেমেন্ট'],
                    ['A reply within one business day', 'এক কর্মদিবসের মধ্যে উত্তর'],
                    ['Support in Bangla and English', 'বাংলা ও ইংরেজিতে সাপোর্ট'],
                ]),
            ]),

            // Client logos: Admin → Clients. Hidden until at least one is added.
            self::b('logos', ['heading' => $t("Businesses we work with,\nfrom local shops to growing brands", "যাদের সাথে কাজ করি,\nলোকাল দোকান থেকে বড় হতে থাকা ব্র্যান্ড")]),

            self::b('services', [
                'heading' => $t("Marketing and software,\nunder one roof.", "মার্কেটিং আর সফটওয়্যার,\nএক জায়গায়।"),
                'subheading' => $t(
                    'Every service shows where its price starts. Your exact price is agreed in writing before work begins, and ad spend is always paid straight to the platform.',
                    'প্রতিটি সার্ভিসের শুরুর দাম দেওয়া আছে। আপনার সঠিক দাম কাজ শুরুর আগেই লিখিতভাবে ঠিক হয়, আর অ্যাডের খরচ সবসময় সরাসরি প্ল্যাটফর্মকে দেন।'
                ),
                'division' => 'all', 'style' => 'capabilities', 'limit' => 6, 'show_all_link' => true,
            ]),

            self::b('products', [
                'eyebrow' => $t('Products', 'প্রোডাক্ট'),
                'heading' => $t('Business software you can start using today.', 'আজই চালু করার মতো বিজনেস সফটওয়্যার।'),
                'subheading' => $t(
                    'Made for how businesses in Bangladesh really work: taka accounts, Bangla labels, local rules. Pay online and your licence key arrives by email straight away.',
                    'বাংলাদেশের ব্যবসা যেভাবে চলে সেভাবেই তৈরি: টাকায় হিসাব, বাংলা লেবেল, স্থানীয় নিয়ম। অনলাইনে পেমেন্ট করলেই লাইসেন্স কী সাথে সাথে ইমেইলে চলে আসে।'
                ),
                'type' => 'saas', 'style' => 'list', 'limit' => 6, 'show_all_link' => true, 'background' => 'dark',
            ]),

            // Why GeckoX: an honest comparison with the other ways to get this work done.
            self::b('compare', [
                'eyebrow' => $t('Why GeckoX', 'কেন GeckoX'),
                'heading' => $t('An honest comparison.', 'একটা সৎ তুলনা।'),
                'subheading' => $t(
                    'A good freelancer or a large agency can be the right choice too. This is where the difference usually is, so you can decide for yourself.',
                    'ভালো ফ্রিল্যান্সার বা বড় এজেন্সিও সঠিক পছন্দ হতে পারে। সাধারণত পার্থক্যটা কোথায়, দেখে নিজেই ঠিক করুন।'
                ),
                'col_us' => $t('GeckoX', 'GeckoX'), 'col_a' => $t('Freelancer', 'ফ্রিল্যান্সার'), 'col_b' => $t('Large agency', 'বড় এজেন্সি'),
                'rows' => array_map(fn ($r) => ['label' => $t($r[0], $r[1]), 'us' => $r[2], 'a' => $r[3], 'b' => $r[4]], [
                    ['Starting prices published before you call', 'কল করার আগেই শুরুর দাম জানা যায়', 'yes', 'partly', 'no'],
                    ['Ads and software from the same team', 'অ্যাড আর সফটওয়্যার একই টিমে', 'yes', 'no', 'partly'],
                    ['Scope, timeline and price agreed in writing', 'কাজ, সময় আর দাম লিখিতভাবে ঠিক হয়', 'yes', 'partly', 'yes'],
                    ['Ad accounts, domain and code in your name', 'অ্যাড অ্যাকাউন্ট, ডোমেইন আর কোড আপনার নামে', 'yes', 'partly', 'partly'],
                    ['Weekly reports or demos', 'প্রতি সপ্তাহে রিপোর্ট বা ডেমো', 'yes', 'partly', 'yes'],
                    ['Support after launch, on a monthly plan', 'চালুর পরেও সাপোর্ট, মাসিক প্ল্যানে', 'yes', 'partly', 'yes'],
                    ['Pay by bKash, Nagad or card, with an invoice', 'বিকাশ, নগদ বা কার্ডে পেমেন্ট, ইনভয়েসসহ', 'yes', 'partly', 'partly'],
                ]),
                'note' => $t('A general guide, not a rule: every freelancer and agency works differently.', 'এটা সাধারণ ধারণা, নিয়ম নয়: প্রত্যেক ফ্রিল্যান্সার আর এজেন্সি আলাদাভাবে কাজ করে।'),
                'button_label' => $t('Get a free quote', 'ফ্রি কোটেশন নিন'), 'button_url' => '/get-a-quote',
            ]),

            // The same four steps as on the Studio and Technology pages.
            array_replace_recursive(self::process(), ['data' => ['background' => 'surface', 'style' => 'split']]),

            // Portfolio: Admin → Projects. The full list is on /work.
            self::b('projects', [
                'eyebrow' => $t('Our work', 'আমাদের কাজ'),
                'heading' => $t('Recent work for real businesses.', 'বাস্তব ব্যবসার জন্য আমাদের সাম্প্রতিক কাজ।'),
                'subheading' => $t('Campaigns, websites and software we have delivered, and what they achieved.', 'যেসব ক্যাম্পেইন, ওয়েবসাইট আর সফটওয়্যার আমরা ডেলিভার করেছি, আর তাতে যা ফল এসেছে।'),
                'division' => 'all', 'limit' => 4, 'style' => 'tabs',
            ]),

            // Testimonials: Admin → Testimonials. Shown on the second deep green (Leaf), just above the Pine footer.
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
