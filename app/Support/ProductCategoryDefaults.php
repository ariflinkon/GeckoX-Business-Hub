<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductCategory;

/** Starting product categories. Admin → Catalog → Product categories can rename, reorder or add more. */
class ProductCategoryDefaults
{
    public const CATEGORIES = [
        'cloud' => ['Cloud software', 'ক্লাউড সফটওয়্যার', 'Use it from any browser, on our cloud or your own server.', 'যেকোনো ব্রাউজার থেকে চালান, আমাদের ক্লাউডে বা নিজের সার্ভারে।', 'cloud', ['cloud', 'self_hosted']],
        'excel' => ['Excel-based software', 'এক্সেল-ভিত্তিক সফটওয়্যার', 'Ready-made workbooks that work offline.', 'অফলাইনে চলা রেডিমেড ওয়ার্কবুক।', 'table-cells', ['excel']],
        'desktop' => ['Desktop software', 'ডেস্কটপ সফটওয়্যার', 'Install on Windows or macOS and work offline.', 'Windows বা macOS-এ ইনস্টল করে অফলাইনে কাজ করুন।', 'computer-desktop', ['desktop']],
        'mobile' => ['Mobile apps', 'মোবাইল অ্যাপ', 'Run your business from your phone.', 'ফোন থেকেই ব্যবসা চালান।', 'device-phone-mobile', ['android', 'ios']],
    ];

    /** Adds missing categories, then files uncategorised products using what the license server said about them. */
    public static function apply(): void
    {
        $i = 0;
        foreach (self::CATEGORIES as $slug => [$en, $bn, $dEn, $dBn, $icon, $keys]) {
            ProductCategory::firstOrCreate(['slug' => $slug], [
                'name' => ['en' => $en, 'bn' => $bn], 'description' => ['en' => $dEn, 'bn' => $dBn],
                'icon' => $icon, 'license_keys' => $keys, 'sort' => $i++, 'is_active' => true,
            ]);
        }

        foreach (Product::whereNull('product_category_id')->whereNotNull('license_snapshot')->get() as $product) {
            $snap = (array) $product->license_snapshot;
            $cat = ProductCategory::forLicenseCategories((array) ($snap['categories'] ?? []));
            $product->forceFill(['product_category_id' => $cat?->id, 'hosting' => $product->hosting ?? ($snap['hosting'] ?? null)])->save();
        }
    }
}
