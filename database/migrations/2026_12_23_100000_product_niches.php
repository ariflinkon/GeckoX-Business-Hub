<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Niches (Engineering, Medical, Shops…) as headings inside each category of the Products mega menu. Tender Match Engine moves
 * from Tools to Products as cloud software; Tools stays for small tools.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_niches')) {
            Schema::create('product_niches', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                $table->json('name');
                $table->string('icon', 60)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('products', 'product_niche_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('product_niche_id')->nullable()->after('product_category_id')->constrained()->nullOnDelete();
            });
        }

        $tools = DB::table('product_categories')->where('slug', 'tools')->value('id');
        $cloud = DB::table('product_categories')->where('slug', 'cloud')->where('menu', 'products')->value('id');
        if ($tools !== null && $cloud !== null) {
            DB::table('products')->where('license_product_code', 'geckox-tender')->where('product_category_id', $tools)->update(['product_category_id' => $cloud]);
        }

        ProductNicheDefaults::apply();
    }

    public function down(): void
    {
        // The niches stay, the old menu does not read them. Only the menu goes back.
        $tools = DB::table('product_categories')->where('slug', 'tools')->value('id');
        if ($tools !== null) {
            DB::table('products')->where('license_product_code', 'geckox-tender')->update(['product_category_id' => $tools]);
        }
        Menu::flush();
    }
};
