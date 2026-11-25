<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'plan_ids' => 'array',
        'value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public static function findCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::where('code', $code)->first();
    }

    /** Why this coupon cannot be used for the plan, or null when it can. */
    public function problemFor(Plan $plan): ?string
    {
        $now = now();

        return match (true) {
            ! $this->is_active, $this->starts_at && $this->starts_at->isAfter($now), $this->ends_at && $this->ends_at->isBefore($now) => 'expired',
            $this->max_uses !== null && $this->used_count >= $this->max_uses => 'used_up',
            $this->division && $plan->product?->division !== $this->division,
            ! empty($this->plan_ids) && ! in_array($plan->id, array_map('intval', $this->plan_ids), true) => 'not_for_plan',
            $this->min_amount && (float) $plan->price_bdt < (float) $this->min_amount => 'min_amount',
            default => null,
        };
    }

    public function discountOn(float $amount): float
    {
        $off = $this->type === 'fixed' ? (float) $this->value : $amount * min(100, (float) $this->value) / 100;

        return round(min($amount, max(0, $off)));
    }
}
