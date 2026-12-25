<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Product;
use Closure;
use Illuminate\Support\Facades\Route;

/**
 * Product pages and admin-built pages share the top level of the site (geckox.net/<slug>), so a slug may not be
 * a built-in address (blog, services, account…) and a product may not share a slug with a page, or the other way round.
 */
class Slugs
{
    private const ALWAYS = ['panel', 'admin', 'api', 'livewire', 'filament', 'uploads', 'build', 'storage', 'products', 'index'];

    /** First parts of the site's own addresses, read from the routes so new ones are covered automatically. */
    public static function reserved(): array
    {
        $first = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($r) => explode('/', $r->uri())[0])
            ->filter(fn ($s) => $s !== '' && ! str_contains($s, '{'));

        return $first->merge(self::ALWAYS)->map(fn ($s) => strtolower($s))->unique()->values()->all();
    }

    /** Validation for a product's slug. */
    public static function forProduct(?Product $record = null): Closure
    {
        return function (string $attribute, $value, Closure $fail) use ($record) {
            $value = strtolower(trim((string) $value, '/'));
            if ($record && $value === $record->slug) {
                return;   // the page of a tool may stand on an address of the site (/tenders); it only cannot be taken anew
            }
            if (in_array(explode('/', $value)[0], self::reserved(), true)) {
                $fail('This address is used by the site itself. Pick another one.');
            } elseif (Page::where('slug', $value)->exists()) {
                $fail('A page already uses this address. Pick another one.');
            }
        };
    }

    /** Validation for a page's slug. */
    public static function forPage(?Page $record = null): Closure
    {
        return function (string $attribute, $value, Closure $fail) {
            $value = strtolower(trim((string) $value, '/'));
            if (in_array(explode('/', $value)[0], self::reserved(), true)) {
                $fail('This address is used by the site itself. Pick another one.');
            } elseif (Product::where('slug', $value)->exists()) {
                $fail('A product already uses this address. Pick another one.');
            }
        };
    }
}
