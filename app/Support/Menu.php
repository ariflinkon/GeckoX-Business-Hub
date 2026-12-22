<?php

namespace App\Support;

use App\Models\MenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Menu
{
    public const LOCATIONS = [
        'header' => 'Header (main navigation)',
        'footer_studio' => 'Footer column: GeckoX Studio',
        'footer_technology' => 'Footer column: GeckoX Technology',
        'footer_company' => 'Footer column: Company',
        'footer_legal' => 'Footer bottom: Legal links',
    ];

    public static function get(string $location): Collection
    {
        try {
            // Cache plain rows: Laravel 13 refuses to unserialize objects from the cache by default.
            $rows = Cache::rememberForever("geckox.menu.$location", fn () => MenuItem::query()
                ->where('location', $location)->where('is_active', true)->orderBy('sort')
                ->get()->map(fn (MenuItem $item) => $item->getAttributes())->all());

            $items = MenuItem::hydrate($rows);
            $top = $items->whereNull('parent_id')->values();
            foreach ($top as $item) {
                $children = $items->where('parent_id', $item->id)->values();
                // An item filled from the catalog: product columns first, hand-made links after.
                if (isset(ProductMenu::MENUS[$item->source])) {
                    $children = ProductMenu::children($item)->concat($children)->values();
                }
                $item->setRelation('children', $children);
            }

            return $top;
        } catch (Throwable) {
            return collect();
        }
    }

    public static function flush(): void
    {
        foreach (array_keys(self::LOCATIONS) as $location) {
            Cache::forget("geckox.menu.$location");
        }
        foreach (array_keys(ProductMenu::MENUS) as $menu) {
            Cache::forget(ProductMenu::cacheKey($menu));
        }
    }
}
