<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Software products (type saas) or service packages (type package): same table. */
class Products extends Dataset
{
    public const DIVISIONS = ['studio' => 'Studio', 'technology' => 'Technology'];

    public function __construct(public string $type = 'saas') {}

    public function label(): string
    {
        return $this->type === 'package' ? 'service packages' : 'products';
    }

    public function model(): string
    {
        return Product::class;
    }

    public function key(): ?string
    {
        return 'slug';
    }

    public function query(): Builder
    {
        return Product::query()->where('type', $this->type)->with(['category', 'niche'])->orderBy('sort')->orderBy('id');
    }

    protected function newRecord(): Model
    {
        return new Product(['type' => $this->type, 'division' => $this->type === 'package' ? 'studio' : 'technology', 'is_active' => true, 'sort' => 0]);
    }

    protected function columns(): array
    {
        $software = $this->type === 'saas';

        return array_values(array_filter([
            Field::text('slug')->required(),
            Field::translated('name', 190, true),
            Field::translated('tagline', 255),
            Field::translated('description', 60000),
            $software ? Field::text('category')->writeUsing(fn (Product $p) => $p->category?->slug)->readUsing(function (Product $p, string $v) {
                if ($v === '') {
                    $p->product_category_id = null;

                    return null;
                }
                $c = ProductCategory::where('slug', $v)->first();
                if (! $c) {
                    return 'category: no product category "'.$v.'"';
                }
                $p->product_category_id = $c->id;

                return null;
            }) : null,
            $software ? Field::text('niche')->writeUsing(fn (Product $p) => $p->niche?->slug)->readUsing(function (Product $p, string $v) {
                $n = $v === '' ? null : ProductNiche::where('slug', $v)->first();
                if ($v !== '' && ! $n) {
                    return 'niche: no product niche "'.$v.'"';
                }
                $p->product_niche_id = $n?->id;

                return null;
            }) : null,
            Field::choice('division', self::DIVISIONS),
            $software ? Field::choice('delivery', ['license_download' => 'License key + download', 'license' => 'License key only', 'download' => 'Download only']) : null,
            $software ? Field::choice('hosting', Product::allHosting()) : null,
            $software ? Field::choice('license_kind', ['device' => 'Device', 'subscription' => 'Subscription']) : null,
            $software ? Field::text('license_product_code') : null,
            Field::text('logo', max: 500),
            Field::text('cover', max: 500),
            Field::text('demo_url', max: 500),
            $software ? Field::text('docs_url', max: 500) : null,
            $software ? Field::text('download_url', max: 1000) : null,
            $software ? Field::translated('download_note', 2000) : null,
            Field::bool('is_featured'),
            Field::bool('is_active'),
            Field::int('sort'),
        ]));
    }

    protected function check(Model $record): ?string
    {
        if (! preg_match('/^[a-z0-9]+(?:[-\/][a-z0-9]+)*$/', (string) $record->slug)) {
            return 'slug: use lowercase letters, numbers and dashes, e.g. "point-of-sale"';
        }
        if (Product::where('slug', $record->slug)->whereKeyNot($record->getKey() ?? 0)->exists()) {
            return 'slug "'.$record->slug.'" is already used by another product or package';
        }
        foreach (['demo_url', 'docs_url', 'download_url'] as $u) {
            if (filled($record->{$u}) && ! filter_var($record->{$u}, FILTER_VALIDATE_URL)) {
                return $u.' is not a full web address (https://...)';
            }
        }

        return null;
    }
}
