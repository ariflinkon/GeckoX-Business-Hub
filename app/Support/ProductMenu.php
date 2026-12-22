<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the Products and Tools mega menus from the catalog: one section per product category of that menu
 * (Admin → Catalog → Product categories → Shown in). In Products the products of a section stand under their
 * niche (Admin → Catalog → Product niches), those without a niche last.
 * Cached until a product, category or menu link changes (Menu::flush), so a page view costs no queries.
 */
class ProductMenu
{
    /** Header menus the catalog can fill (menu_items.source and product_categories.menu) => label in the admin. */
    public const MENUS = ['products' => 'Products menu', 'tools' => 'Tools menu'];

    public const PER_COLUMN = 6;

    /** Products under one niche heading; the rest is behind "See all". */
    public const PER_NICHE = 5;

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
        $row = fn (array $r) => $r + ['description' => null, 'icon' => null, 'group' => null, 'badge' => null, 'meta' => null, 'image' => null, 'niche' => null, 'niche_icon' => null, 'niche_url' => null, 'section_icon' => null, 'section_url' => null, 'section_count' => 0, 'new_tab' => 0, 'is_active' => 1];

        $products = Product::query()->where('is_active', true)->where('type', 'saas')
            ->orderBy('sort')->inMenu($menu)
            ->get(['id', 'slug', 'name', 'tagline', 'logo', 'hosting', 'product_category_id', 'product_niche_id', 'is_featured']);
        $categories = ProductCategory::active()->where('menu', $menu)->get()->keyBy('id');
        $niches = $menu === 'products' ? ProductNiche::active()->get()->keyBy('id') : collect();
        $sort = 1;
        $seeAll = fn (int $count) => json_encode(['en' => __('site.products_menu.see_all', ['count' => $count], 'en'), 'bn' => __('site.products_menu.see_all', ['count' => strtr((string) $count, self::BN_DIGITS)], 'bn')], JSON_UNESCAPED_UNICODE);

        // "All products" / "All tools": the link in the bottom line of the panel.
        $rows = [$row(['url' => '/'.$menu, 'label' => $both("site.{$menu}_menu.all"), 'description' => $both("site.{$menu}_menu.all_desc"), 'icon' => 'squares-2x2', 'sort' => 0])];

        // Every category gets its section (Cloud, Excel, Desktop, Mobile; Online tools), even before it has a product.
        $byCat = $products->groupBy(fn ($p) => $categories->has($p->product_category_id) ? $p->product_category_id : 0);
        $columns = $categories->map(fn ($cat) => $byCat->get($cat->id, collect()));
        if ($byCat->has(0)) {
            $columns->put(0, $byCat->get(0));
        }

        $limit = $columns->count() === 1 ? self::PER_SINGLE : self::PER_COLUMN;
        foreach ($columns as $catId => $items) {
            $cat = $categories->get($catId);
            $group = $cat ? $json($cat->name) : $both("site.{$menu}_menu.other");
            $section = ['group' => $group, 'section_icon' => $cat?->icon ?: 'cube', 'section_url' => '/'.$menu.($cat ? '?category='.$cat->slug : ''), 'section_count' => $items->count()];
            if ($items->isEmpty()) {
                $rows[] = $row(['url' => '/'.$menu.'?category='.$cat->slug, 'label' => $both("site.{$menu}_menu.soon"), 'description' => $json($cat->description),
                    'icon' => $cat->icon ?: 'cube', 'meta' => $both('site.products_menu.soon_meta'), 'sort' => $sort++] + $section);

                continue;
            }
            $product = fn ($p) => [
                'url' => '/'.$p->slug,
                'label' => $json($p->name),
                'description' => $json($p->tagline),
                'icon' => $cat?->icon ?: 'cube',
                'image' => $p->logo,
                'meta' => $p->hosting ? $both('site.hosting.'.$p->hosting) : null,
            ] + $section;
            if ($menu === 'products') {
                $byNiche = $items->groupBy(fn ($p) => $niches->has($p->product_niche_id) ? $p->product_niche_id : 0);
                foreach ([...$niches->keys(), 0] as $nicheId) {
                    $own = $byNiche->get($nicheId, collect());
                    $niche = $niches->get($nicheId);
                    $head = [
                        'niche' => $niche ? $json($niche->name) : $both('site.products_menu.no_niche'),
                        'niche_icon' => $niche?->icon ?: 'squares-2x2',
                        'niche_url' => $niche ? $section['section_url'].(str_contains($section['section_url'], '?') ? '&' : '?').'niche='.$niche->slug : null,
                    ];
                    foreach ($own->take(self::PER_NICHE) as $p) {
                        $rows[] = $row(['sort' => $sort++] + $head + $product($p));
                    }
                    if ($own->count() > self::PER_NICHE) {
                        $rows[] = $row(['url' => $head['niche_url'] ?? $section['section_url'], 'label' => $seeAll($own->count()), 'icon' => 'arrow-right', 'sort' => $sort++] + $head + $section);
                    }
                }

                continue;
            }
            foreach ($items->take($limit) as $p) {
                $rows[] = $row(['sort' => $sort++] + $product($p));
            }
            if ($cat && $items->count() > $limit) {
                $rows[] = $row(['url' => '/'.$menu.'?category='.$cat->slug, 'label' => $seeAll($items->count()), 'icon' => 'arrow-right', 'sort' => $sort++] + $section);
            }
        }

        return $rows;
    }
}
