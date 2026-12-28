<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Starting niches, and the niche of the products we know. Admin → Catalog → Product niches can rename, reorder or add more. */
class ProductNicheDefaults
{
    /** slug => [English, Bangla, heroicon, products filed here by address] */
    public const NICHES = [
        'engineering' => ['Engineering & construction', 'ইঞ্জিনিয়ারিং ও কনস্ট্রাকশন', 'building-office-2', ['construction-daily-log', 'construction-management-software', 'construction-estimate']],
        'tenders' => ['Tenders & procurement', 'টেন্ডার ও ক্রয়', 'clipboard-document-list', ['tenders']],
        'shops' => ['Shops & super shops', 'দোকান ও সুপার শপ', 'building-storefront', ['grocery-super-shop-pro', 'grocery-shop-software']],
        'jewellery' => ['Jewellery & gold', 'জুয়েলারি ও স্বর্ণ', 'sparkles', ['jewellery-shop-software']],
        'garments' => ['Garments & manufacturing', 'গার্মেন্টস ও উৎপাদন', 'scissors', ['jobwork-pro', 'factory-production-wages']],
        'medical' => ['Medical & pharmacy', 'মেডিকেল ও ফার্মেসি', 'heart', ['pharmacy-stock-expiry-manager', 'pharmacy-software', 'diagnostic-clinic-software', 'doctor-chamber-software']],
        'business' => ['Business management', 'ব্যবসা পরিচালনা', 'briefcase', ['inventory-business-manager']],
        'online-shops' => ['Online shops', 'অনলাইন শপ', 'shopping-bag', ['woo-order-flow']],
        'finance' => ['Samity & financial services', 'সমিতি ও আর্থিক সেবা', 'banknotes', ['samabay-samiti-manager', 'telex-pro-mobile-banking-telecom-system']],
        'property' => ['Property & rent', 'বাড়ি ও প্রপার্টি', 'home-modern', ['landlord-rent-manager']],
        'travel' => ['Travel, Hajj & Umrah', 'ট্রাভেল, হজ ও উমরাহ', 'globe-asia-australia', ['travel-umrah']],
        'beauty' => ['Salons & beauty parlours', 'সেলুন ও বিউটি পার্লার', 'user-group', ['salon-parlour-software']],
        'agriculture' => ['Farms & agriculture', 'খামার ও কৃষি', 'sun', ['poultry-dairy-farm-software']],
        'tailoring' => ['Tailors & boutiques', 'দর্জি ও বুটিক', 'scissors', ['tailor-software']],
        'transport' => ['Transport & vehicles', 'পরিবহন ও গাড়ি', 'truck', ['vehicle-owner-software']],
        'electronics' => ['Mobile & electronics shops', 'মোবাইল ও ইলেকট্রনিক্স দোকান', 'device-phone-mobile', ['mobile-shop-software']],
        'restaurants' => ['Restaurants & food', 'রেস্টুরেন্ট ও খাবার', 'cake', ['restaurant-software']],
        'education' => ['Schools, madrasas & coaching', 'স্কুল, মাদ্রাসা ও কোচিং', 'academic-cap', ['school-madrasa-coaching-software']],
        'garages' => ['Garages & parts shops', 'গ্যারেজ ও পার্টসের দোকান', 'wrench-screwdriver', ['garage-parts-software']],
        'cosmetics' => ['Cosmetics & fancy shops', 'কসমেটিকস ও ফ্যান্সি দোকান', 'swatch', ['cosmetics-shop-software']],
    ];

    /** Adds the missing niches and files the products that have none yet. What the admin chose stays. */
    public static function apply(): void
    {
        $sort = 0;
        foreach (self::NICHES as $slug => [$en, $bn, $icon, $products]) {
            DB::table('product_niches')->insertOrIgnore([
                'slug' => $slug, 'name' => json_encode(['en' => $en, 'bn' => $bn], JSON_UNESCAPED_UNICODE), 'icon' => $icon,
                'sort' => $sort++, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('products')->where('type', 'saas')->whereNull('product_niche_id')->whereIn('slug', $products)
                ->update(['product_niche_id' => DB::table('product_niches')->where('slug', $slug)->value('id')]);
        }
        Menu::flush();
    }
}
