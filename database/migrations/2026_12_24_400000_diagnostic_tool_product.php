<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Diagnostic & Clinic under Products, Cloud software: product page /diagnostic-clinic-software, three packages in three sizes for 1, 6 and 12
 * months, and a 14-day free trial with everything on. No price is written here: every package is off sale until an administrator fills the
 * table in Admin → Catalog → the product → Prices. The product is made hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-diag';

    private const SLUG = 'diagnostic-clinic-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Diagnostic & Clinic';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $picture = fn (string $name) => '/images/tools/'.self::CODE."/$name.jpg";
        $demo = rtrim((string) config('tools.'.self::CODE.'.url'), '/').'/demo';

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'medical')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Diagnostic & Clinic', 'ডায়াগনস্টিক ও ক্লিনিক')),
            'tagline' => $json($raw(
                'From the bill to the signed report: tests, samples, doctors, beds and accounts of a diagnostic centre or small clinic.',
                'বিল থেকে সই করা রিপোর্ট পর্যন্ত: ডায়াগনস্টিক সেন্টার ও ছোট ক্লিনিকের টেস্ট, নমুনা, ডাক্তার, বেড ও হিসাব।',
            )),
            'features' => $json([
                $feature('receipt-percent', $raw('A bill in one line', 'এক লাইনে পুরো বিল'), $raw('Type the phone number and short names of the tests. Price, tubes and the time of delivery come by themselves.', 'ফোন নম্বর আর টেস্টের ছোট নাম লিখুন। দাম, টিউব ও ডেলিভারির সময় নিজে থেকেই আসে।')),
                $feature('beaker', $raw('No sample goes missing', 'নমুনা হারায় না'), $raw('Every tube has a barcode. You see where it is, how long it has waited and who had it last.', 'প্রতিটি টিউবে বারকোড। কোথায় আছে, কতক্ষণ ধরে, শেষ কার হাতে ছিল, সব দেখা যায়।')),
                $feature('shield-exclamation', $raw('Stops before a mistake leaves', 'ভুল বের হওয়ার আগেই থামে'), $raw('A dangerous result, a big jump from last time or a wrong unit is held until somebody has checked it.', 'বিপজ্জনক ফল, আগের চেয়ে বড় পার্থক্য বা ভুল একক কেউ দেখে না নেওয়া পর্যন্ত আটকে থাকে।')),
                $feature('document-check', $raw('Signed by your own doctors', 'সই আপনার ডাক্তারের'), $raw('Only a qualified signer approves. A corrected report keeps the old one beside it.', 'শুধু যোগ্য স্বাক্ষরকারী অনুমোদন দেন। সংশোধন করলে আগের রিপোর্টও পাশে থাকে।')),
                $feature('scale', $raw('Which test really pays', 'কোন টেস্টে আসলে লাভ'), $raw('Reagent, waste, doctor\'s share and discount are taken off, test by test.', 'রিএজেন্ট, নষ্ট, ডাক্তারের ভাগ ও ছাড় বাদ দিয়ে টেস্ট ধরে লাভ।')),
                $feature('home-modern', $raw('Beds, medicines and operations', 'বেড, ওষুধ ও অপারেশন'), $raw('For a small clinic: a map of beds, the medicine round, the operation list and one bill at the end.', 'ছোট ক্লিনিকের জন্য: বেডের নকশা, ওষুধের রাউন্ড, OT তালিকা আর শেষে এক বিল।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I try it before I open an account?', 'অ্যাকাউন্ট খোলার আগে দেখা যাবে?'), $raw('Yes. The demo centre opens without signing in and holds only invented patients.', 'যাবে। নমুনা সেন্টার login ছাড়াই খোলে, আর সেখানে সব রোগী বানানো।')),
                $faq($raw('What happens when the internet goes?', 'ইন্টারনেট চলে গেলে কী হবে?'), $raw('A counter that is already open goes on billing and printing, and the bills go up when the line is back. Approving a report waits for the internet.', 'খোলা কাউন্টারে বিল ও ছাপা চলতে থাকে, লাইন ফিরলে বিলগুলো নিজে উঠে যায়। রিপোর্টের অনুমোদন ইন্টারনেট ফেরা পর্যন্ত বন্ধ থাকে।')),
                $faq($raw('Does it diagnose or suggest medicines?', 'এটা কি রোগ ধরে বা ওষুধ বলে দেয়?'), $raw('No. It marks a result as high or low by the ranges your own laboratory has set. The doctor decides.', 'না। আপনার ল্যাবের বসানো মাত্রা ধরে শুধু বেশি বা কম দেখায়। সিদ্ধান্ত ডাক্তারের।')),
                $faq($raw('Will my machine connect?', 'আমার যন্ত্র কি যুক্ত হবে?'), $raw('Machines that send ASTM or HL7 over a cable or the network can. Every model must first be tried on your own machine, and typing the results always works.', 'যে যন্ত্র তার বা নেটওয়ার্কে ASTM কিংবা HL7 পাঠায় সেগুলো যুক্ত করা যায়। আগে আপনার যন্ত্রে মিলিয়ে দেখতে হবে। হাতে ফল লেখা সবসময় চলে।')),
                $faq($raw('What if we make more bills than our size?', 'আকারের চেয়ে বেশি বিল হলে?'), $raw('The counter does not stop. You are told, and choose a bigger size at the next renewal.', 'কাউন্টার থামবে না। আপনাকে জানানো হবে, পরের নবায়নে বড় আকার নেবেন।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that new bills stop, but reports of samples already taken, admitted patients, links of patients and the download of your data go on.', 'আরও ৭ দিন সময় পাবেন। এরপর নতুন বিল বন্ধ হয়, কিন্তু আগে নেওয়া নমুনার রিপোর্ট, ভর্তি রোগী, রোগীর লিংক ও নিজের তথ্য নামানো চলে।')),
                $faq($raw('Who sees the data of patients?', 'রোগীর তথ্য কে দেখে?'), $raw('Only your own staff, each as far as their work needs. Names, phones and results are kept encrypted. Support sees no patient, also not with your permission.', 'শুধু আপনার কর্মীরা, যাঁর কাজে যতটুকু লাগে। নাম, ফোন ও ফল এনক্রিপ্ট করে রাখা হয়। সাপোর্টের লোক রোগীর কিছুই দেখেন না, আপনার অনুমতি থাকলেও না।')),
            ]),
            'landing' => $json([
                ['type' => 'media_text', 'data' => [
                    'heading' => $raw('Type one line, the bill is done', 'এক লাইন লিখুন, বিল শেষ'),
                    'body' => $raw('<p>The phone number and the short names of the tests go in one line. The patient, the prices, the tubes and the time of delivery come while you type, and the mouse is never needed.</p>', '<p>ফোন নম্বর আর টেস্টের ছোট নাম এক লাইনে। লিখতে লিখতেই রোগী, দাম, টিউব ও ডেলিভারির সময় এসে যায়। মাউস ধরতে হয় না।</p>'),
                    'image' => $picture('bill'), 'image_side' => 'right',
                    'button_label' => $raw('Open the demo centre', 'নমুনা সেন্টার খুলে দেখুন'), 'button_url' => $demo,
                ]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $raw('Real screens, invented patients', 'আসল স্ক্রিন, বানানো রোগী'), 'images' => [
                    ['image' => $picture('path'), 'caption' => $raw('The path of a sample: where it is now and for how long', 'নমুনার পথ: এখন কোথায়, কতক্ষণ ধরে')],
                    ['image' => $picture('rack'), 'caption' => $raw('The tube rack: the laboratory sees its work as it stands on the table', 'টিউব র‍্যাক: টেবিলে যেমন সাজানো, স্ক্রিনেও তেমন')],
                    ['image' => $picture('report'), 'caption' => $raw('The report on paper, with the line that shows where the result lies', 'রিপোর্টের কাগজ, ফল মাত্রার কোথায় আছে তা রেখায় দেখা যায়')],
                    ['image' => $picture('profit'), 'caption' => $raw('Profit by test, after reagent, waste and shares', 'টেস্ট ধরে লাভ, রিএজেন্ট, নষ্ট ও ভাগ বাদ দিয়ে')],
                ]]],
                ['type' => 'test_profit', 'data' => []],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Three packages, three sizes', 'তিন প্যাকেজ, তিন আকার'), 'text' => $raw('What keeps patients safe is in every package. The size is the number of bills a month; the number of staff is never limited.', 'রোগীর নিরাপত্তার সবকিছু প্রতিটি প্যাকেজে আছে। আকার মানে মাসে কত বিল। কর্মীর সংখ্যায় কোনো সীমা নেই।')]],
                ['type' => 'product_faq', 'data' => []],
                ['type' => 'cta', 'data' => ['heading' => $raw('Make a bill in the demo centre', 'নমুনা সেন্টারে একটা বিল করে দেখুন'), 'text' => $raw('No sign-in and nothing to install.', 'login লাগে না, কিছু বসাতেও হয় না।'), 'button_label' => $raw('Open the demo', 'নমুনা খুলুন'), 'button_url' => $demo]],
            ]),
            'seo' => $json(['title' => $raw('Diagnostic centre and clinic software for Bangladesh', 'বাংলাদেশের ডায়াগনস্টিক সেন্টার ও ক্লিনিকের সফটওয়্যার'), 'description' => $raw(
                'Bills, barcoded samples, laboratory, signed reports, doctors\' serials, beds and accounts for diagnostic centres and small clinics in Bangladesh. 14 days free.',
                'বাংলাদেশের ডায়াগনস্টিক সেন্টার ও ছোট ক্লিনিকের বিল, বারকোডসহ নমুনা, ল্যাব, সই করা রিপোর্ট, সিরিয়াল, বেড ও হিসাব। ১৪ দিন ফ্রি।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 550, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $product = $existing->id;
            $this->fill($existing, $content);
        }
        $this->plans($product, $raw, $json);
        Menu::flush();
    }

    /** @param array<string, mixed> $content */
    private function fill(object $product, array $content): void
    {
        $set = array_filter($content, fn (string $column) => in_array($product->$column ?? null, [null, '', '[]', '{}', 'null'], true), ARRAY_FILTER_USE_KEY);
        // The name, category and address the sync chose by itself. After go-live, or once edited, they stay.
        $name = json_decode((string) $product->name, true);
        $madeBySync = ! $product->is_active && ($name['en'] ?? null) === self::SHELL_NAME && ($name['bn'] ?? null) === self::SHELL_NAME;
        if ($madeBySync) {
            $set['name'] = $content['name'];
            $set['product_category_id'] = $content['product_category_id'];
            if (preg_match('/^geckox-diag(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
                $set['slug'] = self::SLUG;
            }
        }
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
    }

    private function plans(int $product, Closure $raw, Closure $json): void
    {
        $line = fn (bool $included, string $en, string $bn) => ['text' => $raw($en, $bn), 'included' => $included];
        $parts = fn (bool $lab, bool $clinic) => [
            $line(true, 'Serials, patients, prescriptions and fees', 'সিরিয়াল, রোগী, ব্যবস্থাপত্র ও ফি'),
            $line($lab, 'Tests, samples, laboratory, imaging, reports and reagents', 'টেস্ট, নমুনা, ল্যাব, ইমেজিং, রিপোর্ট ও রিএজেন্ট'),
            $line($clinic, 'Beds, admission, medicine round and operations', 'বেড, ভর্তি, ওষুধের রাউন্ড ও OT'),
            $line(true, 'Everything that keeps patients safe', 'রোগীর নিরাপত্তার সব সুবিধা'), $line(true, 'Any number of staff', 'যত খুশি কর্মী'), $line(true, 'Your own data to download at any time', 'নিজের তথ্য যেকোনো সময় নামানো'),
        ];
        $packages = [
            'chamber' => [$raw('Chamber', 'চেম্বার'), $raw('For one doctor or a few', 'এক বা কয়েকজন ডাক্তারের জন্য'), $parts(false, false)],
            'diagnostic' => [$raw('Diagnostic', 'ডায়াগনস্টিক'), $raw('For a laboratory and imaging', 'ল্যাব ও ইমেজিংয়ের জন্য'), $parts(true, false)],
            'both' => [$raw('Diagnostic + Clinic', 'ডায়াগনস্টিক + ক্লিনিক'), $raw('Everything together', 'সব একসঙ্গে'), $parts(true, true)],
        ];
        $sizes = ['s' => $raw('1,000 bills a month', 'মাসে ১,০০০ বিল'), 'm' => $raw('5,000 bills a month', 'মাসে ৫,০০০ বিল'), 'l' => $raw('20,000 bills a month', 'মাসে ২০,০০০ বিল')];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything is switched on', 'সব সুবিধা চালু')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'both-m', 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'is_active' => true, 'features' => $json($parts(true, true)), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($packages as $code => [$name, $summary, $features]) {
                foreach ($sizes as $size => $bills) {
                    $this->plan($product, [
                        'name' => $json(['en' => "{$name['en']}, {$bills['en']}", 'bn' => "{$name['bn']}, {$bills['bn']}"]), 'summary' => $json($summary), 'price_bdt' => 0, 'billing_period' => $period,
                        'license_plan' => "$code-$size", 'license_months' => $months, 'is_trial' => false, 'is_popular' => "$code-$size" === 'diagnostic-m', 'is_active' => false,
                        'features' => $json([$line(true, ...array_values($bills)), ...$features]), 'sort' => $sort++,
                    ]);
                }
            }
        }
    }

    /** Adds a plan, or fills the hidden one without a price that the sync made. A plan someone priced or switched on is left alone. */
    private function plan(int $product, array $row): void
    {
        $row += ['requires_license' => true, 'license_hosting' => 'cloud', 'updated_at' => now()];
        $same = DB::table('plans')->where(['product_id' => $product, 'license_plan' => $row['license_plan'], 'is_trial' => $row['is_trial']])
            ->when(! $row['is_trial'], fn ($query) => $query->where('license_months', $row['license_months']))->first();
        if ($same === null) {
            DB::table('plans')->insert($row + ['product_id' => $product, 'created_at' => now()]);
        } elseif (! $same->is_active && (float) $same->price_bdt === 0.0 && $same->features === null) {
            DB::table('plans')->where('id', $same->id)->update($row);
        }
    }

    public function down(): void
    {
        // Orders and licences may point at this product, so it is only hidden.
        DB::table('products')->where('license_product_code', self::CODE)->update(['is_active' => false]);
        Menu::flush();
    }
};
