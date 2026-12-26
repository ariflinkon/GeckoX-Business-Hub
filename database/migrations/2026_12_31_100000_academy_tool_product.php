<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * School, Madrasa & Coaching under Products, Cloud software: product page /school-madrasa-coaching-software, packages for each of the four kinds
 * (phone app, cloud or both, three sizes) for 1, 6 and 12 months, a 14-day free trial of both for each kind, and four pages for advertising, one
 * for each kind. The prices are only the ones to begin with; Admin → Software → Prices decides. The product is made hidden and the four pages are
 * drafts; switching them on is the go-live step.
 *
 * The hourly catalogue sync may already have made an empty, hidden shell for this licence code. Only what is empty in the
 * shell is filled, and nothing an administrator typed is changed.
 */
return new class extends Migration
{
    private const CODE = 'geckox-academy';

    private const SLUG = 'school-madrasa-coaching-software';

    /** What the sync gives a shell by itself, so it counts as empty. */
    private const SHELL_NAME = 'School, Madrasa & Coaching';

    private const KINDS = ['kg' => ['Kindergarten', 'কিন্ডারগার্টেন'], 'school' => ['School', 'স্কুল'], 'madrasa' => ['Madrasa', 'মাদ্রাসা'], 'coaching' => ['Coaching', 'কোচিং']];

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        ['product' => $texts, 'pages' => $pages] = require database_path('content/academy.php');

        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'education')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw(self::SHELL_NAME, 'স্কুল, মাদ্রাসা ও কোচিং সফটওয়্যার')),
            'logo' => '/images/tools/'.self::CODE.'.svg', 'cover' => '/images/tools/'.self::CODE.'/cover.jpg',
        ] + array_map($json, $texts);

        $existing = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($existing === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $product = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 590, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $product = $existing->id;
            $this->fill($existing, $content);
        }
        $this->plans($product, $raw, $json);
        foreach ($pages as $slug => $page) {
            // An address that is taken stays as it is.
            DB::table('pages')->insertOrIgnore(array_map($json, $page) + ['slug' => $slug, 'layout' => 'default', 'is_home' => false, 'status' => 'draft', 'sort' => 90, 'created_at' => $now, 'updated_at' => $now]);
        }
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
            if (preg_match('/^(geckox-academy|school-madrasa-coaching)(-\d+)?$/', (string) $product->slug) && ! DB::table('products')->where('slug', self::SLUG)->exists()) {
                $set['slug'] = self::SLUG;
            }
        }
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
    }

    private function plans(int $product, Closure $raw, Closure $json): void
    {
        $line = fn (string $en, string $bn, bool $included = true) => ['text' => $raw($en, $bn), 'included' => $included];
        $app = $line('Android app that works offline', 'অফলাইনে চলে এমন Android অ্যাপ');
        $web = $line('Cloud version for the computer', 'কম্পিউটারের ক্লাউড ভার্সন');
        $all = [
            'kg' => $line('Attendance, fees, results, safe hand-over and the day of the child', 'হাজিরা, ফি, ফল, নিরাপদ হস্তান্তর ও শিশুর দিন'),
            'school' => $line('Attendance, fees, exams, mark sheets, accounts and website', 'হাজিরা, ফি, পরীক্ষা, মার্কশিট, হিসাব ও ওয়েবসাইট'),
            'madrasa' => $line('Hifz, kitab, results, separate funds, donations and meals', 'হিফজ, কিতাব, ফল, আলাদা ফান্ড, দান ও মিল'),
            'coaching' => $line('Batches, leads, one bill, share of teachers and OMR', 'ব্যাচ, লিড, এক বিল, শিক্ষকের ভাগ ও OMR'),
        ];
        $guardian = $line('App for guardians, no extra cost', 'অভিভাবকের অ্যাপ, বাড়তি খরচ নেই');
        $places = [
            'mobile' => [$raw('Phone app only', 'শুধু মোবাইল'), $raw('For those who do everything on a phone', 'যারা সব কাজ মোবাইলে করেন'), [$app, ['included' => false] + $web]],
            'web' => [$raw('Cloud only', 'শুধু ক্লাউড'), $raw('For an office with a computer', 'অফিসে কম্পিউটার থাকলে'), [['included' => false] + $app, $web]],
            'both' => [$raw('Phone app + cloud', 'মোবাইল + ক্লাউড'), $raw('Teachers on the phone, the office on a computer', 'শিক্ষক মোবাইলে, অফিস কম্পিউটারে'), [$app, $web]],
        ];
        // size => what it holds, and the price of phone, cloud and both for 1, 6 and 12 months
        $sizes = [
            's' => [$line('200 students, 15 teachers and staff, 1 branch', '২০০ শিক্ষার্থী, ১৫ জন শিক্ষক ও স্টাফ, ১টি শাখা'), $line('3 GB for pictures and files', 'ছবি ও ফাইলের জন্য ৩ GB'), ['mobile' => [399, 2190, 3990], 'web' => [499, 2690, 4990], 'both' => [699, 3790, 6990]]],
            'm' => [$line('600 students, 50 teachers and staff, 2 branches', '৬০০ শিক্ষার্থী, ৫০ জন শিক্ষক ও স্টাফ, ২টি শাখা'), $line('10 GB for pictures and files', 'ছবি ও ফাইলের জন্য ১০ GB'), ['mobile' => [799, 4290, 7990], 'web' => [999, 5390, 9990], 'both' => [1399, 7490, 13990]]],
            'l' => [$line('2000 students, 150 teachers and staff, 5 branches', '২০০০ শিক্ষার্থী, ১৫০ জন শিক্ষক ও স্টাফ, ৫টি শাখা'), $line('30 GB for pictures and files', 'ছবি ও ফাইলের জন্য ৩০ GB'), ['mobile' => [1499, 7990, 14990], 'web' => [1899, 10190, 18990], 'both' => [2699, 14490, 26990]]],
        ];
        $sort = 1;
        foreach (self::KINDS as $kind => [$en, $bn]) {
            $features = fn (string $place, string $size): string => $json([$all[$kind], ...$places[$place][2], $guardian, $sizes[$size][0], $sizes[$size][1]]);
            $this->plan($product, [
                'name' => $json($raw("$en: 14-day free trial", "$bn: ১৪ দিনের ফ্রি ট্রায়াল")), 'summary' => $json($raw('The phone app and the cloud', 'মোবাইল অ্যাপ ও ক্লাউড, দুটোই')), 'price_bdt' => 0, 'billing_period' => 'one_time',
                'license_plan' => "$kind-both-m", 'license_months' => null, 'is_trial' => true, 'is_popular' => false, 'is_active' => true, 'features' => $features('both', 'm'), 'sort' => $sort++,
            ]);
            foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
                foreach ($sizes as $size => [, , $prices]) {
                    foreach ($places as $place => [$name, $summary]) {
                        $this->plan($product, [
                            // The kind is in the name, because the same name is on the order and the receipt.
                            'name' => $json($raw("$en: {$name['en']}", "$bn: {$name['bn']}")), 'summary' => $json($summary), 'price_bdt' => $prices[$place][[1 => 0, 6 => 1, 12 => 2][$months]], 'billing_period' => $period,
                            'license_plan' => "$kind-$place-$size", 'license_months' => $months, 'is_trial' => false, 'is_popular' => $place === 'both', 'is_active' => true, 'features' => $features($place, $size), 'sort' => $sort++,
                        ]);
                    }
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
        DB::table('pages')->whereIn('slug', ['kindergarten-software', 'school-management-software', 'madrasa-management-software', 'coaching-management-software'])->update(['status' => 'draft']);
        Menu::flush();
    }
};
