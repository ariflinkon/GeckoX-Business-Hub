<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Coupon;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Model;

class Coupons extends Dataset
{
    public function label(): string
    {
        return 'coupons';
    }

    public function model(): string
    {
        return Coupon::class;
    }

    public function key(): ?string
    {
        return 'code';
    }

    protected function findByKey(string $value): ?Model
    {
        return Coupon::where('code', strtoupper(trim($value)))->first();
    }

    protected function newRecord(): Model
    {
        return new Coupon(['is_active' => true, 'type' => 'percent', 'used_count' => 0]);
    }

    protected function columns(): array
    {
        return [
            Field::text('code', max: 40)->required()->readUsing(function (Coupon $c, string $v) {
                $v = strtoupper(trim($v));
                if (! preg_match('/^[A-Z0-9_-]+$/', $v) || strlen($v) > 40) {
                    return 'code: letters, numbers, - and _ only, up to 40';
                }
                $c->code = $v;

                return null;
            }),
            Field::text('description', max: 255),
            Field::choice('type', ['percent' => 'Percent off', 'fixed' => 'Fixed taka off'])->required(),
            Field::money('value')->required(),
            Field::choice('division', Products::DIVISIONS),
            Field::money('min_amount'),
            Field::int('max_uses'),
            Field::int('used_count')->readUsing(fn () => null),   // shown for information, never imported
            Field::date('starts_at'),
            Field::date('ends_at'),
            Field::bool('is_active'),
        ];
    }

    protected function check(Model $record): ?string
    {
        if ((float) $record->value <= 0) {
            return 'value must be more than 0';
        }
        if ($record->type === 'percent' && (float) $record->value > 100) {
            return 'a percent coupon cannot be more than 100';
        }
        if ($record->starts_at && $record->ends_at && $record->ends_at->lt($record->starts_at)) {
            return 'ends_at is before starts_at';
        }

        return null;
    }
}
