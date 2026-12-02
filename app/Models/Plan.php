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

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function durationDays(): ?int
    {
        return $this->duration_days ?: (self::PERIODS[$this->billing_period] ?? null);
    }

    /** Price in the visitor's currency: Taka in Bangladesh, US dollars elsewhere (the plan's own $ price, else converted). */
    public function priceFor(?string $currency = null): array
    {
        $currency ??= current_currency();
        if ($currency === 'USD' && ($usd = $this->usd($this->price_bdt, $this->price_usd)) !== null) {
            return ['amount' => $usd, 'currency' => 'USD'];
        }

        return ['amount' => (float) $this->price_bdt, 'currency' => 'BDT'];
    }

    /** The old (crossed-out) price in the same currency as priceFor(), or null. */
    public function comparePriceFor(?string $currency = null): ?float
    {
        if (! $this->compare_price_bdt || (float) $this->compare_price_bdt <= (float) $this->price_bdt) {
            return null;
        }
        $price = $this->priceFor($currency);
        if ($price['currency'] === 'USD') {
            return $price['amount'] > 0 ? round($price['amount'] * (float) $this->compare_price_bdt / max(1, (float) $this->price_bdt), 2) : null;
        }

        return (float) $this->compare_price_bdt;
    }

    /** A Taka amount in dollars: the given $ price if there is one, else the admin's exchange rate. */
    public static function usd(float|string|null $bdt, float|string|null $own = null): ?float
    {
        if ($own !== null && $own !== '') {
            return (float) $own;
        }
        $rate = (float) setting('payment.usd_rate', 0);
        if ($rate <= 0 || $bdt === null) {
            return null;
        }
        $v = (float) $bdt / $rate;
        if ($v <= 0) {
            return 0.0;
        }

        return setting('payment.usd_round', 'whole') === '99' ? max(0.99, ceil($v) - 0.01) : (float) ceil($v);
    }

    public function periodLabel(): string
    {
        return __('site.period.'.$this->billing_period);
    }
}
