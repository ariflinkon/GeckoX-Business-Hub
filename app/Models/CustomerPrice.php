<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer's own price for a plan (table customer_custom_prices), e.g. a renewal rate kept at ৳1,500/year after the
 * public price went up to ৳2,500. Applies to renewals and extensions only, or to every purchase of that plan.
 * Without a plan it covers every plan of the product. Checkout uses it before the public price (App\Services\Pricing).
 */
class CustomerPrice extends Model
{
    protected $table = 'customer_custom_prices';

    protected $guarded = ['id'];

    protected $casts = [
        'price_bdt' => 'decimal:2',
        'price_inr' => 'decimal:2',
        'price_usd' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public const APPLIES = ['renewal' => 'Renewals and extensions only', 'all' => 'Every purchase of this plan'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    protected static function booted(): void
    {
        // A plan's product is filled in, so "every plan of a product" and "this plan" can be looked up the same way.
        static::saving(function (self $p) {
            if ($p->plan_id && ! $p->product_id) {
                $p->product_id = Plan::whereKey($p->plan_id)->value('product_id');
            }
        });
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** The best matching active price for this customer, plan and kind of purchase (a plan-specific one beats a product-wide one). */
    public static function for(?User $user, Plan $plan, bool $renewal): ?self
    {
        if (! $user) {
            return null;
        }

        return static::active()->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('plan_id', $plan->id)->orWhere(fn ($q) => $q->whereNull('plan_id')->where('product_id', $plan->product_id)))
            ->when(! $renewal, fn ($q) => $q->where('applies_to', 'all'))
            ->orderByRaw('plan_id IS NULL')->latest('id')->first();
    }

    /** This price in a currency: its own ₹ / $ amount, else the Taka amount converted. */
    public function amountIn(string $currency): ?float
    {
        return Plan::bdtIn($currency, $this->price_bdt, match ($currency) {
            'USD' => $this->price_usd,
            'INR' => $this->price_inr,
            default => null,
        });
    }

    public function label(): string
    {
        return money($this->price_bdt).($this->price_inr ? ' · '.money($this->price_inr, 'INR') : '').($this->price_usd ? ' · '.money($this->price_usd, 'USD') : '');
    }
}
