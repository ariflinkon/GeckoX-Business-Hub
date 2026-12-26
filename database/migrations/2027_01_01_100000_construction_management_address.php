<?php

use App\Http\Middleware\HandleRedirects;
use App\Support\Menu;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Site Log is called Construction Management now, and its product page says so in its address too. The old address leads there for good.
 * An address that an administrator chose stays.
 */
return new class extends Migration
{
    private const FROM = 'construction-daily-log';

    private const TO = 'construction-management-software';

    public function up(): void
    {
        $free = ! DB::table('products')->where('slug', self::TO)->exists() && ! DB::table('pages')->where('slug', self::TO)->exists();
        if ($free && DB::table('products')->where('license_product_code', 'geckox-sitelog')->where('slug', self::FROM)->update(['slug' => self::TO, 'updated_at' => now()]) === 1) {
            DB::table('redirects')->updateOrInsert(['from_path' => '/'.self::FROM], ['to_url' => '/'.self::TO, 'code' => 301, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        Cache::forget(HandleRedirects::CACHE_KEY);
        Menu::flush();
        PageCache::flush();
    }

    public function down(): void
    {
        // The new address is known by then. The old one still leads to it.
    }
};
