<?php

use App\Support\Menu;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The sales page of Production & Wages, written to sell: what goes wrong with a khata, what the software does about it on its
 * real screens, a sample factory anyone can work in, the packages and the questions. The sample factory runs in the visitor's
 * own browser (apps/demo of the tool), so it needs no server and nothing written there leaves the visitor's computer.
 *
 * Each part is replaced only while it is still the text of 2026_12_24_200000. What an administrator changed stays.
 */
return new class extends Migration
{
    private const CODE = 'geckox-karkhana';

    private const DEMO = 'https://geckox.net/factory-demo/';

    /** Fingerprints of the first texts. */
    private const FIRST = ['tagline' => '14b4c1627be4b46dd9f053aa8bbf0da7', 'landing' => '435ead75fcbee53ad24e3890fb7f0941', 'faqs' => '27f825eb2ee3d1fff65c8b93cd11e7b1'];

    public function up(): void
    {
        $product = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($product === null) {
            return;
        }
        $set = [];
        foreach ($this->content() as $column => $value) {
            $first = self::FIRST[$column] ?? null;
            if ($first === null ? blank($product->$column) : self::print($product->$column) === $first) {
                $set[$column] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
            }
        }
        $set === [] || DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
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
        $step = fn (string $icon, array $title, array $text): array => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer): array => compact('question', 'answer');
        $picture = fn (string $name): string => '/images/tools/'.self::CODE."/$name.jpg";
        $shot = fn (string $name, string $en, string $bn): array => ['image' => $picture($name), 'caption' => $raw($en, $bn)];
        $body = fn (string $en, string $bn): array => $raw("<p>$en</p>", "<p>$bn</p>");

        return [
            'cover' => $picture('cover'),
            'demo_url' => self::DEMO,
            'tagline' => $raw(
                'Who made how many pieces, who gets how much, and what each piece really cost. Worked out by itself, from the day\'s entries.',
                'কে কত পিস বানাল, কে কত মজুরি পাবে, আর এক পিসে আসলে কত খরচ। দিনের কাজ লিখলেই হিসাব নিজে তৈরি।',
            ),
            'landing' => [
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $raw('Does wage day still end in an argument?', 'মজুরির দিনে এখনো কি হিসাব নিয়ে তর্ক হয়?'),
                    'before_label' => $raw('With a khata', 'খাতায় হিসাব রাখলে'), 'after_label' => $raw('With Production & Wages', 'উৎপাদন ও মজুরিতে'),
                    'problems' => [
                        $line('Half a night goes into adding up one week of wages', 'এক সপ্তাহের মজুরি যোগ করতেই রাত পার'),
                        $line('A worker says "I made more", and nobody can show the count', 'শ্রমিক বলে "আমি আরও বেশি করেছি", প্রমাণ দেখানো যায় না'),
                        $line('An advance is given, then forgotten on wage day', 'অগ্রিম দেওয়া হয়, মজুরির দিনে কাটতে মনে থাকে না'),
                        $line('The buyer calls, and only then you look for the lot', 'ক্রেতা ফোন করলে তখন খোঁজা শুরু, মাল কোন ধাপে'),
                        $line('The order is finished, the profit is a guess', 'অর্ডার শেষ, কিন্তু লাভ কত হলো সেটা আন্দাজ'),
                    ],
                    'solutions' => [
                        $line('Wages of the whole factory in one press', 'এক চাপে পুরো কারখানার মজুরি তৈরি'),
                        $line('The slip shows date, work, pieces and rate', 'স্লিপে লেখা থাকে কোন কাজ, কত পিস, কত রেট'),
                        $line('Advances are cut in instalments by themselves', 'অগ্রিমের কিস্তি নিজে থেকেই কাটে'),
                        $line('The board shows each lot, its step and what is stuck', 'বোর্ডে দেখা যায় কোন লট কোন ধাপে, কোথায় আটকে'),
                        $line('The real cost of one piece, lot by lot', 'লট ধরে প্রতি পিসের আসল খরচ'),
                    ],
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface',
                    'heading' => $raw('A slip nobody argues with', 'এমন স্লিপ, যা নিয়ে তর্ক হয় না'),
                    'body' => $body('Every line says which work, how many pieces, at what rate. Print all slips together, on A4, A5 or small receipt paper.', 'প্রতিটি লাইনে লেখা থাকে কোন কাজ, কত পিস আর কত রেট। সব শ্রমিকের স্লিপ একসাথে ছাপুন, A4, A5 বা ছোট রসিদের কাগজে।'),
                    'image' => $picture('slip'), 'image_side' => 'right',
                    'button_label' => $raw('See the slips in the sample factory', 'নমুনা কারখানায় স্লিপ দেখুন'), 'button_url' => self::DEMO,
                ]],
                ['type' => 'media_text', 'data' => [
                    'heading' => $raw('The count goes in where the work is done', 'কাজ যেখানে, হিসাবও সেখানেই'),
                    'body' => $body('The supervisor picks the worker and writes the pieces on a phone. With the Android app this also works without internet; it is sent when the line is back.', 'সুপারভাইজার ফোনে শ্রমিক বেছে কত পিস লেখেন, শেষ। Android অ্যাপে নেট ছাড়াও লেখা যায়, নেট এলে নিজে থেকেই চলে যায়।'),
                    'image' => $picture('phones'), 'image_side' => 'left',
                ]],
                ['type' => 'media_text', 'data' => [
                    'background' => 'surface',
                    'heading' => $raw('See what is stuck before the buyer calls', 'ক্রেতার ফোনের আগেই জানুন কোথায় আটকে'),
                    'body' => $body('Each lot stands at its step, with the pieces that are left. A lot that stopped turns red and says why.', 'প্রতিটি লট তার ধাপে দাঁড়িয়ে, পাশে কত পিস বাকি। কোনো লট থেমে গেলে লাল হয়ে কারণসহ দেখায়।'),
                    'image' => $picture('board'), 'image_side' => 'right',
                ]],
                ['type' => 'cta', 'data' => ['style' => 'accent',
                    'heading' => $raw('Do not take our word for it. Work in it.', 'শুনে নয়, নিজে চালিয়ে বিশ্বাস করুন'),
                    'text' => $raw('A sample factory with a month of attendance, work and wages is open for you. No account, no payment, nothing to install.', 'এক মাসের হাজিরা, কাজ ও মজুরি ভরা একটি নমুনা কারখানা খোলা আছে। account, টাকা বা ইনস্টল কিছুই লাগবে না।'),
                    'primary_label' => $raw('Enter the sample factory', 'নমুনা কারখানায় ঢুকুন'), 'primary_url' => self::DEMO,
                    'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '/factory-production-wages#pricing',
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('Everything a small factory needs', 'ছোট কারখানার যা যা লাগে, সব এক জায়গায়')]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $raw('Real screens, with an invented factory', 'আসল স্ক্রিন, বানানো কারখানা'), 'images' => [
                    $shot('wages', 'Wages of the week: big changes from last time are marked', 'সপ্তাহের মজুরি: গতবারের চেয়ে অনেক আলাদা হলে চিহ্ন থাকে'),
                    $shot('attendance', 'The attendance book of the month', 'মাসের হাজিরা খাতা'),
                    $shot('orders', 'Orders: how much is done and what may be late', 'অর্ডার: কত হয়েছে আর কোনটি দেরি হতে পারে'),
                    $shot('cost', 'What one piece really cost, lot by lot', 'লট ধরে প্রতি পিসের আসল খরচ'),
                ]]],
                ['type' => 'product_pricing', 'data' => ['heading' => $raw('Choose your package', 'আপনার প্যাকেজ বেছে নিন'), 'text' => $raw('Phone, computer or both, by the number of workers. Every package has all features.', 'ফোনে, কম্পিউটারে, নাকি দুটোতেই? শ্রমিকের সংখ্যা অনুযায়ী প্যাকেজ, সবগুলোতেই সব ফিচার।')]],
                ['type' => 'steps', 'data' => ['background' => 'surface', 'heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    $step('building-storefront', $raw('Choose your kind of factory', 'কারখানার ধরন বাছুন'), $raw('The usual steps of the work are ready.', 'কাজের সাধারণ ধাপগুলো তৈরি থাকে।')),
                    $step('users', $raw('Add workers and rates', 'শ্রমিক ও রেট দিন'), $raw('Write the names, or bring them from Excel.', 'নাম লিখুন, অথবা Excel থেকে তুলুন।')),
                    $step('banknotes', $raw('Enter work, see the slip', 'কাজ লিখুন, স্লিপ দেখুন'), $raw('The first slip is ready on the same day.', 'প্রথম স্লিপ সেদিনই দেখা যায়।')),
                ]]],
                ['type' => 'product_faq', 'data' => []],
            ],
            'faqs' => [
                $faq($raw('Can I try it before I buy?', 'কেনার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The sample factory opens at once in your browser, without an account. Write attendance, enter work, make wages and print slips. It is a sample, so what you write there is not kept.', 'যাবে। নমুনা কারখানাটি এখনই আপনার ব্রাউজারে খুলবে, account লাগবে না। হাজিরা দিন, কাজ লিখুন, মজুরি বানান, স্লিপ ছাপুন। এটি নমুনা, তাই সেখানে লেখা তথ্য জমা থাকে না।')),
                $faq($raw('Which factories is it for?', 'কোন কারখানার জন্য?'), $raw('Small factories that make things step by step: sewing and subcontract, shoes and bags, and others. You choose your kind at the start and change the steps as you like.', 'ধাপে ধাপে কাজ হয় এমন ছোট কারখানা: সেলাই ও সাব-কন্ট্রাক্ট, জুতা ও ব্যাগ এবং অন্যান্য। শুরুতে ধরন বাছবেন, ধাপগুলো নিজের মতো বদলানো যায়।')),
                $faq($raw('Mobile or cloud: which one do I need?', 'মোবাইল না ক্লাউড, কোনটি নেব?'), $raw('Both hold the same records. Mobile is for the Android app, cloud is for the browser of a computer or any phone. You can add the other one later.', 'দুটোতে একই হিসাব। মোবাইল মানে Android ফোনের অ্যাপ, ক্লাউড মানে কম্পিউটার বা যেকোনো ফোনের ব্রাউজার। পরে অন্যটিও যোগ করা যায়।')),
                $faq($raw('Do my workers need a phone?', 'শ্রমিকদের কি ফোন লাগবে?'), $raw('No. The owner or supervisor writes the work. A worker can get the slip on paper.', 'না। কাজ লেখেন মালিক বা সুপারভাইজার। শ্রমিক কাগজে স্লিপ পেতে পারেন।')),
                $faq($raw('Will my supervisor see salaries and profit?', 'সুপারভাইজার কি বেতন বা লাভ দেখে ফেলবে?'), $raw('No. A supervisor sees only the attendance and work of their own team.', 'না। সুপারভাইজার শুধু নিজের দলের হাজিরা ও কাজ দেখে।')),
                $faq($raw('I keep my records in Excel. Can I bring them?', 'আমার হিসাব Excel-এ। আনা যাবে?'), $raw('Yes. The list of workers can be brought from Excel, also when it was written in Bijoy.', 'হ্যাঁ। শ্রমিকের তালিকা Excel থেকে তোলা যায়, বিজয়ে লেখা হলেও।')),
                $faq($raw('What happens when the package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still see and export everything. New entries start again when you renew.', 'আগের সব হিসাব দেখা ও নামানো যাবে। নবায়ন করলে নতুন এন্ট্রি আবার চালু হবে।')),
            ],
        ];
    }
};
