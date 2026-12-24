<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Grocery & General Store POS under Products, Cloud software: product page /grocery-shop-software, three packages for 1, 6 and 12
 * months and a 14-day free trial of General store. Prices and texts are starting values, edited in Admin → Catalog → Products.
 * The product is made hidden; switching it on is the go-live step. Grocery & Super Shop Pro (geckox-grocery) is another product
 * and stays as it is.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-mudi';

    private const SLUG = 'grocery-shop-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'Grocery & General Store POS';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $picture = fn (string $name) => '/images/tools/'.self::CODE."/$name.jpg";
        $start = '/tools/'.self::CODE.'/start';

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'shops')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Grocery & General Store POS', 'মুদি ও জেনারেল স্টোর POS')),
            'tagline' => $json($raw(
                'Selling, dues, stock, suppliers and cash of a grocery shop, on a computer and a phone. Sales go on when the internet is off.',
                'মুদি দোকানের বিক্রি, বাকি, স্টক, সাপ্লায়ার ও ক্যাশের হিসাব, কম্পিউটার ও মোবাইলে। নেট না থাকলেও বিক্রি চলে।',
            )),
            'features' => $json([
                $feature('shopping-cart', $raw('Loose goods by weight or by money', 'খোলা মাল ওজনে বা টাকায়'), $raw('Type the weight and get the price, or type 100 taka of rice and get the weight.', 'ওজন লিখলে দাম আসে, আর ৳১০০-র চাল লিখলে ওজন আসে।')),
                $feature('book-open', $raw('The due book', 'বাকির খাতা'), $raw('Who owes how much and since when, a limit for each customer, and a list of whom to remind today.', 'কার কাছে কত বাকি, কত দিনের, কার সীমা কত, আর আজ কাকে তাগাদা দেবেন।')),
                $feature('archive-box', $raw('Sacks, cartons and packets', 'বস্তা, কার্টন ও প্যাকেট'), $raw('Buy by the sack and sell by the kilo. Goods that expire first go first.', 'বস্তায় কিনে কেজিতে বেচুন। যার মেয়াদ আগে শেষ, সেটি আগে যায়।')),
                $feature('banknotes', $raw('The profit of what you really paid', 'আসল কেনা দামে লাভ'), $raw('Profit is counted from the price of the very batch that was sold, with free goods taken into account.', 'যে চালানের মাল বিক্রি হলো, লাভ তার দাম থেকেই। ফ্রি মালও হিসাবে ধরা হয়।')),
                $feature('calculator', $raw('Closing the cash', 'ক্যাশ ক্লোজিং'), $raw('Count the drawer at night and see at once how much is short or over.', 'রাতে ড্রয়ারের টাকা গুনে লিখুন, কত কম বা বেশি সাথে সাথে দেখুন।')),
                $feature('chat-bubble-left-right', $raw('Receipts on WhatsApp', 'রসিদ WhatsApp-এ'), $raw('Receipts, reminders and monthly bills open ready to send in your own WhatsApp.', 'রসিদ, তাগাদা ও মাসের বিল আপনার নিজের WhatsApp-এ তৈরি হয়ে খোলে, আপনি শুধু পাঠাবেন।')),
            ]),
            'faqs' => $json([
                $faq($raw('What happens when the internet goes?', 'নেট চলে গেলে কী হবে?'), $raw('A device that has been opened before keeps selling and printing. The bills go up by themselves when the line is back.', 'যে কম্পিউটার বা মোবাইলে আগে একবার খোলা হয়েছে, সেটিতে বিক্রি ও প্রিন্ট চলতে থাকে। নেট এলে বিলগুলো নিজে থেকেই জমা হয়।')),
                $faq($raw('Can the cashier see what I paid for the goods?', 'ক্যাশিয়ার কি কেনা দাম বা লাভ দেখতে পায়?'), $raw('No. Cost and profit are not even sent to the device of a cashier.', 'না। ক্যাশিয়ারের কম্পিউটার বা মোবাইলে কেনা দাম ও লাভ পাঠানোই হয় না।')),
                $faq($raw('I have dues in a paper book. Can I bring them?', 'পুরোনো খাতার বাকি তোলা যাবে?'), $raw('Yes, from an Excel file or in a quick form, many customers at once.', 'যাবে। Excel ফাইল থেকে বা একটি দ্রুত ফর্মে, অনেক কাস্টমার একসাথে।')),
                $faq($raw('Which printers work?', 'কোন প্রিন্টারে চলবে?'), $raw('Receipts of 58 and 80 mm and A4 or A5 print from the browser. They are printed as a picture, so Bangla letters stay whole.', '৫৮ ও ৮০ মিমি রসিদ এবং A4 বা A5 ব্রাউজার থেকেই প্রিন্ট হয়। ছবি হিসেবে যায়, তাই বাংলা অক্ষর ভাঙে না।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজের মেয়াদ শেষ হলে কী হবে?'), $raw('You have 7 more days. After that you can see everything and download it, but new entries stop until you renew.', 'আরও ৭ দিন সময় পাবেন। এরপর পুরোনো সব দেখা ও নামানো যাবে, শুধু নতুন কিছু লেখা যাবে না।')),
            ]),
            'landing' => $json([
                ['type' => 'media_text', 'data' => [
                    'heading' => $raw('The whole sale on one screen', 'পুরো বিক্রি এক স্ক্রিনে'),
                    'body' => $raw('<p>Find the goods by name, short code or barcode, and take cash, bKash, card and due in the same bill.</p>', '<p>নাম, শর্টকোড বা বারকোড দিয়ে মাল খুঁজুন। এক বিলেই নগদ, বিকাশ, কার্ড ও বাকি নেওয়া যায়।</p>'),
                    'image' => $picture('counter'), 'image_side' => 'right',
                    'button_label' => $raw('Try it free for 14 days', '১৪ দিন ফ্রি চালান'), 'button_url' => $start,
                ]],
                ['type' => 'gallery', 'data' => ['background' => 'surface', 'heading' => $raw('Real screens, with an invented shop', 'আসল স্ক্রিন, বানানো দোকান'), 'images' => [
                    ['image' => $picture('today'), 'caption' => $raw('Today: sales, profit and dues', 'আজ: বিক্রি, লাভ ও বাকি')],
                    ['image' => $picture('due'), 'caption' => $raw('The due book', 'বাকির খাতা')],
                    ['image' => $picture('report'), 'caption' => $raw('Profit and loss, day by day', 'দিন ধরে লাভ-ক্ষতি')],
                ]]],
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'product_pricing', 'data' => ['heading' => $raw('Three packages', 'তিনটি প্যাকেজ'), 'text' => $raw('Selling, dues, suppliers, cash and reports are in every package.', 'বিক্রি, বাকি, সাপ্লায়ার, ক্যাশ ও হিসাব সব প্যাকেজেই আছে।')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('POS for grocery and general stores in Bangladesh', 'মুদি ও জেনারেল স্টোরের POS সফটওয়্যার'), 'description' => $raw(
                'Selling, dues, stock, suppliers, cash and profit for grocery shops, general stores and mini super shops in Bangladesh. Works without internet.',
                'বাংলাদেশের মুদি দোকান, জেনারেল স্টোর ও মিনি সুপারশপের বিক্রি, বাকি, স্টক, সাপ্লায়ার, ক্যাশ ও লাভের হিসাব। নেট ছাড়াও চলে।',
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
            if (preg_match('/^geckox-mudi(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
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
        $always = [
            $line(true, 'Selling without internet, dues, suppliers, cash and reports', 'নেট ছাড়া বিক্রি, বাকি, সাপ্লায়ার, ক্যাশ ও হিসাব'),
            $line(true, 'Phone app and receipts on WhatsApp', 'মোবাইল অ্যাপ ও WhatsApp-এ রসিদ'),
        ];
        $extras = fn (bool $store, bool $branches) => [
            $line($store, 'Wholesale prices, repacking and stock audit', 'পাইকারি দাম, রিপ্যাকিং ও স্টক অডিট'),
            $line($store, 'Offers, points, home delivery and salaries', 'অফার, পয়েন্ট, হোম ডেলিভারি ও বেতন'),
            $line($branches, 'Several branches and stock transfer', 'একাধিক শাখা ও স্টক ট্রান্সফার'),
        ];
        $store = [$line(true, '15 people, any number of goods', '১৫ জন, যত খুশি মাল'), ...$always, ...$extras(true, false)];
        $tiers = [
            'starter' => [$raw('Small shop', 'ছোট দোকান'), $raw('For a shop run by the family', 'নিজেরা চালান এমন দোকানের জন্য'), [299, 1590, 2790], [$line(true, '3 people, 2,000 goods', '৩ জন, ২,০০০ মাল'), ...$always, ...$extras(false, false)]],
            'business' => [$raw('General store', 'জেনারেল স্টোর'), $raw('For a busy shop with staff', 'কর্মচারীসহ ব্যস্ত দোকানের জন্য'), [699, 3790, 6690], $store],
            'enterprise' => [$raw('Mini super shop', 'মিনি সুপারশপ'), $raw('For several branches', 'কয়েকটি শাখার জন্য'), [1499, 7990, 14390], [$line(true, '50 people, 5 branches', '৫০ জন, ৫ শাখা'), ...$always, ...$extras(true, true)]],
        ];
        $sort = 1;
        $this->plan($product, [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'summary' => $json($raw('Everything in General store', 'জেনারেল স্টোর প্যাকেজের সব সুবিধা')), 'price_bdt' => 0, 'billing_period' => 'one_time',
            'license_plan' => 'business', 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'features' => $json($store), 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($tiers as $code => [$name, $summary, $prices, $features]) {
                $this->plan($product, [
                    'name' => $json($name), 'summary' => $json($summary), 'price_bdt' => $prices[array_search($months, [1, 6, 12], true)], 'billing_period' => $period,
                    'license_plan' => $code, 'license_months' => $months, 'is_trial' => false, 'is_popular' => $code === 'business', 'features' => $json($features), 'sort' => $sort++,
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
