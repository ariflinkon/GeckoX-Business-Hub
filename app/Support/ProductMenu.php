<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the Products and Tools mega menus from the catalog: one column per product category of that menu
 * (Admin → Catalog → Product categories → Shown in), each product with its icon/logo, pitch and where it runs.
 * Cached until a product, category or menu link changes (Menu::flush), so a page view costs no queries.
 */
class ProductMenu
{
    /** Header menus the catalog can fill (menu_items.source and product_categories.menu) => label in the admin. */
    public const MENUS = ['products' => 'Products menu', 'tools' => 'Tools menu'];

    public const PER_COLUMN = 6;

    /** A menu with a single category spreads it over the four columns, so it can show more. */
    public const PER_SINGLE = 16;

    public const CACHE_KEY = 'geckox.menu.products';

    public static function cacheKey(string $menu): string
    {
        return $menu === 'products' ? self::CACHE_KEY : 'geckox.menu.catalog.'.$menu;
    }

    private const BN_DIGITS = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

    /** Menu-item-shaped rows for a header item whose source is 'products' or 'tools'. */
    public static function children(MenuItem $parent): Collection
    {
        $rows = array_map(fn (array $row) => $row + ['parent_id' => $parent->id, 'location' => $parent->location], Cache::rememberForever(self::cacheKey($parent->source), fn () => self::rows($parent->source)));

        return MenuItem::hydrate($rows);
    }

    /** @return list<array<string, mixed>> plain arrays only: the cache refuses objects */
    public static function rows(string $menu = 'products'): array
    {
        $both = fn (string $key, array $replace = []) => json_encode(['en' => __($key, $replace, 'en'), 'bn' => __($key, $replace, 'bn')], JSON_UNESCAPED_UNICODE);
        $json = fn ($v) => $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE);
        $row = fn (array $r) => $r + ['description' => null, 'icon' => null, 'group' => null, 'badge' => null, 'meta' => null, 'image' => null, 'new_tab' => 0, 'is_active' => 1];

        $products = Product::query()->where('is_active', true)->where('type', 'saas')
            ->orderBy('sort')->inMenu($menu)
            ->get(['id', 'slug', 'name', 'tagline', 'logo', 'hosting', 'product_category_id', 'is_featured']);
        // Tools has no dropdown until its first tool is added: the header then shows a plain link to /tools.
        if ($menu === 'tools' && $products->isEmpty()) {
            return [];
        }
        $categories = ProductCategory::active()->where('menu', $menu)->get()->keyBy('id');
        if ($menu === 'tools') {
            $categories = $categories->filter(fn ($c) => $products->contains('product_category_id', $c->id));
        }
        $sort = 1;

        // "All products" / "All tools": the link in the bottom line of the panel.
        $rows = [$row(['url' => '/'.$menu, 'label' => $both("site.{$menu}_menu.all"), 'description' => $both("site.{$menu}_menu.all_desc"), 'icon' => 'squares-2x2', 'sort' => 0])];

        // In Products every category gets its column (Cloud, Excel, Desktop, Mobile), even before it has a product.
        $byCat = $products->groupBy(fn ($p) => $categories->has($p->product_category_id) ? $p->product_category_id : 0);
        $columns = $categories->map(fn ($cat) => $byCat->get($cat->id, collect()));
        if ($byCat->has(0)) {
            $columns->put(0, $byCat->get(0));
        }

        $limit = $columns->count() === 1 ? self::PER_SINGLE : self::PER_COLUMN;
        foreach ($columns as $catId => $items) {
            $cat = $categories->get($catId);
            $group = $cat ? $json($cat->name) : $both("site.{$menu}_menu.other");
            if ($items->isEmpty()) {
                $rows[] = $row(['url' => '/'.$menu.'?category='.$cat->slug, 'label' => $both('site.products_menu.soon'), 'description' => $json($cat->description),
                    'icon' => $cat->icon ?: 'cube', 'group' => $group, 'meta' => $both('site.products_menu.soon_meta'), 'sort' => $sort++]);

                continue;
            }
            foreach ($items->take($limit) as $p) {
                $rows[] = $row([
                    'url' => '/'.$p->slug,
                    'label' => $json($p->name),
                    'description' => $json($p->tagline),
                    'icon' => $cat?->icon ?: 'cube',
                    'image' => $p->logo,
                    'group' => $group,
                    'meta' => $p->hosting ? $both('site.hosting.'.$p->hosting) : null,
                    'sort' => $sort++,
                ]);
            }
            if ($cat && $items->count() > $limit) {
                $rows[] = $row(['url' => '/'.$menu.'?category='.$cat->slug, 'label' => json_encode(['en' => __('site.products_menu.see_all', ['count' => $items->count()], 'en'), 'bn' => __('site.products_menu.see_all', ['count' => strtr((string) $items->count(), self::BN_DIGITS)], 'bn')], JSON_UNESCAPED_UNICODE), 'icon' => 'arrow-right', 'group' => $group, 'sort' => $sort++]);
            }
        }

        return $rows;
    }
}
