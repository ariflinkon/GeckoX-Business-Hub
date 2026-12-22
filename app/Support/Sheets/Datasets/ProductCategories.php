<?php

namespace App\Support\Sheets\Datasets;

use App\Models\ProductCategory;
use App\Support\ProductMenu;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductCategories extends Dataset
{
    public function label(): string
    {
        return 'product categories';
    }

    public function model(): string
    {
        return ProductCategory::class;
    }

    public function key(): ?string
    {
        return 'slug';
    }

    public function query(): Builder
    {
        return ProductCategory::query()->orderBy('sort')->orderBy('id');
    }

    protected function newRecord(): Model
    {
        return new ProductCategory(['is_active' => true, 'sort' => 0, 'menu' => 'products']);
    }

    protected function columns(): array
    {
        return [
            Field::text('slug')->required(),
            Field::translated('name', 190, true),
            Field::translated('description', 2000),
            Field::text('icon', max: 100),
            Field::choice('menu', ProductMenu::MENUS),
            Field::bool('is_active'),
            Field::int('sort'),
        ];
    }

    protected function check(Model $record): ?string
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $record->slug)) {
            return 'slug: use lowercase letters, numbers and dashes';
        }

        return ProductCategory::where('slug', $record->slug)->whereKeyNot($record->getKey() ?? 0)->exists() ? 'slug "'.$record->slug.'" is already used' : null;
    }
}
