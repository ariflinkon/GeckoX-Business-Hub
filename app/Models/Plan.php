<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasTranslations;

    protected array $translatable = ['name', 'summary', 'cta_label'];

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'is_popular' => 'boolean',
        'is_active' => 'boolean',
        'requires_license' => 'boolean',
        'price_bdt' => 'decimal:2',
        'compare_price_bdt' => 'decimal:2',
        'price_usd' => 'decimal:2',
        'renewal_price_bdt' => 'decimal:2',
        'is_trial' => 'boolean',
    ];

    public const PERIODS = [
        'monthly' => 30, 'quarterly' => 90, 'half_yearly' => 182, 'yearly' => 365, 'lifetime' => null, 'one_time' => null,
    ];

    public function product() { return $this->belongsTo(Product::class); }

    public function durationDays(): ?int
    {
        return $this->duration_days ?: (self::PERIODS[$this->billing_period] ?? null);
    }

    /** Price in the visitor's currency: BDT for Bangla visitors, USD (if set) for others. */
    public function priceFor(?string $currency = null): array
    {
        $currency ??= current_currency();
        if ($currency === 'USD' && $this->price_usd !== null) {
            return ['amount' => (float) $this->price_usd, 'currency' => 'USD'];
        }

        return ['amount' => (float) $this->price_bdt, 'currency' => 'BDT'];
    }

    public function periodLabel(): string
    {
        return __('site.period.'.$this->billing_period);
    }
}
