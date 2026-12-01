<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the Products mega menu from the catalog: one column per product category,
 * each product with its icon/logo, pitch and where it runs. Cached until a product,
 * category or menu link changes (Menu::flush), so a page view costs no queries.
 */
class ProductMenu
{
    public const PER_COLUMN = 6;

    public const CACHE_KEY = 'geckox.menu.products';

    private const BN_DIGITS = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

    /** Menu-item-shaped rows for a header item whose source is 'products'. */
    public static function children(MenuItem $parent): Collection
    {
        $rows = array_map(fn (array $row) => $row + ['parent_id' => $parent->id, 'location' => $parent->location], Cache::rememberForever(self::CACHE_KEY, fn () => self::rows()));

        return MenuItem::hydrate($rows);
    }

    /** @return list<array<string, mixed>> plain arrays only: the cache refuses objects */
    public static function rows(): array
    {
        $both = fn (string $key, array $replace = []) => json_encode(['en' => __($key, $replace, 'en'), 'bn' => __($key, $replace, 'bn')], JSON_UNESCAPED_UNICODE);
        $json = fn ($v) => $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE);
        $row = fn (array $r) => $r + ['description' => null, 'icon' => null, 'group' => null, 'badge' => null, 'meta' => null, 'image' => null, 'new_tab' => 0, 'is_active' => 1];

        // Lead link in the highlighted column.
        $rows = [$row(['url' => '/products', 'label' => $both('site.products_menu.all'), 'description' => $both('site.products_menu.all_desc'), 'icon' => 'squares-2x2', 'sort' => 0])];

        $products = Product::query()->where('is_active', true)->where('type', 'saas')
            ->orderBy('sort')->get(['id', 'slug', 'name', 'tagline', 'logo', 'hosting', 'product_category_id', 'is_featured']);
        $categories = ProductCategory::active()->get()->keyBy('id');
        $sort = 1;

        // Every category gets its column (Cloud, Excel, Desktop, Mobile), even before it has a product.
        $byCat = $products->groupBy(fn ($p) => $categories->has($p->product_category_id) ? $p->product_category_id : 0);
        $columns = $categories->map(fn ($cat) => $byCat->get($cat->id, collect()));
        if ($byCat->has(0)) {
            $columns->put(0, $byCat->get(0));
        }

        foreach ($columns as $catId => $items) {
            $cat = $categories->get($catId);
            $group = $cat ? $json($cat->name) : $both('site.products_menu.other');
            if ($items->isEmpty()) {
                $rows[] = $row(['url' => '/products?category='.$cat->slug, 'label' => $both('site.products_menu.soon'), 'description' => $json($cat->description),
                    'icon' => $cat->icon ?: 'cube', 'group' => $group, 'meta' => $both('site.products_menu.soon_meta'), 'sort' => $sort++]);

                continue;
            }
            foreach ($items->take(self::PER_COLUMN) as $p) {
                $rows[] = $row([
                    'url' => '/products/'.$p->slug,
                    'label' => $json($p->name),
                    'description' => $json($p->tagline),
                    'icon' => $cat?->icon ?: 'cube',
                    'image' => $p->logo,
                    'group' => $group,
                    'meta' => $p->hosting ? $both('site.hosting.'.$p->hosting) : null,
                    'sort' => $sort++,
                ]);
            }
            if ($cat && $items->count() > self::PER_COLUMN) {
                $rows[] = $row(['url' => '/products?category='.$cat->slug, 'label' => json_encode(['en' => __('site.products_menu.see_all', ['count' => $items->count()], 'en'), 'bn' => __('site.products_menu.see_all', ['count' => strtr((string) $items->count(), self::BN_DIGITS)], 'bn')], JSON_UNESCAPED_UNICODE), 'icon' => 'arrow-right', 'group' => $group, 'sort' => $sort++]);
            }
        }

        return $rows;
    }
}
