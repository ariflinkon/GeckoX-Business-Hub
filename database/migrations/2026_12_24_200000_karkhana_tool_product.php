<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Factory production and wages under Products, Cloud software: product page /factory-production-wages and a free trial. It is
 * made hidden; switching it on is the go-live step. The paid packages have no price here: geckox:tool-prices brings them from
 * the tool's own price table. What the hourly catalogue sync or an administrator made is left as it is.
 */
return new class extends Migration
{
    private const CODE = 'geckox-karkhana';

    private const SLUG = 'factory-production-wages';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');
        $content = [
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'garments')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('Production & Wages', 'উৎপাদন ও মজুরি')),
            'tagline' => $json($raw('Attendance, piece work, advances and wages of a small factory in one place.', 'ছোট কারখানার হাজিরা, পিসের কাজ, অগ্রিম ও মজুরি এক জায়গায়।')),
            'features' => $json([
                $feature('banknotes', $raw('Wages without arguments', 'ঝামেলা ছাড়া মজুরি'), $raw('Every slip shows which work gave which amount.', 'প্রতিটি স্লিপে লেখা থাকে কোন কাজে কত টাকা।')),
                $feature('device-phone-mobile', $raw('Phone app, also without internet', 'নেট ছাড়াও ফোনের অ্যাপ'), $raw('The supervisor scans a QR and enters the count. It is sent when the internet is back.', 'সুপারভাইজার QR স্ক্যান করে সংখ্যা লেখেন। নেট এলে নিজে থেকেই যায়।')),
                $feature('calculator', $raw('Cost and profit of each lot', 'প্রতি লটের খরচ ও লাভ'), $raw('Material, wages and overheads come together by themselves.', 'মাল, মজুরি ও অন্য খরচ নিজে থেকেই একসাথে হয়।')),
                $feature('users', $raw('Each person sees only their part', 'যার যতটুকু, সে ততটুকু দেখে'), $raw('A supervisor never sees salaries or profit.', 'সুপারভাইজার কখনো বেতন বা লাভ দেখে না।')),
            ]),
            'faqs' => $json([
                $faq($raw('Mobile or cloud: which one do I need?', 'মোবাইল না ক্লাউড, কোনটি নেব?'), $raw('Both hold the same records. Mobile is for the phone app, cloud is for the browser of a computer. You can add the other one later.', 'দুটোতে একই হিসাব। মোবাইল মানে ফোনের অ্যাপ, ক্লাউড মানে কম্পিউটারের ব্রাউজার। পরে অন্যটিও যোগ করা যায়।')),
                $faq($raw('What happens when the package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You can still see and export everything. New entries start again when you renew.', 'আগের সব হিসাব দেখা ও নামানো যাবে। নবায়ন করলে নতুন এন্ট্রি আবার চালু হবে।')),
            ]),
            'landing' => $json([
                ['type' => 'product_features', 'data' => ['heading' => $raw('What it does', 'যা যা করে')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Packages', 'প্যাকেজ')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
        ];
        $now = now();
        $old = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($old === null) {
            if (DB::table('products')->where('slug', self::SLUG)->exists()) {
                return;                                            // the address is taken by something an administrator made
            }
            $id = DB::table('products')->insertGetId($content + ['is_featured' => false, 'is_active' => false, 'sort' => 540, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            $id = $old->id;
            $empty = array_filter($content, fn (string $column) => in_array($old->$column ?? null, [null, '', '[]', '{}', 'null'], true), ARRAY_FILTER_USE_KEY);
            $empty === [] || DB::table('products')->where('id', $id)->update($empty + ['updated_at' => $now]);
        }
        if (! DB::table('plans')->where(['product_id' => $id, 'is_trial' => true])->exists()) {
            DB::table('plans')->insert([
                'product_id' => $id, 'name' => $json($raw('Free trial', 'ফ্রি ট্রায়াল')), 'summary' => $json($raw('App and browser, everything included', 'অ্যাপ ও ব্রাউজার, সব সুবিধাসহ')), 'price_bdt' => 0,
                'billing_period' => 'one_time', 'license_plan' => 'both-25', 'license_months' => null, 'license_hosting' => 'cloud', 'requires_license' => true, 'is_trial' => true, 'is_active' => true,
                'features' => $json([['text' => $raw('All features on phone and computer', 'ফোন ও কম্পিউটারে সব ফিচার'), 'included' => true]]), 'sort' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        Menu::flush();
    }

    public function down(): void
    {
        // Orders and licences may point at this product, so it is only hidden.
        DB::table('products')->where('license_product_code', self::CODE)->update(['is_active' => false]);
        Menu::flush();
    }
};
