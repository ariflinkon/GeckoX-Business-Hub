<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Plan;
use App\Models\Product;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Prices and plans of products (or of service packages). One row per plan. */
class Plans extends Dataset
{
    public const PERIODS = ['monthly' => 'Monthly', 'quarterly' => '3 months', 'half_yearly' => '6 months', 'yearly' => 'Yearly', 'lifetime' => 'Lifetime', 'one_time' => 'One time'];

    public function __construct(public string $type = 'saas') {}

    public function label(): string
    {
        return $this->type === 'package' ? 'package prices' : 'plans & prices';
    }

    public function model(): string
    {
        return Plan::class;
    }

    public function query(): Builder
    {
        return Plan::query()->whereHas('product', fn ($q) => $q->where('type', $this->type))->with('product')->orderBy('product_id')->orderBy('sort')->orderBy('id');
    }

    protected function newRecord(): Model
    {
        return new Plan(['is_active' => true, 'sort' => 0, 'billing_period' => $this->type === 'package' ? 'one_time' : 'yearly', 'requires_license' => $this->type === 'saas']);
    }

    protected function title(Model $record): string
    {
        return ($record->product?->slug ?? '?').' · '.($record->name['en'] ?? '');
    }

    protected function columns(): array
    {
        $software = $this->type === 'saas';

        return array_values(array_filter([
            Field::text('product')->required()->writeUsing(fn (Plan $p) => $p->product?->slug)->readUsing(function (Plan $p, string $v) {
                $product = $v === '' ? null : Product::where('type', $this->type)->where('slug', $v)->first();
                if (! $product) {
                    return $v === '' ? 'product is required (its slug)' : 'product: no '.($this->type === 'package' ? 'package' : 'product').' with slug "'.$v.'"';
                }
                $p->product_id = $product->id;
                $p->setRelation('product', $product);

                return null;
            }),
            Field::translated('name', 190, true),
            Field::translated('summary', 1000),
            Field::money('price_bdt')->required(),
            Field::money('compare_price_bdt'),
            Field::money('price_usd'),
            Field::money('price_inr'),
            Field::money('compare_price_inr'),
            $software ? Field::money('renewal_price_bdt') : null,
            Field::choice('billing_period', self::PERIODS),
            Field::int('duration_days'),
            $software ? Field::text('license_plan_code') : null,
            $software ? Field::int('max_activations') : null,
            $software ? Field::bool('requires_license') : null,
            $software ? Field::bool('is_trial') : null,
            $software ? Field::text('download_url', max: 1000) : null,
            $software ? null : Field::int('deposit_percent'),
            $software ? null : Field::int('delivery_days'),
            Field::bool('is_popular'),
            Field::bool('is_active'),
            Field::int('sort'),
        ]));
    }

    protected function check(Model $record): ?string
    {
        if ((float) $record->price_bdt < 0) {
            return 'price_bdt cannot be below 0';
        }
        if (filled($record->deposit_percent) && ($record->deposit_percent < 10 || $record->deposit_percent > 90)) {
            return 'deposit_percent must be between 10 and 90';
        }

        return null;
    }
}
