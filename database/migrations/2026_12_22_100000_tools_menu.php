<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A Tools item in the header, filled from the catalog like Products: a product category now says which of the two
 * menus it belongs to. About and Blog leave the header (hidden, not deleted) and stay in the footer's Company column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->string('menu', 20)->default('products')->after('icon'); // products | tools
        });

        $json = fn (string $en, string $bn) => json_encode(['en' => $en, 'bn' => $bn], JSON_UNESCAPED_UNICODE);
        $now = now();

        // Same license codes as Cloud, so a tool sold on subscription gets its license from the panel. Cloud sorts first,
        // so products synced from the panel still land in Cloud.
        DB::table('product_categories')->insertOrIgnore([
            'slug' => 'tools', 'name' => $json('Online tools', 'অনলাইন টুলস'),
            'description' => $json('Small tools on subscription, used from the browser.', 'সাবস্ক্রিপশনে ছোট ছোট টুল, ব্রাউজার থেকেই ব্যবহার করুন।'),
            'icon' => 'wrench-screwdriver', 'license_keys' => json_encode(['cloud', 'self_hosted']), 'menu' => 'tools',
            'sort' => (int) DB::table('product_categories')->max('sort') + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('product_categories')->where('slug', 'tools')->update(['menu' => 'tools']);

        $header = fn () => DB::table('menu_items')->where('location', 'header')->whereNull('parent_id');
        $products = $header()->where('source', 'products')->first();
        if ($products && ! $header()->where('url', '/tools')->exists()) {
            $header()->where('sort', '>', $products->sort)->increment('sort');
            DB::table('menu_items')->insert([
                'location' => 'header', 'parent_id' => null, 'label' => $json('Tools', 'টুলস'), 'url' => '/tools', 'source' => 'tools',
                'sort' => $products->sort + 1, 'is_active' => true, 'new_tab' => false, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['/about' => $json('About us', 'আমাদের সম্পর্কে'), '/blog' => $json('Blog', 'ব্লগ')] as $url => $label) {
            if (! $header()->where('url', $url)->where('is_active', true)->exists()) {
                continue;
            }
            $footer = DB::table('menu_items')->where('location', 'footer_company');
            if ((clone $footer)->where('url', $url)->exists()) {
                (clone $footer)->where('url', $url)->update(['is_active' => true]);
            } else {
                DB::table('menu_items')->insert([
                    'location' => 'footer_company', 'label' => $label, 'url' => $url, 'sort' => (int) (clone $footer)->max('sort') + 1,
                    'is_active' => true, 'new_tab' => false, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $header()->where('url', $url)->update(['is_active' => false]);
        }

        Menu::flush();
    }

    public function down(): void
    {
        DB::table('menu_items')->where('location', 'header')->where('source', 'tools')->delete();
        DB::table('menu_items')->where('location', 'header')->whereNull('parent_id')->whereIn('url', ['/about', '/blog'])->update(['is_active' => true]);
        Schema::table('product_categories', fn (Blueprint $t) => $t->dropColumn('menu'));
        Menu::flush();
    }
};
