<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    protected function t(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    protected function lines(array $pairs, string $key = 'text'): array
    {
        return array_map(fn ($p) => [$key => $this->t($p[0], $p[1])], $pairs);
    }

    public function run(): void
    {
        // Software products as listed in the License Dashboard (codes must match there).
        // Prices are left at 0 and plans switched off until real prices are entered in Admin → Catalog → Products.
        $products = [
            ['pharmacy-stock-expiry-manager', 'PSEM', 'Pharmacy Stock & Expiry Manager Pro', 'ফার্মেসি স্টক ও এক্সপায়ারি ম্যানেজার প্রো',
                'Stock, batches, expiry alerts and accounts for pharmacies, in an Excel-based tool that works offline.',
                'ফার্মেসির স্টক, ব্যাচ, মেয়াদোত্তীর্ণের সতর্কতা আর হিসাব, অফলাইনে চলা Excel-ভিত্তিক টুলে।',
                [['Monthly', 'মাসিক', 'monthly', 'term:1'], ['Yearly', 'বাৎসরিক', 'yearly', 'term:12'], ['Lifetime', 'আজীবন', 'lifetime', 'lifetime']]],
            ['inventory-business-manager', 'INVENTPRO', 'Inventory & Business Manager Pro', 'ইনভেন্টরি ও বিজনেস ম্যানেজার প্রো',
                'Purchases, sales, stock and due tracking for shops and small distributors.',
                'দোকান আর ছোট ডিস্ট্রিবিউটরদের জন্য ক্রয়, বিক্রয়, স্টক আর বাকির হিসাব।',
                [['Monthly', 'মাসিক', 'monthly', 'term:1'], ['Yearly', 'বাৎসরিক', 'yearly', 'term:12'], ['Lifetime', 'আজীবন', 'lifetime', 'lifetime']]],
            ['samabay-samiti-manager', 'SAMITIPRO', 'Samabay Samiti Manager Pro', 'সমবায় সমিতি ম্যানেজার প্রো',
                'Member savings, loans and instalments for cooperative societies, fully in Bangla.',
                'সমবায় সমিতির সদস্য সঞ্চয়, ঋণ আর কিস্তির হিসাব, সম্পূর্ণ বাংলায়।',
                [['Yearly', 'বাৎসরিক', 'yearly', 'term:12'], ['Lifetime', 'আজীবন', 'lifetime', 'lifetime']]],
            ['woo-order-flow', 'OFGX', 'Woo-Order Flow System', 'উ-অর্ডার ফ্লো সিস্টেম',
                'Order confirmation, courier booking and status tracking for WooCommerce shops.',
                'WooCommerce শপের অর্ডার কনফার্মেশন, কুরিয়ার বুকিং আর স্ট্যাটাস ট্র্যাকিং।',
                [['Monthly', 'মাসিক', 'monthly', 'term:1'], ['Yearly', 'বাৎসরিক', 'yearly', 'term:12']]],
            ['jobwork-pro', 'geckox-jobwork', 'GeckoX Jobwork Pro', 'GeckoX জবওয়ার্ক প্রো',
                'Jobwork orders, deliveries and reconciliation for garments subcontractors. Self-hosted, on subscription.',
                'গার্মেন্টস সাবকন্ট্রাক্টরদের জবওয়ার্ক অর্ডার, ডেলিভারি আর হিসাব মেলানো। নিজস্ব সার্ভারে, সাবস্ক্রিপশনে।',
                [['Starter', 'স্টার্টার', 'yearly', 'plan:starter'], ['Business', 'বিজনেস', 'yearly', 'plan:business'], ['Enterprise', 'এন্টারপ্রাইজ', 'yearly', 'plan:enterprise']]],
            ['grocery-super-shop-pro', 'geckox-grocery', 'Grocery & Super Shop Pro', 'গ্রোসারি ও সুপার শপ প্রো',
                'POS, inventory, purchases and multi-branch reports for grocery and super shops. Self-hosted or on GeckoX cloud.',
                'গ্রোসারি ও সুপার শপের জন্য POS, ইনভেন্টরি, ক্রয় আর একাধিক শাখার রিপোর্ট। নিজস্ব সার্ভারে বা GeckoX ক্লাউডে।',
                [['Starter', 'স্টার্টার', 'yearly', 'plan:starter'], ['Business', 'বিজনেস', 'yearly', 'plan:business'], ['Enterprise', 'এন্টারপ্রাইজ', 'yearly', 'plan:enterprise']]],
        ];

        foreach ($products as $i => [$slug, $code, $en, $bn, $tagEn, $tagBn, $plans]) {
            $product = Product::updateOrCreate(['slug' => $slug], [
                'division' => 'technology', 'type' => 'saas', 'name' => $this->t($en, $bn), 'tagline' => $this->t($tagEn, $tagBn),
                'license_product_code' => $code, 'is_active' => true, 'is_featured' => $i < 3, 'sort' => $i,
                'features' => [
                    ['icon' => 'key', 'title' => $this->t('Instant license', 'সাথে সাথে লাইসেন্স'), 'text' => $this->t('Your key arrives by email the moment payment clears.', 'পেমেন্ট হওয়ার সাথে সাথেই ইমেইলে কী পৌঁছে যায়।')],
                    ['icon' => 'language', 'title' => $this->t('Made for Bangladesh', 'বাংলাদেশের জন্য তৈরি'), 'text' => $this->t('Taka, Bangla labels and local business rules built in.', 'টাকা, বাংলা লেবেল আর স্থানীয় ব্যবসার নিয়ম আগে থেকেই আছে।')],
                    ['icon' => 'lifebuoy', 'title' => $this->t('Real support', 'সত্যিকারের সাপোর্ট'), 'text' => $this->t('Phone and WhatsApp help from the people who build it.', 'যারা বানিয়েছে তাদের কাছ থেকেই ফোন আর হোয়াটসঅ্যাপে সাহায্য।')],
                ],
            ]);
            // Menu column and where it runs (Admin → Catalog → Product categories).
            [$catSlug, $hosting] = match ($slug) {
                'jobwork-pro' => ['cloud', 'self_hosted'],
                'grocery-super-shop-pro' => ['cloud', 'both'],
                'woo-order-flow' => [null, null],
                default => ['excel', null],
            };
            $product->update(['product_category_id' => ProductCategory::where('slug', $catSlug)->value('id'), 'hosting' => $hosting]);
            if ($product->plans()->doesntExist()) {
                foreach ($plans as $j => [$pEn, $pBn, $period, $spec]) {
                    $product->plans()->create([
                        'name' => $this->t($pEn, $pBn), 'price_bdt' => 0, 'billing_period' => $period, 'license_plan_code' => $spec,
                        'is_popular' => $j === 1, 'is_active' => false, 'sort' => $j, 'requires_license' => true,
                    ]);
                }
            }
        }
        ProductNicheDefaults::apply();
    }
}
