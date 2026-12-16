<?php

namespace App\Models;

use App\Services\Marketing\Audience;
use Illuminate\Database\Eloquent\Model;

/**
 * A discount code. Targeting matrix: division, products, product categories, plans, billing cycles, new purchase or
 * renewal, and which customers (new, returning, listed accounts, Outreach segments). Limits: total uses, uses per
 * customer, minimum order (per currency) and a start/end time. Fixed discounts can carry their own amount per currency.
 */
class Coupon extends Model
{
    public const CURRENCIES = ['BDT' => '৳', 'INR' => '₹', 'USD' => '$'];

    public const APPLIES_TO = ['all' => 'New purchases and renewals', 'new' => 'New purchases only', 'renewal' => 'Renewals and extensions only'];

    public const CUSTOMERS = ['all' => 'Everyone', 'new' => 'First-time buyers', 'returning' => 'Returning customers', 'listed' => 'Only the accounts / segments below'];

    protected $guarded = ['id'];

    protected $casts = [
        'plan_ids' => 'array',
        'product_ids' => 'array',
        'category_ids' => 'array',
        'billing_periods' => 'array',
        'user_ids' => 'array',
        'segment_ids' => 'array',
        'fixed_amounts' => 'array',
        'min_amounts' => 'array',
        'value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function popups()
    {
        return $this->hasMany(PopupCampaign::class);
    }

    public static function findCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::where('code', $code)->first();
    }

    /** Live right now (switched on, inside its dates, uses left). */
    public function isLive(): bool
    {
        $now = now();

        return $this->is_active && ! ($this->starts_at && $this->starts_at->isAfter($now)) && ! ($this->ends_at && $this->ends_at->isBefore($now))
            && ! ($this->max_uses !== null && $this->used_count >= $this->max_uses);
    }

    /**
     * Why this coupon cannot be used for the plan, or null when it can.
     *
     * $ctx (all optional): user (?User), email (?string), renewal (bool), currency (BDT|INR|USD),
     * amount (subtotal in that currency), amount_bdt (subtotal in Taka).
     * Codes: expired, used_up, not_for_plan, not_for_new, not_for_renewal, not_for_you, already_used, min_amount.
     */
    public function problemFor(Plan $plan, array $ctx = []): ?string
    {
        $plan->loadMissing('product');
        $now = now();
        $user = $ctx['user'] ?? null;
        $email = strtolower(trim((string) ($ctx['email'] ?? $user?->email ?? '')));
        $currency = strtoupper((string) ($ctx['currency'] ?? 'BDT'));
        $renewal = (bool) ($ctx['renewal'] ?? false);
        $ids = fn ($list) => array_map('intval', (array) $list);

        if (! $this->is_active || ($this->starts_at && $this->starts_at->isAfter($now)) || ($this->ends_at && $this->ends_at->isBefore($now))) {
            return 'expired';
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'used_up';
        }
        if (($this->division && $plan->product?->division !== $this->division)
            || (! empty($this->plan_ids) && ! in_array($plan->id, $ids($this->plan_ids), true))
            || (! empty($this->product_ids) && ! in_array((int) $plan->product_id, $ids($this->product_ids), true))
            || (! empty($this->category_ids) && ! in_array((int) $plan->product?->product_category_id, $ids($this->category_ids), true))
            || (! empty($this->billing_periods) && ! in_array($plan->billing_period, (array) $this->billing_periods, true))) {
            return 'not_for_plan';
        }
        if (($this->applies_to ?? 'all') === 'new' && $renewal) {
            return 'not_for_new';
        }
        if (($this->applies_to ?? 'all') === 'renewal' && ! $renewal) {
            return 'not_for_renewal';
        }
        if (($who = $this->customerProblem($user, $email)) !== null) {
            return $who;
        }
        if ($this->per_customer_limit && ($user || $email !== '') && $this->usesBy($user, $email) >= $this->per_customer_limit) {
            return 'already_used';
        }
        $amount = array_key_exists('amount', $ctx) ? (float) $ctx['amount'] : null;
        $min = $this->minimumFor($currency);
        if ($min !== null && $min > 0) {
            $compare = $currency === 'BDT' ? (float) ($ctx['amount_bdt'] ?? $amount ?? $plan->price_bdt) : $amount;
            if ($compare !== null && $compare < $min) {
                return 'min_amount';
            }
        } elseif ($this->min_amount && (float) ($ctx['amount_bdt'] ?? $plan->price_bdt) < (float) $this->min_amount) {
            // No minimum set for this currency: the Taka minimum applies to the Taka price.
            return 'min_amount';
        }

        return null;
    }

    /** The visitor-facing reason for a problem code from problemFor(). */
    public static function message(string $problem): string
    {
        return trans()->has('site.checkout.coupon_'.$problem) ? __('site.checkout.coupon_'.$problem) : __('promo.coupon.'.$problem);
    }

    /** Minimum order in a currency (BDT uses min_amount), or null when none is set for it. */
    public function minimumFor(string $currency): ?float
    {
        if ($currency === 'BDT') {
            return $this->min_amount !== null ? (float) $this->min_amount : null;
        }
        $v = ($this->min_amounts ?? [])[$currency] ?? null;

        return $v === null || $v === '' ? null : (float) $v;
    }

    /** Who may use it: new / returning buyers, listed accounts, Outreach segments. */
    protected function customerProblem(?User $user, string $email): ?string
    {
        $scope = $this->customers ?? 'all';
        if ($scope === 'all') {
            return null;
        }
        if ($scope === 'new' || $scope === 'returning') {
            // Unknown buyer (not signed in yet): checked again when the order is placed.
            if (! $user && $email === '') {
                return null;
            }
            $bought = Order::query()->whereIn('payment_status', ['paid', 'refunded'])->where('amount', '>', 0)
                ->where(fn ($q) => $q->when($user, fn ($q) => $q->where('user_id', $user->id))->when($email !== '', fn ($q) => $q->orWhere('email', $email)))
                ->exists();

            return ($scope === 'new' && $bought) || ($scope === 'returning' && ! $bought) ? 'not_for_you' : null;
        }
        // listed (unknown buyer: checked again when the order is placed)
        if (! $user && $email === '') {
            return null;
        }
        if ($user && in_array($user->id, array_map('intval', (array) $this->user_ids), true)) {
            return null;
        }
        foreach (Segment::whereIn('id', array_map('intval', (array) $this->segment_ids))->get() as $segment) {
            if ($email !== '' && app(Audience::class)->query((array) $segment->rules)->where('email', $email)->exists()) {
                return null;
            }
        }

        return 'not_for_you';
    }

    /** How many orders this customer placed with the code (failed and cancelled orders do not count). */
    public function usesBy(?User $user, ?string $email = null): int
    {
        $email = strtolower(trim((string) ($email ?? $user?->email ?? '')));

        return $this->redemptions()
            ->where(fn ($q) => $q->when($user, fn ($q) => $q->where('user_id', $user->id))->when($email !== '', fn ($q) => $q->orWhere('email', $email)))
            ->where(fn ($q) => $q->whereNull('order_id')->orWhereHas('order', fn ($o) => $o->whereNotIn('payment_status', ['failed', 'cancelled'])->whereNotIn('status', ['cancelled'])))
            ->count();
    }

    /**
     * The discount on an amount in a currency. Percent coupons work the same in every currency. A fixed coupon uses its own
     * amount for that currency when set; otherwise its Taka value is scaled by the plan's own price ratio ($amountBdt) or,
     * without that, by the exchange rate in Admin → Payments.
     */
    public function discountOn(float $amount, string $currency = 'BDT', ?float $amountBdt = null): float
    {
        $currency = strtoupper($currency);
        if ($this->type === 'fixed') {
            $off = $this->fixedValueFor($currency, $amount, $amountBdt);
        } else {
            $off = $amount * min(100, (float) $this->value) / 100;
        }
        $off = min($amount, max(0, $off));

        return $currency === 'BDT' ? round($off) : round($off, 2);
    }

    public function fixedValueFor(string $currency, ?float $amount = null, ?float $amountBdt = null): float
    {
        if ($currency === 'BDT') {
            return (float) $this->value;
        }
        $own = ($this->fixed_amounts ?? [])[$currency] ?? null;
        if ($own !== null && $own !== '') {
            return (float) $own;
        }
        if ($amount !== null && $amountBdt) {
            return (float) $this->value * $amount / $amountBdt;
        }
        $rate = (float) setting('payment.'.strtolower($currency).'_rate', 0);

        return $rate > 0 ? (float) $this->value / $rate : 0.0;
    }

    /** "20%" or "৳500" (with the other currencies' amounts when set), for the admin and popups. */
    public function label(string $currency = 'BDT'): string
    {
        if ($this->type !== 'fixed') {
            return rtrim(rtrim((string) $this->value, '0'), '.').'%';
        }

        return money($this->fixedValueFor($currency), $currency);
    }

    /** Remember who used the code on which order; used_count goes up too. */
    public function redeem(Order $order, float $discount = 0): void
    {
        $this->redemptions()->create([
            'order_id' => $order->id, 'user_id' => $order->user_id, 'email' => strtolower((string) $order->email),
            'currency' => $order->currency ?: 'BDT', 'discount' => $discount,
        ]);
        $this->increment('used_count');
    }
}
