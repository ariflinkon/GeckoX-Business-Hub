<?php

use App\Support\Menu;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The factory's sales page for the day the sale opens: the same order as the other online tools (2026_12_27_100000), with the
 * free trial at the end and the questions about paying. Run it when the tool has given its prices; before that its page only
 * takes enquiries, and a button for the free trial would lead nowhere.
 *
 * Each part is replaced only while it is still the text of 2026_12_26_120000. What an administrator changed stays.
 */
return new class extends Migration
{
    private const CODE = 'geckox-karkhana';

    private const DEMO = 'https://geckox.net/factory-demo/';

    /** Fingerprints of the texts before this one. */
    private const BEFORE = ['tagline' => '2c4ecb04fc1f98bb487692e24e01ad97', 'landing' => 'f1c3148ba8d246e392a033e5c8c6a1ba', 'faqs' => 'bace3cba38df2909934b96ddea6f6e24'];

    public function up(): void
    {
        $product = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($product === null) {
            return;
        }
        $set = [];
        foreach ($this->content() as $column => $value) {
            if (self::print($product->$column) === self::BEFORE[$column]) {
                $set[$column] = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
        }
        $set === [] || DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        Menu::flush();
        PageCache::flush();
    }

    public function down(): void
    {
        // Texts. Nothing depends on the earlier ones.
    }

    /** The form of the admin adds its empty fields when it saves, so only what holds something counts. */
    private static function print(?string $json): string
    {
        return md5(json_encode(self::filled(json_decode((string) $json, true)), JSON_UNESCAPED_UNICODE));
    }

    private static function filled(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $value = array_filter(array_map(self::filled(...), $value), fn ($v) => ! in_array($v, [null, '', false, []], true));
        array_is_list($value) || ksort($value);

        return $value;
    }

    /** @return array<string, mixed> */
    private function content(): array
    {
        $t = fn (string $en, string $bn): array => ['en' => $en, 'bn' => $bn];
        $line = fn (string $en, string $bn): array => ['text' => $t($en, $bn)];
        $ask = fn (array $question, array $answer): array => compact('question', 'answer');
        $picture = fn (string $name): string => '/images/tools/'.self::CODE."/$name.jpg";
        $shot = fn (string $name, string $en, string $bn): array => ['image' => $picture($name), 'caption' => $t($en, $bn)];
        $show = fn (string $image, bool $right, array $heading, array $body, array $points): array => ['type' => 'media_text', 'data' => [
            'background' => $right ? 'surface' : 'paper', 'heading' => $heading, 'body' => ['en' => "<p>{$body['en']}</p>", 'bn' => "<p>{$body['bn']}</p>"],
            'points' => $points, 'image' => $picture($image), 'image_whole' => true, 'image_side' => $right ? 'right' : 'left',
        ]];
        $step = fn (string $icon, array $title, array $text): array => compact('icon', 'title', 'text');

        return [
            'tagline' => $t(
                'Write the day\'s work, and the wages are ready. See who made how many pieces, which order is stuck, and what one piece really cost.',
                'দিনের কাজ লিখুন, মজুরির হিসাব নিজে তৈরি। কে কত পিস বানাল, কোন অর্ডার কোথায় আটকে আর এক পিসে আসলে কত খরচ, সব এক জায়গায়।',
            ),
            'landing' => [
                ['type' => 'problem_solution', 'data' => [
                    'heading' => $t('Does wage day still end in an argument?', 'মজুরির দিনে এখনো কি হিসাব নিয়ে তর্ক হয়?'),
                    'before_label' => $t('With a khata', 'খাতায় হিসাব রাখলে'), 'after_label' => $t('With this software', 'এই সফটওয়্যারে'),
                    'problems' => [
                        $line('Half a night goes into adding up one week of wages', 'এক সপ্তাহের মজুরি যোগ করতেই রাত পার'),
                        $line('A worker says "I made more", and nobody can show the count', 'শ্রমিক বলে "আমি আরও বেশি করেছি", প্রমাণ দেখানো যায় না'),
                        $line('An advance is given, then forgotten on wage day', 'অগ্রিম দেওয়া হয়, মজুরির দিনে কাটতে মনে থাকে না'),
                        $line('The buyer calls, and only then you look for the lot', 'ক্রেতা ফোন করলে তখন খোঁজা শুরু, মাল কোন ধাপে'),
                        $line('The order is finished, the profit is a guess', 'অর্ডার শেষ, কিন্তু লাভ কত হলো সেটা আন্দাজ'),
                    ],
                    'solutions' => [
                        $line('Wages of the whole factory in one press', 'এক চাপে পুরো কারখানার মজুরি তৈরি'),
                        $line('The slip shows the work, the pieces and the rate', 'স্লিপে লেখা থাকে কোন কাজ, কত পিস, কত রেট'),
                        $line('Advances are cut in instalments by themselves', 'অগ্রিমের কিস্তি নিজে থেকেই কাটে'),
                        $line('The board shows each lot, its step and what is stuck', 'বোর্ডে দেখা যায় কোন লট কোন ধাপে, কোথায় আটকে'),
                        $line('The real cost of one piece, lot by lot', 'লট ধরে প্রতি পিসের আসল খরচ'),
                    ],
                ]],
                $show('slip', true, $t('A slip nobody argues with', 'এমন স্লিপ, যা নিয়ে তর্ক হয় না'),
                    $t('Every line says which work, how many pieces and at what rate. The worker sees where each Taka came from.', 'প্রতিটি লাইনে লেখা থাকে কোন কাজ, কত পিস আর কত রেট। কোন টাকা কোথা থেকে এল, শ্রমিক নিজেই দেখতে পান।'), [
                        $line('Piece, daily, hourly or monthly wages', 'পিস, দৈনিক, ঘণ্টা বা মাসিক, সব ধরনের মজুরি'),
                        $line('Print all slips together, on A4, A5 or small receipt paper', 'সবার স্লিপ একসাথে ছাপুন, A4, A5 বা ছোট রসিদের কাগজে'),
                        $line('Names with an unusual amount stand at the top before you pay', 'কারও টাকা গতবারের চেয়ে অনেক আলাদা হলে দেওয়ার আগেই চোখে পড়ে'),
                    ]),
                $show('phones', false, $t('The count goes in where the work is done', 'কাজ যেখানে, হিসাবও সেখানেই'),
                    $t('The supervisor picks the worker and writes the pieces on a phone. That is all.', 'সুপারভাইজার ফোনে শ্রমিক বেছে কত পিস লেখেন, ব্যস।'), [
                        $line('The Android app also works without internet and sends the work later', 'Android অ্যাপে নেট ছাড়াও লেখা যায়, নেট এলে নিজে থেকেই চলে যায়'),
                        $line('A supervisor sees the work of the own team, never wages or profit', 'সুপারভাইজার শুধু নিজের দলের কাজ দেখেন, মজুরি বা লাভ নয়'),
                    ]),
                $show('board', true, $t('See what is stuck before the buyer calls', 'ক্রেতার ফোনের আগেই জানুন কোথায় আটকে'),
                    $t('Each lot stands at its step, with the pieces that are left.', 'প্রতিটি লট তার ধাপে দাঁড়িয়ে, পাশে কত পিস বাকি।'), [
                        $line('A lot that stopped turns red and says why', 'কোনো লট থেমে গেলে লাল হয়ে কারণসহ দেখায়'),
                        $line('Deliveries that may be late are marked in time', 'কোন ডেলিভারি দেরি হতে পারে, আগেই চিহ্ন থাকে'),
                    ]),
                ['type' => 'cta', 'data' => ['style' => 'accent',
                    'heading' => $t('Do not take our word for it. Work in it.', 'শুনে নয়, নিজে চালিয়ে বিশ্বাস করুন'),
                    'text' => $t('A sample factory with a month of attendance, work and wages is open for you. No account, no payment, nothing to install.', 'এক মাসের হাজিরা, কাজ ও মজুরি ভরা একটি নমুনা কারখানা খোলা আছে। account, টাকা বা ইনস্টল কিছুই লাগবে না।'),
                    'primary_label' => $t('Enter the sample factory', 'নমুনা কারখানায় ঢুকুন'), 'primary_url' => self::DEMO,
                ]],
                ['type' => 'product_features', 'data' => ['heading' => $t('From attendance to profit, nothing left out', 'হাজিরা থেকে লাভ, কিছুই বাদ নেই')]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $t('Real screens, with an invented factory', 'আসল স্ক্রিন, বানানো কারখানা'), 'images' => [
                    $shot('wages', 'Wages of the week: big changes from last time are marked', 'সপ্তাহের মজুরি: গতবারের চেয়ে অনেক আলাদা হলে চিহ্ন থাকে'),
                    $shot('attendance', 'The attendance book of the month', 'মাসের হাজিরা খাতা'),
                    $shot('orders', 'Orders: how much is done and what may be late', 'অর্ডার: কত হয়েছে আর কোনটি দেরি হতে পারে'),
                    $shot('cost', 'What one piece really cost, lot by lot', 'লট ধরে প্রতি পিসের আসল খরচ'),
                ]]],
                ['type' => 'steps', 'data' => ['heading' => $t('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
                    $step('building-storefront', $t('Choose your kind of factory', 'কারখানার ধরন বাছুন'), $t('The usual steps of the work are ready.', 'কাজের সাধারণ ধাপগুলো তৈরি থাকে।')),
                    $step('users', $t('Add workers and rates', 'শ্রমিক ও রেট দিন'), $t('Write the names, or bring them from Excel.', 'নাম লিখুন, অথবা Excel থেকে তুলুন।')),
                    $step('banknotes', $t('Enter work, see the slip', 'কাজ লিখুন, স্লিপ দেখুন'), $t('The first slip is ready on the same day.', 'প্রথম স্লিপ সেদিনই দেখা যায়।')),
                ]]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $t('Pay by the size of your factory', 'কারখানা যত বড়, খরচ তত'),
                    'subheading' => $t('Phone, computer or both. Every package has all features and accounts for all your staff.', 'ফোনে, কম্পিউটারে, নাকি দুটোতেই? সব প্যাকেজেই সব ফিচার, আর সব কর্মচারীর জন্য আলাদা account।')]],
                ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $t('Your records stay yours', 'আপনার হিসাব আপনারই থাকবে'),
                    'text' => $t('When a package ends, nothing is deleted. You can still see and export everything, and go on when you renew.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। আগের সব হিসাব দেখা ও নামানো যায়, নবায়ন করলে আবার কাজ চলবে।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['style' => 'primary',
                    'heading' => $t('Make this week\'s wages here', 'এই সপ্তাহের মজুরি এখানেই বানিয়ে দেখুন'),
                    'text' => $t('Phone app and web are both open in the free trial, for up to 25 workers.', 'ফ্রি ট্রায়ালে মোবাইল অ্যাপ ও ওয়েব দুটোই খোলা, ২৫ জন শ্রমিক পর্যন্ত।'),
                    'primary_label' => $t('Start free for 7 days', '৭ দিন ফ্রি চালান'), 'primary_url' => '#trial',
                    'secondary_label' => $t('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing',
                ]],
            ],
            'faqs' => [
                $ask($t('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $t('Yes. The first 7 days are free with your own workers, up to 25. No payment is taken to begin, and nothing is charged when they end. To look around first, open the sample factory; it needs no account.', 'যাবে। প্রথম ৭ দিন ফ্রি, নিজের শ্রমিকদের নাম দিয়েই, ২৫ জন পর্যন্ত। শুরু করতে টাকা লাগে না, মেয়াদ শেষে নিজে থেকে কোনো টাকাও কাটে না। আগে শুধু ঘুরে দেখতে চাইলে নমুনা কারখানাটি খুলুন, account লাগবে না।')),
                $ask($t('Which factories is it for?', 'কোন কারখানার জন্য?'), $t('Small factories that make things step by step: sewing and subcontract, shoes and bags, and others. You choose your kind at the start and change the steps as you like.', 'ধাপে ধাপে কাজ হয় এমন ছোট কারখানা: সেলাই ও সাব-কন্ট্রাক্ট, জুতা ও ব্যাগ এবং অন্যান্য। শুরুতে ধরন বাছবেন, ধাপগুলো নিজের মতো বদলানো যায়।')),
                $ask($t('Mobile or cloud: which one do I need?', 'মোবাইল না ক্লাউড, কোনটি নেব?'), $t('Both hold the same records. Mobile is for the Android app. Cloud is for the browser of a computer or any phone, iPhone too. You can add the other one later and pay only the difference.', 'দুটোতে একই হিসাব। মোবাইল মানে Android ফোনের অ্যাপ। ক্লাউড মানে কম্পিউটার বা যেকোনো ফোনের ব্রাউজার, iPhone-ও। পরে অন্যটি যোগ করলে শুধু বাকি দিনের পার্থক্যটুকু দেবেন।')),
                $ask($t('Where do I get the Android app?', 'Android অ্যাপ কোথায় পাব?'), $t('Begin the trial or a package that includes the app. The software then shows the link to download it.', 'ট্রায়াল বা অ্যাপসহ প্যাকেজ শুরু করলে সফটওয়্যারের ভেতরেই নামানোর লিংক পাবেন।')),
                $ask($t('Do my workers need a phone?', 'শ্রমিকদের কি ফোন লাগবে?'), $t('No. The owner or supervisor writes the work. A worker can get the slip on paper.', 'না। কাজ লেখেন মালিক বা সুপারভাইজার। শ্রমিক কাগজে স্লিপ পেতে পারেন।')),
                $ask($t('Will my supervisor see salaries and profit?', 'সুপারভাইজার কি বেতন বা লাভ দেখে ফেলবে?'), $t('No. A supervisor sees only the attendance and work of their own team.', 'না। সুপারভাইজার শুধু নিজের দলের হাজিরা ও কাজ দেখে।')),
                $ask($t('I keep my records in Excel. Can I bring them?', 'আমার হিসাব Excel-এ। আনা যাবে?'), $t('Yes. The list of workers can be brought from Excel, also when it was written in Bijoy.', 'হ্যাঁ। শ্রমিকের তালিকা Excel থেকে তোলা যায়, বিজয়ে লেখা হলেও।')),
                $ask($t('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $t('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
                $ask($t('What happens when the package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $t('You can still see and export everything. New entries start again when you renew.', 'আগের সব হিসাব দেখা ও নামানো যাবে। নবায়ন করলে নতুন এন্ট্রি আবার চালু হবে।')),
                $ask($t('Who helps me if I get stuck?', 'কোথাও আটকে গেলে কে সাহায্য করবে?'), $t('Call or write to us on WhatsApp, in Bangla or English.', 'আমাদের ফোন করুন বা WhatsApp-এ লিখুন, বাংলা বা ইংরেজিতে।')),
            ],
        ];
    }
};
