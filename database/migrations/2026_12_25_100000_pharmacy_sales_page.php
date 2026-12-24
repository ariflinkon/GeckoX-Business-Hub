<?php

use App\Support\Menu;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The sales page of Pharmacy Counter, written to sell: what goes wrong today, what the software does about it on real screens,
 * the packages and the questions a buyer asks. It says only what the software does today. The central medicine list and the
 * data on interactions are empty as long as nobody with the right to it brings one, so the page does not promise them.
 *
 * Each part is replaced only while it is still the text of 2026_12_24_300000. What an administrator changed stays.
 * Prices and the switch "Visible" are not touched.
 */
return new class extends Migration
{
    private const CODE = 'geckox-pharmacy';

    /** Fingerprints of the first texts. */
    private const FIRST = [
        'tagline' => 'd89bd27afd1c65e7847cca527c9e2ff6', 'features' => '19d10591a9f380a22e212ef50faaf9d2',
        'faqs' => '66377b74016818c573f4747da9208495', 'landing' => 'ac4f034f1c9a408e75d7741740cf5edd', 'seo' => '7a67c2c1ec371adcaa665da78cc7d282',
    ];

    public function up(): void
    {
        $product = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($product === null) {
            return;
        }
        $set = [];
        foreach ($this->content() as $column => $value) {
            $first = self::FIRST[$column] ?? null;
            $now = $product->$column;
            if ($first === null ? blank($now) : self::print($now) === $first) {
                $set[$column] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
            }
        }
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
        DB::table('plans')->where(['product_id' => $product->id, 'is_trial' => false])->whereNull('cta_label')
            ->update(['cta_label' => json_encode(['en' => 'Take this package', 'bn' => 'এই প্যাকেজ নিন'], JSON_UNESCAPED_UNICODE)]);
        Menu::flush();
        PageCache::flush();
    }

    public function down(): void
    {
        // A text. Nothing depends on the earlier one.
    }

    private static function print(?string $json): string
    {
        return md5(json_encode(json_decode((string) $json, true), JSON_UNESCAPED_UNICODE));
    }

    /** @return array<string, mixed> */
    private function content(): array
    {
        $raw = fn (string $en, string $bn): array => ['en' => $en, 'bn' => $bn];
        $line = fn (string $en, string $bn): array => ['text' => $raw($en, $bn)];
        $feature = fn (string $icon, array $title, array $text): array => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer): array => compact('question', 'answer');
        $picture = fn (string $name): string => '/images/tools/'.self::CODE."/$name.jpg";
        $shot = fn (string $name, string $en, string $bn): array => ['image' => $picture($name), 'caption' => $raw($en, $bn)];
        $demo = rtrim((string) config('tools.'.self::CODE.'.url'), '/').'/demo';
        $look = ['button_label' => $raw('Try it in the demo shop', 'নমুনা দোকানে করে দেখুন'), 'button_url' => $demo];

        return [
            'cover' => $picture('cover'),
            'logo' => '/images/tools/'.self::CODE.'.svg',
            'demo_url' => $demo,
            'tagline' => $raw(
                'No expired strip leaves the counter, registers write themselves, and you know the real profit at night. Sales go on when the internet is off.',
                'মেয়াদ শেষ ওষুধ কাউন্টার পার হবে না, রেজিস্টার নিজে লেখা হবে, আর রাতে জানবেন আসল লাভ কত। ইন্টারনেট গেলেও বিক্রি চলবে।',
            ),
            'landing' => [
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('Where a pharmacy quietly loses money', 'ফার্মেসির টাকা যেখানে চুপচাপ হারায়'),
                    'before_label' => $raw('With a khata and memory', 'খাতা আর মনে রাখার ভরসায়'), 'after_label' => $raw('With Pharmacy Counter', 'ফার্মেসি কাউন্টারে'),
                    'problems' => [
                        $line('You find the expired strip after the date', 'মেয়াদ পার হওয়ার পর পাতাটা চোখে পড়ে'),
                        $line('Expired goods lie in a box, the company\'s refund is forgotten', 'মেয়াদ শেষ মাল কার্টনে পড়ে থাকে, কোম্পানির ফেরতের কথা মনে থাকে না'),
                        $line('The antibiotic register waits for a free evening', 'অ্যান্টিবায়োটিকের রেজিস্টার লেখা হবে "সময় পেলে"'),
                        $line('The sale is known, the profit is a guess', 'বিক্রি কত জানা আছে, লাভ কত সেটা আন্দাজ'),
                        $line('The line drops and the computer stands still', 'ইন্টারনেট গেলে কম্পিউটার বসে থাকে, সামনে কাস্টমার'),
                    ],
                    'solutions' => [
                        $line('Each month to come has its own shelf on the screen', 'সামনের প্রতিটি মাসের জন্য স্ক্রিনে আলাদা একটি তাক'),
                        $line('A claim stays open until the company has settled it', 'কোম্পানি না মেটানো পর্যন্ত দাবি খোলা থাকে'),
                        $line('The register is written in the same moment as the bill', 'বিলের সঙ্গেই রেজিস্টার লেখা হয়ে যায়'),
                        $line('Profit after cost, discount, expiry and expenses', 'কেনা দাম, ছাড়, মেয়াদের ক্ষতি আর খরচ বাদ দিয়ে লাভ'),
                        $line('The counter goes on and sends the bills later', 'কাউন্টার চলতে থাকে, বিল পরে নিজেই পৌঁছে যায়'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'eyebrow' => $raw('At the counter', 'কাউন্টারে'),
                    'heading' => $raw('You see which strip to cut', 'কোন পাতা কাটবেন, চোখের সামনে'),
                    'body' => $raw('<p>The customer wants six tablets. The screen draws the strip: two from the one already cut, four from a new one, and the shelf where it lies.</p>', '<p>কাস্টমার চাইলেন ছয়টি ট্যাবলেট। স্ক্রিনেই পাতা আঁকা: কাটা পাতা থেকে দুইটি, নতুন পাতা কেটে চারটি, আর কোন তাকে রাখা আছে।</p>'),
                    'points' => [
                        $line('A whole bill with the keyboard alone', 'মাউস ছাড়াই পুরো বিল'),
                        $line('Type the name in Bangla, in English or misspelt', 'নাম লিখুন বাংলায়, ইংরেজিতে, বানান ভুল হলেও'),
                        $line('Not above the MRP of that batch', 'ওই ব্যাচের MRP-র বেশি দাম লেখা যায় না'),
                    ],
                    'image' => $picture('strips'), 'image_side' => 'right',
                ] + $look],
                ['type' => 'media_text', 'data' => [
                    'eyebrow' => $raw('Expiry', 'মেয়াদ'), 'heading' => $raw('Know it months before the date', 'মেয়াদ শেষের কয়েক মাস আগেই জানুন'),
                    'body' => $raw('<p>A shelf for each month, with what lies on it in Taka. What will not sell in time at today\'s pace is marked, so there is time to return it.</p>', '<p>প্রতি মাসের একটি তাক, তাতে কত টাকার মাল। এখনকার গতিতে যা সময়মতো বিক্রি হবে না তাতে দাগ থাকে, তাই ফেরত দেওয়ার সময় হাতে থাকে।</p>'),
                    'points' => [
                        $line('The batch that ends first is offered first', 'যেটার মেয়াদ আগে শেষ, সেটাই আগে আসে'),
                        $line('An expired batch cannot be sold, also without internet', 'মেয়াদ শেষ ব্যাচ বিক্রি হয় না, ইন্টারনেট না থাকলেও না'),
                        $line('Return to the company or destroy it, with a record', 'কোম্পানিতে ফেরত বা ধ্বংস, দুটোরই রেকর্ড থাকে'),
                    ],
                    'image' => $picture('expiry-near'), 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface', 'eyebrow' => $raw('Registers and papers', 'রেজিস্টার ও কাগজ'),
                    'heading' => $raw('When the inspector comes, one button', 'পরিদর্শক এলে একটি বোতাম'),
                    'body' => $raw('<p>Licences, the pharmacist\'s attendance, registers, temperatures and records of destruction come out as one PDF for the dates you choose.</p>', '<p>লাইসেন্স, ফার্মাসিস্টের হাজিরা, রেজিস্টার, তাপমাত্রা ও ধ্বংসের রেকর্ড: তারিখ বাছলে সব এক PDF-এ বের হয়।</p>'),
                    'points' => [
                        $line('Antibiotic, controlled and prescription registers', 'অ্যান্টিবায়োটিক, নিয়ন্ত্রিত ওষুধ ও প্রেসক্রিপশনের রেজিস্টার'),
                        $line('No line is erased, a mistake gets a correction', 'কোনো লাইন মোছা যায় না, ভুল হলে সংশোধন ওঠে'),
                        $line('A reminder before a licence ends', 'লাইসেন্সের মেয়াদ শেষের আগে মনে করিয়ে দেয়'),
                    ],
                    'image' => $picture('registers-near'), 'image_side' => 'right',
                ]],
                ['type' => 'media_text', 'data' => [
                    'eyebrow' => $raw('For the owner', 'মালিকের জন্য'), 'heading' => $raw('The shop in your pocket', 'দোকান থাকুক পকেটে'),
                    'body' => $raw('<p>Open "Today" on your phone: what was sold, what is left after everything, where the money is and what needs you today.</p>', '<p>ফোনে "আজ" খুলুন: কত বিক্রি, সব বাদ দিয়ে কত রইল, টাকা কোথায় আছে, আর আজ কোনটা দেখতে হবে।</p>'),
                    'points' => [
                        $line('Tap a figure to see how it came about', 'যেকোনো অঙ্কে চাপলে পেছনের হিসাব খোলে'),
                        $line('A large discount or a cancelled bill waits for your yes', 'বড় ছাড় বা বিল বাতিল আপনার হ্যাঁ-র অপেক্ষায় থাকে'),
                        $line('Each of the staff has a PIN and sees only their own work', 'প্রত্যেক কর্মীর আলাদা PIN, দেখেন শুধু নিজের কাজ'),
                    ],
                    'image' => $picture('phones'), 'image_side' => 'left',
                ]],
                ['type' => 'product_features', 'data' => ['background' => 'surface', 'eyebrow' => $raw('All in one', 'এক জায়গায় সব'), 'heading' => $raw('What else you get', 'আরও যা পাচ্ছেন')]],
                ['type' => 'gallery', 'data' => ['eyebrow' => $raw('Real screens', 'আসল স্ক্রিন'), 'heading' => $raw('Look around before you buy', 'কেনার আগে ঘুরে দেখুন'), 'subheading' => $raw('Every shop, person and medicine in the pictures is invented.', 'ছবির দোকান, মানুষ ও ওষুধের নাম সব বানানো।'), 'images' => [
                    $shot('counter', 'The counter: strips, batch and total', 'কাউন্টার: পাতা, ব্যাচ ও মোট'),
                    $shot('expiry', 'The expiry shelves: one shelf for each month', 'মেয়াদের তাক: প্রতি মাসের জন্য একটি তাক'),
                    $shot('profit', 'Real profit: from sales down to what is left', 'আসল লাভ: বিক্রি থেকে ধাপে ধাপে হাতে যা রইল'),
                    $shot('today', 'The owner\'s Today: sales, real profit and what needs a look', 'মালিকের "আজ": বিক্রি, আসল লাভ আর যা দেখতে হবে'),
                    $shot('prescriptions', 'Prescriptions: from arrival to handing over', 'প্রেসক্রিপশনের সারি: আসা থেকে হাতে দেওয়া পর্যন্ত'),
                    $shot('inspection', 'The inspection file: licences, pharmacist and registers in one PDF', 'পরিদর্শনের ফাইল: লাইসেন্স, ফার্মাসিস্ট ও রেজিস্টার এক PDF-এ'),
                    $shot('reports', 'Reports: day by day, with PDF and Excel', 'রিপোর্ট: দিন ধরে, PDF ও Excel সহ'),
                    $shot('shelf-map', 'The map of the shelves: which medicine is where', 'তাকের মানচিত্র: কোন ওষুধ কোথায়'),
                ]]],
                ['type' => 'steps', 'data' => ['background' => 'surface', 'heading' => $raw('Open your shop today', 'আজই নিজের দোকান খুলুন'), 'items' => [
                    ['icon' => 'credit-card', 'title' => $raw('Take the trial or a package', 'ট্রায়াল বা প্যাকেজ নিন'), 'text' => $raw('The trial needs no payment. A package is paid online, and your shop opens right after.', 'ট্রায়ালে টাকা লাগে না। প্যাকেজের টাকা অনলাইনে দিন, তারপরই দোকান খুলে যায়।')],
                    ['icon' => 'clipboard-document-list', 'title' => $raw('Bring your medicines', 'ওষুধ তুলুন'), 'text' => $raw('From your Excel file, or one by one as the goods come in. Batch and expiry go in with them.', 'নিজের Excel ফাইল থেকে, অথবা মাল আসার সঙ্গে একটি একটি করে। ব্যাচ আর মেয়াদও তখনই ওঠে।')],
                    ['icon' => 'banknotes', 'title' => $raw('Start selling', 'বিক্রি শুরু করুন'), 'text' => $raw('Even before the whole stock is in. Memo, stock, register and accounts are written together.', 'সব মাল তোলা শেষ না হলেও চলবে। মেমো, মজুদ, রেজিস্টার ও হিসাব একসঙ্গে লেখা হয়।')],
                ]]],
                ['type' => 'product_pricing', 'data' => ['heading' => $raw('Pick the package that fits your shop', 'দোকানের মাপে প্যাকেজ নিন'), 'subheading' => $raw('Expiry stop, registers and prescription rules are in every package. You pay for size, not for safety.', 'মেয়াদের বাধা, রেজিস্টার ও প্রেসক্রিপশনের নিয়ম সব প্যাকেজেই আছে। দামের তফাত দোকানের আকারে, নিরাপত্তায় নয়।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'lock-closed', 'title' => $raw('Your data stays yours', 'আপনার তথ্য আপনারই থাকে'), 'text' => $raw('If you do not renew, new sales stop after 7 more days. Old bills, registers and the download of your data stay open.', 'নবায়ন না করলে আরও ৭ দিন পর নতুন বিক্রি বন্ধ হয়। পুরোনো বিল, রেজিস্টার আর নিজের সব তথ্য নামানো তখনও খোলা থাকে।')]],
                ['type' => 'product_faq', 'data' => ['heading' => $raw('Before you decide', 'নেওয়ার আগে যা জানতে চান')]],
                ['type' => 'cta', 'data' => ['heading' => $raw('Sell something in the demo shop', 'নমুনা দোকানে একটা বিক্রি করে দেখুন'), 'text' => $raw('No sign-in and nothing to install.', 'login লাগে না, কিছু বসাতেও হয় না।'), 'primary_label' => $raw('Open the demo shop', 'নমুনা দোকান খুলুন'), 'primary_url' => $demo, 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '/pharmacy-software#pricing', 'style' => 'accent']],
            ],
            'features' => [
                $feature('shopping-cart', $raw('What to buy, and from whom', 'কী কিনবেন, কার কাছ থেকে'), $raw('A list from your own sales, with the last price of each supplier. Make an order of it.', 'নিজের বিক্রি দেখে কেনার তালিকা, পাশে গতবারের দাম। সেখান থেকেই অর্ডার।')),
                $feature('truck', $raw('Free goods and company claims', 'ফ্রি মাল ও কোম্পানির দাবি'), $raw('Free strips lower the real cost by themselves. Bonus and return stay open until they are settled.', 'ফ্রি পাতা ধরে আসল কেনা দাম নিজে বের হয়। বোনাস ও ফেরত না মেটা পর্যন্ত খোলা থাকে।')),
                $feature('banknotes', $raw('Dues and payables', 'বাকি ও দেনা'), $raw('Who owes you, whom you owe this week, and which cheque has not cleared yet.', 'কে কত বাকি রেখেছে, এ সপ্তাহে কাকে কত দিতে হবে, কোন চেক এখনো পাস হয়নি।')),
                $feature('clipboard-document-check', $raw('Part of a prescription', 'প্রেসক্রিপশনের আংশিক'), $raw('Gave 10 of 14? The other 4 wait under the patient\'s name.', '১৪টির ১০টি দিলেন? বাকি ৪টি রোগীর নামে জমা থাকে।')),
                $feature('calendar-days', $raw('Regular patients', 'নিয়মিত রোগী'), $raw('See whose monthly medicine is about to run out, before they go elsewhere.', 'কার মাসের ওষুধ শেষ হয়ে আসছে আগেই দেখুন, অন্য দোকানে যাওয়ার আগে।')),
                $feature('chart-bar', $raw('Cash that adds up', 'ক্যাশ মেলে'), $raw('Each shift counts its drawer first and sees the expected sum after.', 'প্রতি শিফটে আগে ড্রয়ার গোনা, তারপর হিসাবের অঙ্ক দেখা।')),
                $feature('building-storefront', $raw('Several branches', 'একাধিক শাখা'), $raw('See what lies in the other branch, send goods across and compare the branches.', 'অন্য শাখায় কী আছে দেখুন, মাল পাঠান, শাখাগুলো পাশাপাশি তুলনা করুন।')),
                $feature('shield-check', $raw('Recall', 'প্রত্যাহার'), $raw('A recalled batch stops in all branches at once.', 'কোনো ব্যাচ প্রত্যাহার হলে সব শাখায় একসঙ্গে বিক্রি আটকে যায়।')),
                $feature('lock-closed', $raw('What the patient told stays closed', 'রোগীর কথা গোপন থাকে'), $raw('Illness, allergy, phone and prescription are kept encrypted. No message ever names a medicine.', 'রোগ, অ্যালার্জি, ফোন ও প্রেসক্রিপশন এনক্রিপ্ট করে রাখা হয়। কোনো বার্তায় ওষুধের নাম যায় না।')),
            ],
            'faqs' => [
                $faq($raw('Can I try it before I pay?', 'টাকা দেওয়ার আগে দেখা যাবে?'), $raw('Yes, in two ways. The demo shop opens without signing in; every visitor uses the same one, so write nothing real there. The free trial gives you a shop of your own with everything in Pro.', 'যাবে, দুইভাবে। নমুনা দোকান login ছাড়াই খোলে; সবাই একই দোকান দেখে, তাই সেখানে আসল তথ্য লিখবেন না। আর ফ্রি ট্রায়ালে Pro-র সব সুবিধাসহ নিজের দোকান পাবেন।')),
                $faq($raw('How do I pay, and when does it start?', 'টাকা কীভাবে দেব, কখন চালু হবে?'), $raw('Pick a package and pay online. Your package starts as soon as the payment is confirmed, and you can open your shop straight away. Nothing is taken by itself when the time is over.', 'প্যাকেজ বেছে অনলাইনে টাকা দিন। পেমেন্ট নিশ্চিত হলেই প্যাকেজ চালু হয়, আর সঙ্গে সঙ্গে দোকান খুলতে পারেন। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
                $faq($raw('What happens when the internet goes?', 'ইন্টারনেট চলে গেলে কী হবে?'), $raw('A counter that has been opened before keeps selling. Its bills go up by themselves when the line is back.', 'যে কাউন্টার আগে একবার খোলা হয়েছে সেটি বিক্রি চালিয়ে যায়। লাইন ফিরলে বিলগুলো নিজে থেকেই চলে যায়।')),
                $faq($raw('Is the list of medicines in it already?', 'ওষুধের তালিকা কি আগে থেকেই দেওয়া আছে?'), $raw('Not yet. You bring your own list from Excel or add medicines as the goods come in. You see every faulty line before it is saved, and until something of it is sold, one press takes the whole file back.', 'এখনো নেই। নিজের তালিকা Excel থেকে আনবেন, অথবা মাল আসার সঙ্গে যোগ করবেন। জমা হওয়ার আগেই ভুল লাইন দেখা যায়, আর সেখান থেকে কিছু বিক্রি হওয়ার আগে পর্যন্ত এক চাপে পুরো ফাইল ফিরিয়ে নেওয়া যায়।')),
                $faq($raw('Does it tell the dose or check interactions?', 'এটা কি ডোজ বলে বা ওষুধের মিথস্ক্রিয়া ধরে?'), $raw('It never makes up a dose. Interactions are not checked at present, because that needs a licensed data set, and the counter says so on the screen. It does warn when the same ingredient is on a bill twice. The decision stays with your pharmacist.', 'ডোজ কখনো বানিয়ে বলে না। মিথস্ক্রিয়া যাচাই এখন চালু নেই, কারণ তার জন্য লাইসেন্স করা তথ্যভাণ্ডার লাগে, আর কাউন্টারের স্ক্রিনেই সেটা লেখা থাকে। একই উপাদান এক বিলে দুবার পড়লে জানায়। সিদ্ধান্ত আপনার ফার্মাসিস্টের।')),
                $faq($raw('Will it work with my printer and scanner?', 'আমার প্রিন্টার ও স্ক্যানারে চলবে?'), $raw('Memos print from the browser in 58 mm, 80 mm, A5 and A4, and a scanner that types like a keyboard is enough. Print a memo from the demo shop on your own printer before you buy.', 'মেমো browser থেকেই ৫৮ মিমি, ৮০ মিমি, A5 ও A4 মাপে ছাপা হয়, আর কীবোর্ডের মতো লেখে এমন স্ক্যানার হলেই চলে। কেনার আগে নমুনা দোকান থেকে নিজের প্রিন্টারে একটি মেমো ছেপে দেখুন।')),
                $faq($raw('Is following the software enough for the law?', 'সফটওয়্যার মানলেই কি আইন মানা হয়ে যায়?'), $raw('It keeps the registers and stops sales that need a prescription, but the responsibility stays with the shop. Check with your pharmacist and the drug administration what your licence asks for.', 'এটি রেজিস্টার রাখে আর প্রেসক্রিপশন ছাড়া যা বেচা যায় না তা আটকায়, তবে দায়িত্ব দোকানেরই। আপনার লাইসেন্সে কী কী লাগে তা ফার্মাসিস্ট ও ঔষধ প্রশাসনের কাছে মিলিয়ে নিন।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that new sales stop, but everything old, the registers and the download of your own data stay open.', 'আরও ৭ দিন সময় পাবেন। এরপর নতুন বিক্রি বন্ধ থাকে, কিন্তু পুরোনো সবকিছু, রেজিস্টার ও নিজের তথ্য নামানো চালু থাকে।')),
                $faq($raw('Who sees the data of my shop?', 'আমার দোকানের তথ্য কে দেখে?'), $raw('You and the staff you allow. Support can look only after you agree, for 24 hours, without changing anything, and patient data stays covered.', 'আপনি ও যাদের অনুমতি দেবেন তারা। সাপোর্ট দেখতে পারে শুধু আপনি রাজি হলে, ২৪ ঘণ্টার জন্য, কিছু না বদলে। রোগীর তথ্য তখনও ঢাকা থাকে।')),
            ],
            'seo' => ['title' => $raw('Pharmacy software in Bangladesh: expiry, registers, real profit', 'ফার্মেসি সফটওয়্যার: মেয়াদ, রেজিস্টার ও আসল লাভ'), 'description' => $raw(
                'Pharmacy software for Bangladesh. Stops expired batches, writes the registers with the bill, shows the real profit and sells without internet. Free for 7 days, demo without sign-in.',
                'বাংলাদেশের ফার্মেসির সফটওয়্যার। মেয়াদ শেষ ব্যাচ আটকায়, বিলের সঙ্গে রেজিস্টার লেখে, আসল লাভ দেখায়, ইন্টারনেট ছাড়াও বিক্রি চলে। ৭ দিন ফ্রি, login ছাড়াই ডেমো।',
            )],
        ];
    }
};
