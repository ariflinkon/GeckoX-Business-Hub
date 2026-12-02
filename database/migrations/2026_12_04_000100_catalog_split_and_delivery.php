<?php

use App\Models\ProductCategory;
use App\Support\ProductCategoryDefaults;
use App\Support\ProductMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Software products and service packages are kept apart (admin, orders), every software product sits in one of
 * the four categories, and products can be delivered by a download link with or without a license.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('delivery', 20)->default('license_download')->after('hosting');   // license_download | license | download
            $t->string('download_url', 500)->nullable()->after('delivery');
            $t->json('download_note')->nullable()->after('download_url');
        });
        Schema::table('plans', function (Blueprint $t) {
            $t->string('download_url', 500)->nullable();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('kind', 10)->default('product')->after('number')->index();         // product | service
            $t->json('extra')->nullable()->after('domain');                               // extra checkout fields (Admin → Settings → Checkout form)
        });

        // Orders for service packages and quotations go to the service list.
        DB::table('orders')->whereNotNull('quote_id')->update(['kind' => 'service']);
        DB::table('orders')->whereIn('product_id', DB::table('products')->where('type', 'package')->pluck('id'))->update(['kind' => 'service']);

        // Cloud and mobile products answer from the browser or app store: no file to send by default.
        ProductCategoryDefaults::apply();
        $cats = ProductCategory::query()->pluck('id', 'slug');
        if ($cats->has('cloud')) {
            DB::table('products')->where('type', 'saas')->where('product_category_id', $cats['cloud'])->update(['delivery' => 'license']);
            // Every software product needs one of the four categories; anything left over is web software.
            DB::table('products')->where('type', 'saas')->whereNull('product_category_id')->update(['product_category_id' => $cats['cloud'], 'delivery' => 'license']);
        }
        // Menu order: Cloud, Excel, Desktop, Mobile.
        foreach (['cloud', 'excel', 'desktop', 'mobile'] as $i => $slug) {
            DB::table('product_categories')->where('slug', $slug)->update(['sort' => $i]);
        }
        DB::table('product_categories')->where('slug', 'excel')->where('name', 'like', '%Excel-based tools%')
            ->update(['name' => json_encode(['en' => 'Excel-based software', 'bn' => 'এক্সেল-ভিত্তিক সফটওয়্যার'], JSON_UNESCAPED_UNICODE)]);
        DB::table('product_categories')->where('slug', 'mobile')->where('name', 'like', '%Mobile apps%')
            ->update(['name' => json_encode(['en' => 'Mobile apps', 'bn' => 'মোবাইল অ্যাপ'], JSON_UNESCAPED_UNICODE)]);
        cache()->forget(ProductMenu::CACHE_KEY);
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['kind', 'extra']));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('download_url'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['delivery', 'download_url', 'download_note']));
    }
};
