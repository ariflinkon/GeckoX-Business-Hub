<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Construction Estimate Pack in the Tools menu: product page /construction-estimate, three packages for 1, 6 and 12 months and
 * a 7-day free trial of Pro. Prices and texts are starting values, edited in Admin → Catalog → Products. The product is made
 * hidden; switching it on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-estimate';

    private const SLUG = 'construction-estimate';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Construction Estimate Pack';

    public function up(): void
    {
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $step = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'tools')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'engineering')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Construction Estimate Pack', 'কনস্ট্রাকশন এস্টিমেট প্যাক')),
            'tagline' => $json($raw(
                'Give the size of the building and get the cost, materials, BOQ and a quotation you can send.',
                'বাড়ির মাপ দিন, খরচ, মালামাল, BOQ আর পাঠানোর মতো কোটেশন তৈরি পাবেন।',
            )),
            'features' => $json([
                $feature('calculator', $raw('A full estimate from five answers', 'পাঁচটি উত্তরে পুরো হিসাব'), $raw('Length, width, floors, finish and stone or khoa. Everything from earthwork to painting is filled in, and you can change every line.', 'দৈর্ঘ্য, প্রস্থ, তলা, কাজের মান আর খোয়া না পাথর। মাটি কাটা থেকে রং পর্যন্ত সব বসে যায়, আর প্রতিটি লাইন আপনি বদলাতে পারেন।')),
                $feature('cube', $raw('Rod, cement, sand and bricks', 'রড, সিমেন্ট, বালু ও ইট'), $raw('Quantities with waste included, ready as a shopping list for the shop or the site.', 'অপচয়সহ কত লাগবে তার তালিকা, দোকানে বা সাইটে পাঠানোর জন্য তৈরি।')),
                $feature('tag', $raw('Your own prices', 'আপনার নিজের দর'), $raw('Start from market prices with their source and date, then put in what you really pay. Old prices are pointed out.', 'উৎস ও তারিখসহ বাজার দর দিয়ে শুরু করুন, তারপর নিজের কেনা দর বসান। পুরোনো দর নিজে থেকেই জানিয়ে দেয়।')),
                $feature('document-text', $raw('A quotation for the client', 'ক্লায়েন্টের জন্য কোটেশন'), $raw('A clean PDF or a link, without your costs and profit. You keep a separate sheet that shows both.', 'পরিষ্কার PDF বা লিংক, যেখানে আপনার খরচ ও লাভ দেখা যায় না। দুটোই থাকে আপনার নিজের আলাদা শিটে।')),
                $feature('table-cells', $raw('BOQ in Excel', 'Excel-এ BOQ'), $raw('With working formulas, measurements and payment stages.', 'চালু ফর্মুলা, মাপের হিসাব ও কিস্তিসহ।')),
                $feature('chart-bar', $raw('Estimate against real cost', 'এস্টিমেট বনাম আসল খরচ'), $raw('Write down what each part really cost and see early where it runs over. Check what happens when rod or cement gets dearer.', 'কোন ভাগে আসলে কত খরচ হলো লিখে রাখুন, বেশি গেলে আগেই ধরা পড়বে। রড বা সিমেন্টের দর বাড়লে কী হবে তাও দেখুন।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it without being an engineer?', 'ইঞ্জিনিয়ার না হলেও ব্যবহার করতে পারব?'), $raw('Yes. Give the size of the building and a first estimate is ready. Have an engineer check it before you sign a contract or buy materials.', 'পারবেন। বাড়ির মাপ দিলেই প্রাথমিক হিসাব তৈরি হয়। চুক্তি বা মালামাল কেনার আগে একজন ইঞ্জিনিয়ারকে দেখিয়ে নিন।')),
                $faq($raw('How exact is the estimate?', 'হিসাব কতটা সঠিক?'), $raw('As exact as your sizes and prices. Without a drawing, sizes and rod are rough figures. Put in the bars and sizes from your drawing for a final one.', 'আপনার মাপ ও দর যতটা সঠিক, হিসাবও ততটা। ড্রইং ছাড়া মাপ ও রড আনুমানিক থাকে। চূড়ান্ত হিসাবের জন্য ড্রইংয়ের রড ও মাপ বসিয়ে নিন।')),
                $faq($raw('Will my client see my profit?', 'ক্লায়েন্ট কি আমার লাভ দেখতে পাবে?'), $raw('No. The quotation, the client link and the client Excel file show only the final rates. Costs and profit are on your internal sheet.', 'না। কোটেশন, ক্লায়েন্ট লিংক ও ক্লায়েন্টের Excel-এ শুধু চূড়ান্ত দর থাকে। খরচ ও লাভ থাকে আপনার নিজের শিটে।')),
                $faq($raw('Does it work with a weak connection?', 'নেট দুর্বল হলে চলবে?'), $raw('Once an estimate is open you can go on working. Changes stay on your device and are saved when the connection returns.', 'এস্টিমেট খোলা থাকলে কাজ চালিয়ে যেতে পারবেন। বদলগুলো আপনার ডিভাইসে থাকে, নেট ফিরলে সেভ হয়।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still open, print and download all your estimates. Making and changing them starts again when you renew.', 'আগের সব এস্টিমেট খোলা, প্রিন্ট ও ডাউনলোড করা যাবে। নতুন করা ও বদলানো আবার চালু হবে নবায়ন করলে।')),
            ]),
            'landing' => $json([
                ['type' => 'steps', 'data' => ['heading' => $raw('From size to quotation in three steps', 'মাপ থেকে কোটেশন, তিন ধাপে'), 'items' => [
                    $step('home-modern', $raw('Give the size', 'মাপ দিন'), $raw('House, roof casting, boundary wall or renovation.', 'বাড়ি, ছাদ ঢালাই, বাউন্ডারি দেয়াল বা মেরামত।')),
                    $step('tag', $raw('Check the prices', 'দর মিলিয়ে নিন'), $raw('Put in your own prices for materials and labour.', 'মালামাল ও লেবারের নিজের দর বসান।')),
                    $step('paper-airplane', $raw('Send the quotation', 'কোটেশন পাঠান'), $raw('PDF, Excel or a link on WhatsApp.', 'PDF, Excel বা WhatsApp-এ লিংক।')),
                ], 'button_label' => $raw('Try the free calculator', 'ফ্রি ক্যালকুলেটর চালান'), 'button_url' => '/estimate/quick']],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Construction cost estimate, BOQ and quotation', 'বাড়ি নির্মাণের খরচ, BOQ ও কোটেশন'), 'description' => $raw(
                'Estimate building cost in Bangladesh: rod, cement, sand, bricks and labour from the size of the house. BOQ in Excel and a client quotation as a PDF.',
                'বাড়ির মাপ থেকে রড, সিমেন্ট, বালু, ইট ও লেবারের খরচ বের করুন। Excel-এ BOQ আর ক্লায়েন্টের জন্য PDF কোটেশন।',
            )]),
        ];

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 520, 'created_at' => $now, 'updated_at' => $now]);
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
            if (preg_match('/^construction-estimate-pack(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $always = [$line(true, 'All calculators, BOQ, PDF and Excel', 'সব ক্যালকুলেটর, BOQ, PDF ও Excel'), $line(true, 'Your own price list', 'নিজের দরের তালিকা')];
        $extras = fn (bool $on) => [
            $line($on, 'Your logo on quotations, no GeckoX mark', 'কোটেশনে আপনার লোগো, GeckoX-এর নাম থাকে না'), $line($on, 'Quotation links for clients', 'ক্লায়েন্টকে কোটেশনের লিংক'),
        ];
        $tiers = [
            'starter' => [$raw('Starter', 'স্টার্টার'), $raw('For your own house', 'নিজের বাড়ির জন্য'), [299, 1590, 2890], [$line(true, '5 saved estimates', '৫টি এস্টিমেট সেভ'), ...$always, ...$extras(false)]],
            'pro' => [$raw('Pro', 'প্রো'), $raw('For contractors and engineers', 'কন্ট্রাক্টর ও ইঞ্জিনিয়ারের জন্য'), [599, 3190, 5790], [$line(true, '30 saved estimates', '৩০টি এস্টিমেট সেভ'), ...$always, ...$extras(true)]],
            'business' => [$raw('Business', 'বিজনেস'), $raw('For firms and developers', 'ফার্ম ও ডেভেলপারের জন্য'), [999, 5390, 9590], [$line(true, 'Unlimited estimates', 'যত খুশি এস্টিমেট'), ...$always, ...$extras(true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('7-day free trial', '৭ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in Pro', 'Pro-র সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'pro', 'license_months' => null, 'is_trial' => true, 'is_popular' => false,
            'features' => $json([$line(true, 'Everything in Pro for 7 days', '৭ দিন Pro-র সব সুবিধা'), ...$always, ...$extras(true)]), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($tiers as $code => [$name, $summary, $prices, $features]) {
                $this->plan($product, [
                    'name' => $json($name), 'summary' => $json($summary), 'price_bdt' => $prices[array_search($months, [1, 6, 12], true)], 'billing_period' => $period,
                    'license_plan' => $code, 'license_months' => $months, 'is_trial' => false, 'is_popular' => $code === 'pro', 'features' => $json($features), 'sort' => $sort++,
                ]);
            }
        }
    }

    /** Adds a plan, or fills the hidden one without a price that the sync made. A plan someone priced or switched on is left alone. */
    private function plan(int $product, array $row): void
    {
        $row += ['requires_license' => true, 'license_hosting' => 'cloud', 'is_active' => true, 'updated_at' => now()];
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
