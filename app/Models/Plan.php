<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Currency;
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
        'price_inr' => 'decimal:2',
        'compare_price_inr' => 'decimal:2',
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

    /**
     * Price in the visitor's currency: Taka in Bangladesh, Rupees in India, US dollars elsewhere
     * (the plan's own ₹ / $ price, else the Taka price converted with the admin's rate).
     *
     * @return array{amount: float, currency: string}
     */
    public function priceFor(?string $currency = null): array
    {
        $currency ??= current_currency();

        $amount = self::bdtIn($currency, $this->price_bdt, $this->ownPrice($currency));

        return $amount === null ? ['amount' => (float) $this->price_bdt, 'currency' => 'BDT'] : ['amount' => $amount, 'currency' => $currency];
    }

    /** The plan's own price typed in for a currency (null = convert from Taka). */
    public function ownPrice(string $currency): ?float
    {
        $v = match ($currency) {
            'USD' => $this->price_usd,
            'INR' => $this->price_inr,
            default => $this->price_bdt,
        };

        return $v === null || $v === '' ? null : (float) $v;
    }

    /** The old (crossed-out) price in the same currency as priceFor(), or null. */
    public function comparePriceFor(?string $currency = null): ?float
    {
        if (! $this->compare_price_bdt || (float) $this->compare_price_bdt <= (float) $this->price_bdt) {
            return null;
        }
        $price = $this->priceFor($currency);
        if ($price['currency'] === 'BDT') {
            return (float) $this->compare_price_bdt;
        }
        if ($price['currency'] === 'INR' && $this->compare_price_inr && (float) $this->compare_price_inr > $price['amount']) {
            return (float) $this->compare_price_inr;
        }

        return $price['amount'] > 0 ? round($price['amount'] * (float) $this->compare_price_bdt / max(1, (float) $this->price_bdt), 2) : null;
    }

    /** A Taka amount in another currency: the own price when given, else converted; null when there is no rate. */
    public static function bdtIn(string $currency, float|string|null $bdt, float|string|null $own = null): ?float
    {
        if ($currency === 'BDT') {
            return $bdt === null ? null : (float) $bdt;
        }
        if ($own !== null && $own !== '') {
            return (float) $own;
        }

        return Currency::fromBdt($bdt, $currency);
    }

    /** A Taka amount in dollars: the given $ price if there is one, else the admin's exchange rate. */
    public static function usd(float|string|null $bdt, float|string|null $own = null): ?float
    {
        return self::bdtIn('USD', $bdt, $own);
    }

    /**
     * Months of license time this plan buys (3, 6, 8, 12, 24…), for renewals and extensions; null for lifetime,
     * one-time and trial plans. Order: the plan's license months, its license code (term:N / plan:code:N),
     * its own length in days, then the billing period.
     */
    public function termMonths(): ?int
    {
        if ($this->is_trial) {
            return null;
        }
        if ((int) $this->license_months > 0) {
            return (int) $this->license_months;
        }
        $code = trim((string) $this->license_plan_code);
        if (preg_match('/^(?:term|renew):(\d+)$/', $code, $m) || preg_match('/^plan:[^:]+:(\d+)$/', $code, $m)) {
            return (int) $m[1] ?: null;
        }
        if ($code === 'lifetime' || str_starts_with($code, 'trial:')) {
            return null;
        }
        if ((int) $this->duration_days > 0) {
            return max(1, (int) round($this->duration_days / 30.44));
        }

        return match ($this->billing_period) {
            'monthly' => 1, 'quarterly' => 3, 'half_yearly' => 6, 'yearly' => 12, default => null,
        };
    }

    public function periodLabel(): string
    {
        return __('site.period.'.$this->billing_period);
    }
}
