<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Every service GeckoX sells, with buyable packages where the work can be priced up front.
 * Prices are suggestions for the owner to review in Admin → Catalog before launch.
 * Services without packages (apps, custom software…) show a "from" price and a quote form.
 */
class ServiceSeeder extends Seeder
{
    protected function t(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    public function run(): void
    {
        $sort = 0;
        foreach ($this->catalog() as $division => $services) {
            foreach ($services as $s) {
                $this->service($division, $s, $sort++);
            }
        }
    }

    /** @param array{0:string,1:string,2:string,3:string,4:string,5:string,6:bool,7:array,8:?string,9:array|int} $s */
    protected function service(string $division, array $s, int $sort): void
    {
        [$slug, $icon, $en, $bn, $exEn, $exBn, $featured, $included, $period, $packagesOrFrom] = $s;
        $packages = is_array($packagesOrFrom) ? $packagesOrFrom : [];
        $from = is_array($packagesOrFrom) ? min(array_column($packagesOrFrom, 4)) : $packagesOrFrom;

        $productId = null;
        if ($packages) {
            $product = Product::updateOrCreate(['slug' => $slug === 'meta-ads' ? 'meta-ads-management' : $slug.'-packages'], [
                'division' => $division, 'type' => 'package',
                'name' => $this->t($en, $bn),
                'tagline' => $this->t($exEn, $exBn),
                'is_active' => true, 'is_featured' => false, 'sort' => 100 + $sort,
            ]);
            if ($product->plans()->doesntExist()) {
                foreach ($packages as $i => [$pEn, $pBn, $sumEn, $sumBn, $price, $features]) {
                    $product->plans()->create([
                        'name' => $this->t($pEn, $pBn), 'summary' => $this->t($sumEn, $sumBn),
                        'price_bdt' => $price, 'price_usd' => (int) round($price / 120, -1) ?: null,
                        'billing_period' => $period ?? 'one_time', 'requires_license' => false,
                        // One-time projects: half now, half on delivery (common practice in Bangladesh).
                        'deposit_percent' => ($period ?? 'one_time') === 'one_time' && $price >= 12000 ? 50 : null,
                        'delivery_days' => ($period ?? 'one_time') === 'one_time' ? match (true) {
                            $price <= 10000 => 5, $price <= 20000 => 10, $price <= 40000 => 15, $price <= 70000 => 25, default => 40
                        } : null,
                        'is_popular' => $i === 1 && count($packages) > 2, 'is_active' => true, 'sort' => $i,
                        'features' => array_map(fn ($f) => ['text' => $this->t($f[0], $f[1]), 'included' => $f[2] ?? true], $features),
                    ]);
                }
            }
            $productId = $product->id;
        }

        $studio = $division === 'studio';
        Service::updateOrCreate(['slug' => $slug], [
            'division' => $division, 'product_id' => $productId, 'icon' => $icon,
            'title' => $this->t($en, $bn), 'excerpt' => $this->t($exEn, $exBn),
            'body' => $this->t(
                '<p>'.$exEn.'</p><p>'.($studio
                    ? 'Every account starts with an audit of your page, pixel and past results. You get a written plan before any money is spent, a weekly report in plain language, and one person on our team who knows your business.'
                    : 'Every project starts with a short call and a written scope: pages or screens, features, timeline and a fixed price. You see the design before development starts and working builds every week, and you own the source code at handover.').'</p>',
                '<p>'.$exBn.'</p><p>'.($studio
                    ? 'প্রতিটি অ্যাকাউন্ট শুরু হয় আপনার পেজ, পিক্সেল আর আগের ফলাফলের অডিট দিয়ে। টাকা খরচের আগেই লিখিত প্ল্যান পাবেন, প্রতি সপ্তাহে সহজ ভাষায় রিপোর্ট পাবেন, আর আমাদের টিমের একজন আপনার ব্যবসা ভালোভাবে জেনে কাজ করবেন।'
                    : 'প্রতিটি প্রজেক্ট শুরু হয় একটা ছোট কল আর লিখিত স্কোপ দিয়ে: কোন কোন পেজ বা স্ক্রিন, কী ফিচার, কত দিনে আর কত টাকায়। ডেভেলপমেন্টের আগেই ডিজাইন দেখবেন, প্রতি সপ্তাহে চলমান কাজ দেখবেন, আর হস্তান্তরের সময় সোর্স কোড আপনার।').'</p>'),
            'features' => array_map(fn ($f) => ['title' => $this->t($f[0], $f[1]), 'text' => $this->t($f[2] ?? '', $f[3] ?? '')], $included),
            'deliverables' => array_map(fn ($x) => ['text' => $this->t($x[0], $x[1])], $studio
                ? [['Written campaign plan', 'লিখিত ক্যাম্পেইন প্ল্যান'], ['Tracking set up and tested', 'ট্র্যাকিং সেটআপ ও টেস্ট'], ['Weekly report', 'সাপ্তাহিক রিপোর্ট'], ['Monthly review call', 'মাসিক রিভিউ কল'], ['No long contract', 'দীর্ঘ চুক্তি নেই']]
                : [['Written scope & fixed price', 'লিখিত স্কোপ ও নির্দিষ্ট দাম'], ['Design approved before build', 'ডেভেলপমেন্টের আগে ডিজাইন অনুমোদন'], ['Admin training', 'অ্যাডমিন ট্রেনিং'], ['Full source code', 'সম্পূর্ণ সোর্স কোড'], ['30 days of free fixes', '৩০ দিনের ফ্রি ফিক্স']]),
            'faqs' => $studio ? [
                ['question' => $this->t('Is ad spend included in the package price?', 'অ্যাড খরচ কি প্যাকেজের দামের মধ্যে?'), 'answer' => $this->t('No. Ad spend goes from your own card or ad account straight to the platform. The package covers our work.', 'না। অ্যাড খরচ আপনার নিজের কার্ড বা অ্যাড অ্যাকাউন্ট থেকে সরাসরি প্ল্যাটফর্মে যায়। প্যাকেজের টাকা আমাদের কাজের জন্য।')],
                ['question' => $this->t('Can I cancel?', 'বাতিল করা যাবে?'), 'answer' => $this->t('Yes. Packages are month to month. Tell us before the next month starts.', 'হ্যাঁ। প্যাকেজ মাসভিত্তিক। পরের মাস শুরুর আগে জানালেই হবে।')],
                ['question' => $this->t('How soon will I see results?', 'কত দিনে ফলাফল দেখব?'), 'answer' => $this->t('Most accounts settle in 2–4 weeks. You get the numbers every week, so you can judge for yourself.', 'বেশিরভাগ অ্যাকাউন্ট ২–৪ সপ্তাহে স্থির হয়। প্রতি সপ্তাহে সংখ্যা পাবেন, নিজেই বিচার করতে পারবেন।')],
            ] : [
                ['question' => $this->t('Do I pay everything up front?', 'পুরো টাকা কি আগে দিতে হবে?'), 'answer' => $this->t('Package prices can be paid online in full. For larger projects we split payment into milestones, written into the quote.', 'প্যাকেজের দাম অনলাইনে একবারে পরিশোধ করা যায়। বড় প্রজেক্টে কাজের ধাপ অনুযায়ী কিস্তিতে পেমেন্ট, যা কোটেশনে লেখা থাকবে।')],
                ['question' => $this->t('Do I own the code and content?', 'কোড আর কনটেন্টের মালিকানা কি আমার?'), 'answer' => $this->t('Yes. You get the full source code, admin access and all files once the project is paid.', 'হ্যাঁ। পেমেন্ট শেষ হলে সম্পূর্ণ সোর্স কোড, অ্যাডমিন অ্যাক্সেস আর সব ফাইল আপনার।')],
                ['question' => $this->t('Are domain and hosting included?', 'ডোমেইন আর হোস্টিং কি অন্তর্ভুক্ত?'), 'answer' => $this->t('Where a package says so, the first year is included. Otherwise we set it up on your own account at cost.', 'যে প্যাকেজে লেখা আছে, সেখানে প্রথম বছর অন্তর্ভুক্ত। না থাকলে আপনার নিজের অ্যাকাউন্টে খরচমূল্যে সেটআপ করে দিই।')],
            ],
            'starting_price' => $from,
            'price_note' => match (true) {
                $period === 'monthly' && $studio => $this->t('per month, ad spend separate', 'প্রতি মাসে, অ্যাড খরচ আলাদা'),
                $period === 'monthly' => $this->t('per month', 'প্রতি মাসে'),
                (bool) $packages => $this->t('one-time', 'এককালীন'),
                default => $this->t('final price after a short scoping call', 'ছোট একটা কলের পর চূড়ান্ত দাম'),
            },
            'is_featured' => $featured, 'is_active' => true, 'sort' => $sort,
        ]);
    }

    protected function catalog(): array
    {
        $adPlans = fn (int $a, int $b, int $c, string $platformEn, string $platformBn) => [
            ['Starter', 'স্টার্টার', 'A new page testing paid ads', 'নতুন পেজ, যারা প্রথম অ্যাড চালাচ্ছে', $a, [
                ['Ad spend up to ৳50,000 a month', 'মাসিক ৳৫০,০০০ পর্যন্ত অ্যাড খরচ'], ['2 campaigns', '২টি ক্যাম্পেইন'], [$platformEn.' tracking setup', $platformBn.' ট্র্যাকিং সেটআপ'], ['Weekly report', 'সাপ্তাহিক রিপোর্ট'], ['Ad creative design', 'অ্যাড ক্রিয়েটিভ ডিজাইন', false]]],
            ['Growth', 'গ্রোথ', 'Shops selling every day', 'যারা প্রতিদিন বিক্রি করছে', $b, [
                ['Ad spend up to ৳2,00,000 a month', 'মাসিক ৳২,০০,০০০ পর্যন্ত অ্যাড খরচ'], ['Unlimited campaigns', 'আনলিমিটেড ক্যাম্পেইন'], ['8 ad creatives a month', 'মাসে ৮টি অ্যাড ক্রিয়েটিভ'], ['Retargeting & lookalikes', 'রিটার্গেটিং ও লুকঅ্যালাইক'], ['Weekly report + monthly call', 'সাপ্তাহিক রিপোর্ট + মাসিক কল']]],
            ['Scale', 'স্কেল', 'Brands spending seriously on ads', 'যারা বড় বাজেটে অ্যাড চালায়', $c, [
                ['Ad spend above ৳2,00,000', '৳২,০০,০০০-এর বেশি অ্যাড খরচ'], ['16 creatives incl. video', 'ভিডিওসহ ১৬টি ক্রিয়েটিভ'], ['Landing page tests', 'ল্যান্ডিং পেজ টেস্ট'], ['Server-side tracking', 'সার্ভার-সাইড ট্র্যাকিং'], ['Dedicated strategist', 'ডেডিকেটেড স্ট্র্যাটেজিস্ট']]],
        ];
        $adIncluded = fn (string $what, string $whatBn) => [
            ['Account & tracking audit', 'অ্যাকাউন্ট ও ট্র্যাকিং অডিট', 'We check the pixel, events and past results before spending a taka.', 'এক টাকা খরচের আগে পিক্সেল, ইভেন্ট আর আগের ফলাফল যাচাই।'],
            ['Campaign structure', 'ক্যাম্পেইন স্ট্রাকচার', $what, $whatBn],
            ['Creative testing', 'ক্রিয়েটিভ টেস্টিং', 'New angles every week; what does not sell is paused fast.', 'প্রতি সপ্তাহে নতুন অ্যাঙ্গেল; যা বিক্রি আনে না, দ্রুত বন্ধ।'],
            ['Plain-language reporting', 'সহজ ভাষায় রিপোর্ট', 'Spend, sales and cost per sale every week.', 'প্রতি সপ্তাহে খরচ, বিক্রি আর প্রতি বিক্রির খরচ।'],
        ];
        $buildIncluded = [
            ['Design you approve first', 'আগে ডিজাইন অনুমোদন', 'You see and approve the design before we build.', 'বানানোর আগে ডিজাইন দেখে অনুমোদন দেবেন।'],
            ['Mobile-first and fast', 'মোবাইল-ফার্স্ট ও দ্রুত', 'Built for phones first and tested on slow connections.', 'আগে মোবাইলের জন্য তৈরি, ধীর ইন্টারনেটেও টেস্ট করা।'],
            ['Easy admin panel', 'সহজ অ্যাডমিন প্যানেল', 'Edit text, images and pages yourself, in Bangla or English.', 'বাংলা বা ইংরেজিতে নিজেই লেখা, ছবি আর পেজ বদলাতে পারবেন।'],
            ['SEO & analytics ready', 'SEO ও অ্যানালিটিক্স প্রস্তুত', 'Search-friendly pages with Pixel and Google Analytics installed.', 'সার্চ-ফ্রেন্ডলি পেজ, পিক্সেল ও গুগল অ্যানালিটিক্সসহ।'],
        ];
        $quoteIncluded = [
            ['Discovery & written scope', 'চাহিদা বোঝা ও লিখিত স্কোপ', 'Screens, features, timeline and price agreed in writing.', 'স্ক্রিন, ফিচার, সময় আর দাম লিখিতভাবে ঠিক করা।'],
            ['Clickable prototype', 'ক্লিকযোগ্য প্রোটোটাইপ', 'Try the flows before development starts.', 'ডেভেলপমেন্টের আগেই পুরো ফ্লো চালিয়ে দেখুন।'],
            ['Weekly demos', 'সাপ্তাহিক ডেমো', 'Working software every week, not only at the end.', 'শুধু শেষে নয়, প্রতি সপ্তাহে চলমান সফটওয়্যার।'],
            ['Handover & support', 'হস্তান্তর ও সাপোর্ট', 'Source code, documentation, training and 30 days of fixes.', 'সোর্স কোড, ডকুমেন্টেশন, ট্রেনিং আর ৩০ দিনের ফিক্স।'],
        ];
        $site = fn (array $a, array $b, array $c) => [
            ['Basic', 'বেসিক', $a[0], $a[1], $a[2], $a[3]],
            ['Standard', 'স্ট্যান্ডার্ড', $b[0], $b[1], $b[2], $b[3]],
            ['Premium', 'প্রিমিয়াম', $c[0], $c[1], $c[2], $c[3]],
        ];

        return [
            'studio' => [
                ['meta-ads', 'megaphone', 'Meta Ads (Facebook & Instagram)', 'মেটা অ্যাডস (ফেসবুক ও ইনস্টাগ্রাম)',
                    'Campaigns built around sales and leads, not likes, with Pixel and Conversions API set up properly from day one.',
                    'লাইক নয়, বিক্রি আর লিডকে লক্ষ্য করে ক্যাম্পেইন। প্রথম দিন থেকেই পিক্সেল আর কনভার্সন API ঠিকঠাক সেটআপ।', true,
                    $adIncluded('Prospecting, retargeting and catalogue sales set up for your goal.', 'আপনার লক্ষ্য অনুযায়ী নতুন ক্রেতা, রিটার্গেটিং আর ক্যাটালগ সেলস।'), 'monthly', $adPlans(15000, 30000, 60000, 'Pixel & Conversions API', 'পিক্সেল ও কনভার্সন API')],
                ['google-ads', 'magnifying-glass', 'Google Ads', 'গুগল অ্যাডস',
                    'Search, Performance Max and YouTube campaigns for people already looking for what you sell.',
                    'যারা আগে থেকেই আপনার পণ্য বা সার্ভিস খুঁজছে, তাদের জন্য সার্চ, পারফরম্যান্স ম্যাক্স আর ইউটিউব ক্যাম্পেইন।', true,
                    $adIncluded('Search, Performance Max, Shopping and YouTube, matched to how people search.', 'মানুষ যেভাবে খোঁজে সেই অনুযায়ী সার্চ, পারফরম্যান্স ম্যাক্স, শপিং আর ইউটিউব।'), 'monthly', $adPlans(15000, 30000, 55000, 'Google Ads conversion', 'গুগল অ্যাডস কনভার্সন')],
                ['tiktok-ads', 'video-camera', 'TikTok Ads', 'টিকটক অ্যাডস',
                    'Short video ads and Spark Ads that reach younger buyers, with creative made for the feed.',
                    'তরুণ ক্রেতাদের কাছে পৌঁছাতে শর্ট ভিডিও অ্যাড আর স্পার্ক অ্যাডস, ফিডের উপযোগী কনটেন্টসহ।', true,
                    $adIncluded('In-feed, Spark Ads and lead forms, with hooks written for the first two seconds.', 'ইন-ফিড, স্পার্ক অ্যাডস আর লিড ফর্ম, প্রথম দুই সেকেন্ডের জন্য লেখা হুকসহ।'), 'monthly', $adPlans(12000, 25000, 45000, 'TikTok Pixel & Events API', 'টিকটক পিক্সেল ও ইভেন্টস API')],
                ['social-media-management', 'chat-bubble-left-right', 'Social Media Management', 'সোশ্যাল মিডিয়া ম্যানেজমেন্ট',
                    'A monthly content calendar, designed posts and reels, and replies to comments and messages.',
                    'মাসিক কনটেন্ট ক্যালেন্ডার, ডিজাইন করা পোস্ট ও রিলস, আর কমেন্ট-মেসেজের উত্তর।', false,
                    [['Monthly content calendar', 'মাসিক কনটেন্ট ক্যালেন্ডার', 'Topics and dates agreed before the month starts.', 'মাস শুরুর আগেই বিষয় আর তারিখ ঠিক।'], ['Designed posts & reels', 'ডিজাইন করা পোস্ট ও রিলস', 'On-brand designs in Bangla and English.', 'ব্র্যান্ডের সাথে মিল রেখে বাংলা ও ইংরেজিতে।'], ['Community replies', 'কমেন্ট ও মেসেজের উত্তর', 'Comments and inbox handled during office hours.', 'অফিস সময়ে কমেন্ট আর ইনবক্সের উত্তর।'], ['Monthly insights', 'মাসিক রিপোর্ট', 'Reach, engagement and what to change next month.', 'রিচ, এনগেজমেন্ট আর পরের মাসে কী বদলাব।']], 'monthly', [
                        ['Basic', 'বেসিক', 'One page, steady presence', 'একটি পেজ, নিয়মিত উপস্থিতি', 10000, [['12 designed posts', '১২টি ডিজাইন করা পোস্ট'], ['Facebook + Instagram', 'ফেসবুক + ইনস্টাগ্রাম'], ['Captions in Bangla & English', 'বাংলা ও ইংরেজি ক্যাপশন'], ['Monthly report', 'মাসিক রিপোর্ট'], ['Inbox replies', 'ইনবক্স রিপ্লাই', false]]],
                        ['Standard', 'স্ট্যান্ডার্ড', 'Growing brands', 'বাড়তে থাকা ব্র্যান্ড', 20000, [['20 posts + 4 reels', '২০টি পোস্ট + ৪টি রিলস'], ['Facebook, Instagram & TikTok', 'ফেসবুক, ইনস্টাগ্রাম ও টিকটক'], ['Comment & inbox replies', 'কমেন্ট ও ইনবক্স রিপ্লাই'], ['Monthly report', 'মাসিক রিপোর্ট'], ['1 boost campaign managed', '১টি বুস্ট ক্যাম্পেইন পরিচালনা']]],
                        ['Premium', 'প্রিমিয়াম', 'Brands that post daily', 'যারা প্রতিদিন পোস্ট করে', 38000, [['30 posts + 8 reels', '৩০টি পোস্ট + ৮টি রিলস'], ['All main platforms', 'সব প্রধান প্ল্যাটফর্ম'], ['Daily community management', 'প্রতিদিন কমিউনিটি ম্যানেজমেন্ট'], ['Monthly photo/video shoot', 'মাসিক ফটো/ভিডিও শুট'], ['Monthly strategy call', 'মাসিক স্ট্র্যাটেজি কল']]],
                    ]],
                ['content-creative', 'paint-brush', 'Content & Ad Creative', 'কনটেন্ট ও অ্যাড ক্রিয়েটিভ',
                    'Product photos, video ads, motion graphics and copy in Bangla and English that people stop scrolling for.',
                    'প্রোডাক্ট ছবি, ভিডিও অ্যাড, মোশন গ্রাফিক্স আর বাংলা-ইংরেজি কপি, যা দেখে মানুষ স্ক্রল থামায়।', false,
                    [['Creative brief', 'ক্রিয়েটিভ ব্রিফ', 'Offer, audience and angle agreed before production.', 'প্রোডাকশনের আগে অফার, অডিয়েন্স আর অ্যাঙ্গেল ঠিক।'], ['Made for each platform', 'প্রতিটি প্ল্যাটফর্মের জন্য', 'Sizes and hooks for Meta, TikTok and YouTube.', 'মেটা, টিকটক আর ইউটিউবের মাপ ও হুক।'], ['Bangla & English copy', 'বাংলা ও ইংরেজি কপি', 'Headlines and captions written by people, not templates.', 'টেমপ্লেট নয়, মানুষের লেখা হেডলাইন আর ক্যাপশন।'], ['Two revision rounds', 'দুইবার সংশোধন', 'Changes included in every package.', 'প্রতিটি প্যাকেজে সংশোধন অন্তর্ভুক্ত।']], 'monthly', [
                        ['Starter', 'স্টার্টার', 'Static ads for a small shop', 'ছোট দোকানের জন্য স্ট্যাটিক অ্যাড', 8000, [['10 ad designs', '১০টি অ্যাড ডিজাইন'], ['Copy in Bangla & English', 'বাংলা ও ইংরেজি কপি'], ['2 revision rounds', '২ বার সংশোধন'], ['Video ads', 'ভিডিও অ্যাড', false]]],
                        ['Standard', 'স্ট্যান্ডার্ড', 'Mixed static and video', 'স্ট্যাটিক ও ভিডিও মিলিয়ে', 18000, [['15 ad designs', '১৫টি অ্যাড ডিজাইন'], ['4 short video ads', '৪টি শর্ট ভিডিও অ্যাড'], ['Copy in Bangla & English', 'বাংলা ও ইংরেজি কপি'], ['2 revision rounds', '২ বার সংশোধন']]],
                        ['Pro', 'প্রো', 'Shoot, edit and motion', 'শুট, এডিট ও মোশন', 35000, [['Monthly product shoot', 'মাসিক প্রোডাক্ট শুট'], ['8 video ads incl. motion graphics', 'মোশন গ্রাফিক্সসহ ৮টি ভিডিও অ্যাড'], ['20 ad designs', '২০টি অ্যাড ডিজাইন'], ['UGC-style scripts', 'UGC-স্টাইল স্ক্রিপ্ট']]],
                    ]],
                ['seo', 'chart-bar', 'SEO (Search Engine Optimisation)', 'এসইও (সার্চ ইঞ্জিন অপটিমাইজেশন)',
                    'Technical fixes, content and local SEO so customers find you on Google without paying for every click.',
                    'টেকনিক্যাল ফিক্স, কনটেন্ট আর লোকাল এসইও, যাতে প্রতি ক্লিকে টাকা না দিয়েও গুগলে গ্রাহক আপনাকে খুঁজে পায়।', false,
                    [['Technical audit', 'টেকনিক্যাল অডিট', 'Speed, indexing and errors fixed first.', 'আগে স্পিড, ইনডেক্সিং আর এরর ঠিক।'], ['Keyword plan', 'কিওয়ার্ড প্ল্যান', 'Bangla and English searches that bring buyers.', 'ক্রেতা আনে এমন বাংলা ও ইংরেজি সার্চ।'], ['Content & on-page', 'কনটেন্ট ও অন-পেজ', 'Pages and articles written to rank and to sell.', 'র‍্যাংক আর বিক্রি দুটোর জন্য লেখা পেজ ও আর্টিকেল।'], ['Google Business Profile', 'গুগল বিজনেস প্রোফাইল', 'Maps listing set up and kept active.', 'ম্যাপস লিস্টিং সেটআপ ও সক্রিয় রাখা।']], 'monthly', [
                        ['Local', 'লোকাল', 'One location, local customers', 'এক লোকেশন, স্থানীয় গ্রাহক', 12000, [['Google Business Profile', 'গুগল বিজনেস প্রোফাইল'], ['Technical fixes', 'টেকনিক্যাল ফিক্স'], ['2 articles a month', 'মাসে ২টি আর্টিকেল'], ['Monthly ranking report', 'মাসিক র‍্যাংকিং রিপোর্ট']]],
                        ['Business', 'বিজনেস', 'Service businesses and shops', 'সার্ভিস ব্যবসা ও শপ', 25000, [['Everything in Local', 'লোকাল-এর সবকিছু'], ['4 articles a month', 'মাসে ৪টি আর্টিকেল'], ['On-page SEO for 20 pages', '২০টি পেজের অন-পেজ এসইও'], ['Link building', 'লিংক বিল্ডিং']]],
                        ['E-commerce', 'ই-কমার্স', 'Online shops with many products', 'অনেক প্রোডাক্টের অনলাইন শপ', 45000, [['Product & category SEO', 'প্রোডাক্ট ও ক্যাটাগরি এসইও'], ['8 articles a month', 'মাসে ৮টি আর্টিকেল'], ['Schema & site speed', 'স্কিমা ও সাইট স্পিড'], ['Monthly strategy call', 'মাসিক স্ট্র্যাটেজি কল']]],
                    ]],
                ['branding-design', 'swatch', 'Branding & Graphic Design', 'ব্র্যান্ডিং ও গ্রাফিক ডিজাইন',
                    'Logo, colours, type and the everyday designs a business needs, from visiting cards to packaging.',
                    'লোগো, রং, ফন্ট আর ব্যবসার প্রতিদিনের ডিজাইন, ভিজিটিং কার্ড থেকে প্যাকেজিং পর্যন্ত।', false,
                    [['Research first', 'আগে রিসার্চ', 'Your market and competitors before the first sketch.', 'প্রথম স্কেচের আগে আপনার বাজার আর প্রতিযোগী।'], ['Several directions', 'একাধিক ডিরেকশন', 'Real options to choose from, then refined.', 'বাছাইয়ের জন্য সত্যিকারের বিকল্প, তারপর পরিমার্জন।'], ['All file formats', 'সব ফাইল ফরম্যাট', 'Print and web files, with source files.', 'প্রিন্ট ও ওয়েব ফাইল, সোর্স ফাইলসহ।'], ['Brand guide', 'ব্র্যান্ড গাইড', 'Rules so everyone uses the brand correctly.', 'সবাই যেন ব্র্যান্ড ঠিকভাবে ব্যবহার করে, সেই নিয়ম।']], 'one_time', [
                        ['Logo', 'লোগো', 'A logo and its files', 'লোগো ও সব ফাইল', 8000, [['3 logo concepts', '৩টি লোগো কনসেপ্ট'], ['3 revision rounds', '৩ বার সংশোধন'], ['All file formats', 'সব ফাইল ফরম্যাট'], ['Brand guide', 'ব্র্যান্ড গাইড', false]]],
                        ['Brand kit', 'ব্র্যান্ড কিট', 'Logo plus everyday designs', 'লোগো ও প্রতিদিনের ডিজাইন', 20000, [['Logo with 4 concepts', '৪টি কনসেপ্টসহ লোগো'], ['Colours & fonts', 'রং ও ফন্ট'], ['Visiting card, letterhead, pad', 'ভিজিটিং কার্ড, লেটারহেড, প্যাড'], ['Social media kit', 'সোশ্যাল মিডিয়া কিট']]],
                        ['Full identity', 'পূর্ণ আইডেন্টিটি', 'New brands and rebrands', 'নতুন ব্র্যান্ড ও রিব্র্যান্ড', 45000, [['Brand strategy workshop', 'ব্র্যান্ড স্ট্র্যাটেজি ওয়ার্কশপ'], ['Logo system & brand guide', 'লোগো সিস্টেম ও ব্র্যান্ড গাইড'], ['Packaging or signage design', 'প্যাকেজিং বা সাইনবোর্ড ডিজাইন'], ['All stationery', 'সব স্টেশনারি']]],
                    ]],
                ['email-sms-marketing', 'envelope', 'Email & SMS Marketing', 'ইমেইল ও এসএমএস মার্কেটিং',
                    'Campaigns and automations that bring past customers back, for the cost of a few taka per message.',
                    'আগের গ্রাহকদের ফিরিয়ে আনতে ক্যাম্পেইন আর অটোমেশন, প্রতি মেসেজে মাত্র কয়েক টাকায়।', false,
                    [['List clean-up', 'লিস্ট পরিষ্কার', 'Numbers and emails checked and segmented.', 'নম্বর আর ইমেইল যাচাই ও ভাগ করা।'], ['Automations', 'অটোমেশন', 'Welcome, abandoned cart and win-back flows.', 'ওয়েলকাম, কার্ট ভুলে যাওয়া আর ফিরিয়ে আনার ফ্লো।'], ['Campaigns', 'ক্যাম্পেইন', 'Offers written and scheduled for you.', 'অফার লিখে সময়মতো পাঠানো।'], ['Reports', 'রিপোর্ট', 'Opens, clicks and sales from each send.', 'প্রতিটি মেসেজ থেকে ওপেন, ক্লিক আর বিক্রি।']], 'monthly', [
                        ['Basic', 'বেসিক', 'Monthly campaigns', 'মাসিক ক্যাম্পেইন', 5000, [['4 campaigns a month', 'মাসে ৪টি ক্যাম্পেইন'], ['Email or SMS', 'ইমেইল বা এসএমএস'], ['Monthly report', 'মাসিক রিপোর্ট'], ['Automations', 'অটোমেশন', false]]],
                        ['Growth', 'গ্রোথ', 'Campaigns plus automations', 'ক্যাম্পেইন ও অটোমেশন', 12000, [['8 campaigns a month', 'মাসে ৮টি ক্যাম্পেইন'], ['Email and SMS', 'ইমেইল ও এসএমএস'], ['3 automated flows', '৩টি অটোমেটেড ফ্লো'], ['Monthly report', 'মাসিক রিপোর্ট']]],
                        ['Pro', 'প্রো', 'Shops with large lists', 'বড় লিস্টের শপ', 22000, [['Unlimited campaigns', 'আনলিমিটেড ক্যাম্পেইন'], ['Full automation setup', 'সম্পূর্ণ অটোমেশন সেটআপ'], ['Segmentation & A/B tests', 'সেগমেন্টেশন ও A/B টেস্ট'], ['Monthly strategy call', 'মাসিক স্ট্র্যাটেজি কল']]],
                    ]],
                ['marketing-strategy', 'light-bulb', 'Marketing Strategy & Audit', 'মার্কেটিং স্ট্র্যাটেজি ও অডিট',
                    'We review your ad accounts, funnel and numbers, then hand you a written plan you can run with or without us.',
                    'আপনার অ্যাড অ্যাকাউন্ট, ফানেল আর সংখ্যা দেখে লিখিত প্ল্যান দিই, যা আমাদের সাথে বা ছাড়াই চালাতে পারবেন।', false,
                    [['Account review', 'অ্যাকাউন্ট রিভিউ', 'Meta, Google and TikTok accounts checked line by line.', 'মেটা, গুগল আর টিকটক অ্যাকাউন্ট খুঁটিয়ে দেখা।'], ['Funnel & website check', 'ফানেল ও ওয়েবসাইট যাচাই', 'Where visitors drop off and why.', 'ভিজিটর কোথায় চলে যায় আর কেন।'], ['Written plan', 'লিখিত প্ল্যান', 'Budget split, audiences, offers and a 90-day calendar.', 'বাজেট ভাগ, অডিয়েন্স, অফার আর ৯০ দিনের ক্যালেন্ডার।'], ['Walk-through call', 'ব্যাখ্যা কল', 'We explain every recommendation.', 'প্রতিটি পরামর্শ ব্যাখ্যা করি।']], 'one_time', [
                        ['Audit', 'অডিট', 'One platform reviewed', 'একটি প্ল্যাটফর্ম রিভিউ', 7000, [['One ad account audit', 'একটি অ্যাড অ্যাকাউন্ট অডিট'], ['Written findings', 'লিখিত ফলাফল'], ['30-minute call', '৩০ মিনিটের কল'], ['90-day plan', '৯০ দিনের প্ল্যান', false]]],
                        ['Strategy', 'স্ট্র্যাটেজি', 'Full plan for the next quarter', 'পরের তিন মাসের পূর্ণ প্ল্যান', 18000, [['All ad accounts audited', 'সব অ্যাড অ্যাকাউন্ট অডিট'], ['Funnel & website review', 'ফানেল ও ওয়েবসাইট রিভিউ'], ['90-day plan & budget', '৯০ দিনের প্ল্যান ও বাজেট'], ['1-hour walk-through', '১ ঘণ্টার ব্যাখ্যা কল']]],
                    ]],
                ['influencer-marketing', 'user-group', 'Influencer Marketing', 'ইনফ্লুয়েন্সার মার্কেটিং',
                    'We find creators your buyers already follow, agree the brief and fee, and track the sales they bring.',
                    'আপনার ক্রেতারা যাদের ফলো করে সেই ক্রিয়েটর খুঁজে, ব্রিফ আর ফি ঠিক করে, তারা কত বিক্রি আনল তা ট্র্যাক করি।', false,
                    [['Creator shortlist', 'ক্রিয়েটর বাছাই', 'Real audiences checked, not just follower counts.', 'শুধু ফলোয়ার সংখ্যা নয়, আসল অডিয়েন্স যাচাই।'], ['Brief & contracts', 'ব্রিফ ও চুক্তি', 'Clear deliverables and dates.', 'স্পষ্ট কাজ আর তারিখ।'], ['Tracked links & codes', 'ট্র্যাকড লিংক ও কোড', 'Every sale tied to a creator.', 'প্রতিটি বিক্রি কোন ক্রিয়েটর থেকে, তা জানা।'], ['Results report', 'ফলাফল রিপোর্ট', 'Reach, clicks and sales per creator.', 'প্রতি ক্রিয়েটরের রিচ, ক্লিক আর বিক্রি।']], null, 15000],
            ],
            'technology' => [
                ['business-website', 'building-office', 'Business Website', 'বিজনেস ওয়েবসাইট',
                    'A professional company website that explains what you do and turns visitors into calls and enquiries.',
                    'আপনি কী করেন তা পরিষ্কারভাবে দেখায় আর ভিজিটরকে কল ও এনকোয়ারিতে পরিণত করে, এমন প্রফেশনাল কোম্পানি ওয়েবসাইট।', true,
                    $buildIncluded, 'one_time', $site(
                        ['Up to 5 pages', '৫ পেজ পর্যন্ত', 15000, [['5 pages', '৫টি পেজ'], ['Mobile-friendly design', 'মোবাইল-ফ্রেন্ডলি ডিজাইন'], ['Contact form & WhatsApp button', 'কন্টাক্ট ফর্ম ও হোয়াটসঅ্যাপ বাটন'], ['Domain + hosting for 1 year', '১ বছরের ডোমেইন + হোস্টিং'], ['Bangla & English', 'বাংলা ও ইংরেজি', false]]],
                        ['Up to 12 pages', '১২ পেজ পর্যন্ত', 30000, [['12 pages', '১২টি পেজ'], ['Bangla & English', 'বাংলা ও ইংরেজি'], ['Admin panel to edit content', 'কনটেন্ট বদলানোর অ্যাডমিন প্যানেল'], ['Blog & SEO setup', 'ব্লগ ও এসইও সেটআপ'], ['Domain + hosting for 1 year', '১ বছরের ডোমেইন + হোস্টিং']]],
                        ['Custom design, unlimited pages', 'কাস্টম ডিজাইন, আনলিমিটেড পেজ', 55000, [['Custom design from scratch', 'শূন্য থেকে কাস্টম ডিজাইন'], ['Unlimited pages', 'আনলিমিটেড পেজ'], ['Lead forms connected to CRM/WhatsApp', 'CRM/হোয়াটসঅ্যাপে যুক্ত লিড ফর্ম'], ['Pixel, GA4 & server-side tracking', 'পিক্সেল, GA4 ও সার্ভার-সাইড ট্র্যাকিং'], ['3 months of maintenance', '৩ মাস মেইনটেন্যান্স']]])],
                ['ecommerce-website', 'shopping-cart', 'E-commerce Website', 'ই-কমার্স ওয়েবসাইট',
                    'An online shop with bKash, Nagad and card payments, courier booking and an order panel your team can run.',
                    'বিকাশ, নগদ ও কার্ড পেমেন্ট, কুরিয়ার বুকিং আর অর্ডার প্যানেলসহ অনলাইন শপ, যা আপনার টিম নিজেই চালাতে পারবে।', true,
                    $buildIncluded, 'one_time', $site(
                        ['Up to 100 products', '১০০ প্রোডাক্ট পর্যন্ত', 35000, [['Up to 100 products', '১০০টি প্রোডাক্ট পর্যন্ত'], ['Cash on delivery + 1 gateway', 'ক্যাশ অন ডেলিভারি + ১টি গেটওয়ে'], ['Order management panel', 'অর্ডার ম্যানেজমেন্ট প্যানেল'], ['Facebook Pixel', 'ফেসবুক পিক্সেল'], ['Courier integration', 'কুরিয়ার ইন্টিগ্রেশন', false]]],
                        ['Growing shop', 'বাড়তে থাকা শপ', 65000, [['Unlimited products', 'আনলিমিটেড প্রোডাক্ট'], ['bKash, Nagad & card payments', 'বিকাশ, নগদ ও কার্ড পেমেন্ট'], ['Courier booking (Steadfast, Pathao, RedX)', 'কুরিয়ার বুকিং (স্টেডফাস্ট, পাঠাও, রেডএক্স)'], ['Pixel + Conversions API', 'পিক্সেল + কনভার্সন API'], ['Coupons & SMS notifications', 'কুপন ও এসএমএস নোটিফিকেশন']]],
                        ['Custom store', 'কাস্টম স্টোর', 120000, [['Custom design & features', 'কাস্টম ডিজাইন ও ফিচার'], ['Multi-vendor or wholesale pricing', 'মাল্টি-ভেন্ডর বা হোলসেল প্রাইসিং'], ['Inventory & accounts', 'ইনভেন্টরি ও হিসাব'], ['Fraud check before courier', 'কুরিয়ারের আগে ফ্রড চেক'], ['3 months of maintenance', '৩ মাস মেইনটেন্যান্স']]])],
                ['portfolio-website', 'photo', 'Portfolio Website', 'পোর্টফোলিও ওয়েবসাইট',
                    'A personal site for freelancers, photographers, architects and professionals to show work and get hired.',
                    'ফ্রিল্যান্সার, ফটোগ্রাফার, আর্কিটেক্ট আর পেশাজীবীদের কাজ দেখানো আর কাজ পাওয়ার জন্য ব্যক্তিগত ওয়েবসাইট।', false,
                    $buildIncluded, 'one_time', $site(
                        ['One-page portfolio', 'এক পেজের পোর্টফোলিও', 8000, [['One scrolling page', 'এক পেজের ডিজাইন'], ['Gallery of your work', 'আপনার কাজের গ্যালারি'], ['Contact form', 'কন্টাক্ট ফর্ম'], ['Domain + hosting for 1 year', '১ বছরের ডোমেইন + হোস্টিং']]],
                        ['Multi-page portfolio', 'কয়েক পেজের পোর্টফোলিও', 15000, [['Up to 6 pages', '৬ পেজ পর্যন্ত'], ['Project pages you can add yourself', 'নিজেই প্রজেক্ট যোগ করার সুবিধা'], ['Blog', 'ব্লগ'], ['Domain + hosting for 1 year', '১ বছরের ডোমেইন + হোস্টিং']]],
                        ['Personal brand', 'পার্সোনাল ব্র্যান্ড', 25000, [['Custom design', 'কাস্টম ডিজাইন'], ['Booking or appointment form', 'বুকিং বা অ্যাপয়েন্টমেন্ট ফর্ম'], ['Bangla & English', 'বাংলা ও ইংরেজি'], ['SEO setup', 'এসইও সেটআপ']]])],
                ['blog-website', 'newspaper', 'Blog & News Portal', 'ব্লগ ও নিউজ পোর্টাল',
                    'Fast blogs and news portals with categories, authors, ads placement and Bangla typing that just works.',
                    'ক্যাটাগরি, লেখক, বিজ্ঞাপনের জায়গা আর ঝামেলাহীন বাংলা লেখাসহ দ্রুত ব্লগ ও নিউজ পোর্টাল।', false,
                    $buildIncluded, 'one_time', $site(
                        ['Personal blog', 'ব্যক্তিগত ব্লগ', 10000, [['Blog with categories', 'ক্যাটাগরিসহ ব্লগ'], ['Comments & sharing', 'কমেন্ট ও শেয়ার'], ['SEO setup', 'এসইও সেটআপ'], ['Domain + hosting for 1 year', '১ বছরের ডোমেইন + হোস্টিং']]],
                        ['Several writers and ad slots', 'একাধিক লেখক ও বিজ্ঞাপন', 25000, [['Multiple authors & roles', 'একাধিক লেখক ও রোল'], ['Ad slots (AdSense or direct)', 'বিজ্ঞাপনের জায়গা (অ্যাডসেন্স বা সরাসরি)'], ['Newsletter signup', 'নিউজলেটার সাইনআপ'], ['Speed optimised', 'স্পিড অপটিমাইজড']]],
                        ['Daily news portal', 'দৈনিক নিউজ পোর্টাল', 60000, [['Breaking news & live updates', 'ব্রেকিং নিউজ ও লাইভ আপডেট'], ['E-paper & archive', 'ই-পেপার ও আর্কাইভ'], ['Video & photo galleries', 'ভিডিও ও ফটো গ্যালারি'], ['Built to handle traffic spikes', 'হঠাৎ বেশি ভিজিটর সামলাতে সক্ষম']]])],
                ['landing-page', 'cursor-arrow-rays', 'Landing Page', 'ল্যান্ডিং পেজ',
                    'One focused page for a product or campaign, built to load fast and convert ad traffic into orders.',
                    'একটি পণ্য বা ক্যাম্পেইনের জন্য একটি পেজ, দ্রুত লোড হয় আর অ্যাডের ভিজিটরকে অর্ডারে পরিণত করে।', false,
                    $buildIncluded, 'one_time', [
                        ['Single', 'সিঙ্গেল', 'One product or offer', 'একটি পণ্য বা অফার', 6000, [['One landing page', 'একটি ল্যান্ডিং পেজ'], ['Order or lead form', 'অর্ডার বা লিড ফর্ম'], ['Pixel installed', 'পিক্সেল ইনস্টল'], ['Copywriting', 'কপিরাইটিং', false]]],
                        ['Campaign', 'ক্যাম্পেইন', 'Ready for paid ads', 'পেইড অ্যাডের জন্য প্রস্তুত', 12000, [['Landing page + thank-you page', 'ল্যান্ডিং পেজ + থ্যাংক-ইউ পেজ'], ['Bangla copywriting', 'বাংলা কপিরাইটিং'], ['Pixel + Conversions API', 'পিক্সেল + কনভার্সন API'], ['Orders to Google Sheet/WhatsApp', 'অর্ডার গুগল শিট/হোয়াটসঅ্যাপে']]],
                        ['Sales funnel', 'সেলস ফানেল', 'Upsells and A/B tests', 'আপসেল ও A/B টেস্ট', 22000, [['2 page versions for A/B testing', 'A/B টেস্টের জন্য ২টি ভার্সন'], ['Upsell & order bump', 'আপসেল ও অর্ডার বাম্প'], ['Courier booking', 'কুরিয়ার বুকিং'], ['1 month of optimisation', '১ মাসের অপটিমাইজেশন']]],
                    ]],
                ['education-website', 'academic-cap', 'School & Institution Website', 'স্কুল ও প্রতিষ্ঠানের ওয়েবসাইট',
                    'Websites for schools, colleges, madrasas and coaching centres with notices, results and admissions.',
                    'স্কুল, কলেজ, মাদ্রাসা আর কোচিং সেন্টারের জন্য নোটিশ, রেজাল্ট আর ভর্তির সুবিধাসহ ওয়েবসাইট।', false,
                    $buildIncluded, 'one_time', $site(
                        ['Information site', 'তথ্যভিত্তিক সাইট', 18000, [['Notice board & events', 'নোটিশ বোর্ড ও ইভেন্ট'], ['Teachers & staff pages', 'শিক্ষক ও স্টাফ পেজ'], ['Photo gallery', 'ফটো গ্যালারি'], ['Domain + hosting for 1 year', '১ বছরের ডোমেইন + হোস্টিং']]],
                        ['Results and admissions online', 'অনলাইনে রেজাল্ট ও ভর্তি', 35000, [['Online result publishing', 'অনলাইনে রেজাল্ট প্রকাশ'], ['Online admission form', 'অনলাইন ভর্তি ফর্ম'], ['Downloadable forms & routines', 'ফর্ম ও রুটিন ডাউনলোড'], ['Admin panel', 'অ্যাডমিন প্যানেল']]],
                        ['Fees, attendance and SMS', 'ফি, হাজিরা ও এসএমএস', 65000, [['Student & fee management', 'শিক্ষার্থী ও ফি ম্যানেজমেন্ট'], ['Attendance & SMS to guardians', 'হাজিরা ও অভিভাবকদের এসএমএস'], ['Online fee payment', 'অনলাইনে ফি পরিশোধ'], ['Teacher & student logins', 'শিক্ষক ও শিক্ষার্থী লগইন']]])],
                ['web-application', 'window', 'Web Application', 'ওয়েব অ্যাপ্লিকেশন',
                    'Portals, dashboards, booking systems and marketplaces built around how your business actually works.',
                    'পোর্টাল, ড্যাশবোর্ড, বুকিং সিস্টেম আর মার্কেটপ্লেস, আপনার ব্যবসা যেভাবে চলে সেভাবে তৈরি।', true,
                    $quoteIncluded, null, 80000],
                ['custom-software', 'cpu-chip', 'Custom Software (ERP, POS, HR)', 'কাস্টম সফটওয়্যার (ERP, POS, HR)',
                    'Inventory, accounts, POS, HR and payroll software made for your process instead of forcing a generic one.',
                    'জেনেরিক সফটওয়্যারে মানিয়ে না নিয়ে, আপনার কাজের ধরন অনুযায়ী ইনভেন্টরি, হিসাব, POS, HR আর পে-রোল সফটওয়্যার।', false,
                    $quoteIncluded, null, 100000],
                ['mobile-app-development', 'device-phone-mobile', 'Mobile App Development', 'মোবাইল অ্যাপ ডেভেলপমেন্ট',
                    'Android and iOS apps from one codebase, published to the stores and connected to your back office.',
                    'এক কোডবেস থেকে অ্যান্ড্রয়েড ও iOS অ্যাপ, স্টোরে পাবলিশ এবং আপনার ব্যাক অফিসের সাথে কানেক্টেড।', true,
                    $quoteIncluded, null, 150000],
                ['saas-development', 'cloud', 'SaaS & Product Development', 'SaaS ও প্রোডাক্ট ডেভেলপমেন্ট',
                    'Subscription software with licensing, billing and customer portals, the same stack our own products run on.',
                    'লাইসেন্সিং, বিলিং আর কাস্টমার পোর্টালসহ সাবস্ক্রিপশন সফটওয়্যার। আমাদের নিজেদের প্রোডাক্ট যে প্রযুক্তিতে চলে, সেই একই প্রযুক্তি।', false,
                    $quoteIncluded, null, 200000],
                ['ui-ux-design', 'pencil-square', 'UI/UX Design', 'UI/UX ডিজাইন',
                    'Research, wireframes and clickable prototypes in Figma before a line of code is written.',
                    'কোড লেখার আগেই ফিগমায় রিসার্চ, ওয়্যারফ্রেম আর ক্লিকযোগ্য প্রোটোটাইপ।', false,
                    $quoteIncluded, 'one_time', [
                        ['Landing page', 'ল্যান্ডিং পেজ', 'One page, desktop and mobile', 'এক পেজ, ডেস্কটপ ও মোবাইল', 10000, [['1 page, desktop + mobile', '১ পেজ, ডেস্কটপ + মোবাইল'], ['2 revision rounds', '২ বার সংশোধন'], ['Figma source file', 'ফিগমা সোর্স ফাইল']]],
                        ['Website', 'ওয়েবসাইট', 'Up to 8 pages', '৮ পেজ পর্যন্ত', 30000, [['Up to 8 pages', '৮ পেজ পর্যন্ত'], ['Design system & components', 'ডিজাইন সিস্টেম ও কম্পোনেন্ট'], ['Clickable prototype', 'ক্লিকযোগ্য প্রোটোটাইপ'], ['Developer handoff', 'ডেভেলপার হ্যান্ডঅফ']]],
                        ['App', 'অ্যাপ', 'Up to 25 screens', '২৫ স্ক্রিন পর্যন্ত', 60000, [['User research & flows', 'ইউজার রিসার্চ ও ফ্লো'], ['Up to 25 screens', '২৫ স্ক্রিন পর্যন্ত'], ['Clickable prototype', 'ক্লিকযোগ্য প্রোটোটাইপ'], ['Usability test with 5 users', '৫ জন ইউজার দিয়ে টেস্ট']]],
                    ]],
                ['api-integration', 'link', 'Payment, Courier & API Integration', 'পেমেন্ট, কুরিয়ার ও API ইন্টিগ্রেশন',
                    'Connect your site or software to bKash, Nagad, SSLCommerz, EPS, couriers, SMS gateways and accounting tools.',
                    'আপনার সাইট বা সফটওয়্যারকে বিকাশ, নগদ, SSLCommerz, EPS, কুরিয়ার, এসএমএস গেটওয়ে আর হিসাবের সফটওয়্যারের সাথে যুক্ত করা।', false,
                    $quoteIncluded, null, 8000],
                ['maintenance-hosting', 'wrench-screwdriver', 'Maintenance & Hosting', 'মেইনটেন্যান্স ও হোস্টিং',
                    'Updates, backups, uptime monitoring and small changes every month, so your site never goes stale.',
                    'প্রতি মাসে আপডেট, ব্যাকআপ, আপটাইম মনিটরিং আর ছোটখাটো পরিবর্তন, যাতে আপনার সাইট কখনো পুরোনো না হয়।', false,
                    [['Updates & security', 'আপডেট ও সিকিউরিটি', 'Core, plugins and server kept up to date.', 'কোর, প্লাগইন আর সার্ভার আপডেট রাখা।'], ['Daily backups', 'প্রতিদিন ব্যাকআপ', 'Restored within hours if anything goes wrong.', 'সমস্যা হলে কয়েক ঘণ্টায় ফিরিয়ে আনা।'], ['Uptime monitoring', 'আপটাইম মনিটরিং', 'We know before your customers do.', 'গ্রাহকের আগেই আমরা জানি।'], ['Content changes', 'কনটেন্ট পরিবর্তন', 'Small edits done for you each month.', 'প্রতি মাসে ছোট পরিবর্তন করে দেওয়া।']], 'monthly', [
                        ['Basic', 'বেসিক', 'Small business sites', 'ছোট ব্যবসার সাইট', 3000, [['Updates & weekly backups', 'আপডেট ও সাপ্তাহিক ব্যাকআপ'], ['Uptime monitoring', 'আপটাইম মনিটরিং'], ['1 hour of changes', '১ ঘণ্টার পরিবর্তন'], ['Hosting', 'হোস্টিং', false]]],
                        ['Standard', 'স্ট্যান্ডার্ড', 'Business sites with hosting', 'হোস্টিংসহ ব্যবসার সাইট', 6000, [['Managed hosting', 'ম্যানেজড হোস্টিং'], ['Daily backups', 'প্রতিদিন ব্যাকআপ'], ['3 hours of changes', '৩ ঘণ্টার পরিবর্তন'], ['Monthly speed check', 'মাসিক স্পিড চেক']]],
                        ['Business', 'বিজনেস', 'Shops and busy sites', 'শপ ও ব্যস্ত সাইট', 12000, [['Faster hosting with CDN', 'CDN-সহ দ্রুত হোস্টিং'], ['Hourly backups', 'প্রতি ঘণ্টায় ব্যাকআপ'], ['8 hours of changes', '৮ ঘণ্টার পরিবর্তন'], ['Same-day support', 'একই দিনে সাপোর্ট']]],
                    ]],
            ],
        ];
    }
}
