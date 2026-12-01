<?php

use App\Support\Menu;
use App\Support\ProductCategoryDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Product categories (Cloud, Desktop, Mobile, Excel…) and an auto-filled Products mega menu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon', 60)->nullable();
            $table->json('license_keys')->nullable(); // license-server categories filed here: excel, desktop, android, cloud, self_hosted
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_category_id')->nullable()->after('type')->constrained()->nullOnDelete();
            $table->string('hosting', 20)->nullable()->after('product_category_id'); // cloud | self_hosted | both
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('source', 20)->nullable()->after('url'); // 'products' = sub-items come from the product catalog
        });

        ProductCategoryDefaults::apply();
        DB::table('menu_items')->where('location', 'header')->whereNull('parent_id')->where('url', '/products')->update(['source' => 'products']);
        Menu::flush();
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('source'));
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('product_category_id');
            $t->dropColumn('hosting');
        });
        Schema::dropIfExists('product_categories');
    }
};
