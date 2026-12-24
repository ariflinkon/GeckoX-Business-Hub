<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Support\Currency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A bigger package in the middle of a paid term, for tools with `plan_change` in config/tools.php.
 * It begins at once; the customer pays the difference of the two prices for the days that are left, and the end date stays.
 * A smaller package cannot begin in the middle: it is bought when the running term has ended.
 */
class PlanChange
{
    /** The licence of this product that runs on a paid term now. */
    public function running(?User $user, ?string $code): ?License
    {
        if (! $user || ! $code || ! config("tools.$code.plan_change")) {
            return null;
        }

        return License::where('user_id', $user->id)->where('product_code', $code)->where('type', 'subscription')->where('status', 'active')
            ->where('expires_at', '>', now())->orderByDesc('expires_at')->first();
    }

    /** Whether the package $to holds everything of $from, and more. Codes are kind-size, such as mobile-s. */
    public static function holds(string $code, ?string $from, ?string $to): bool
    {
        $sizes = (array) config("tools.$code.plan_change");
        [$kind, $size] = explode('-', (string) $from, 2) + [1 => ''];
        [$newKind, $newSize] = explode('-', (string) $to, 2) + [1 => ''];
        [$a, $b] = [array_search($size, $sizes, true), array_search($newSize, $sizes, true)];

        return $from !== $to && $a !== false && $b !== false && $b >= $a
            && ($newKind === $kind || in_array($kind, (array) config("tools.$code.combined.$newKind"), true));
    }

    /**
     * What the change to $plan costs today, or null when it cannot be made now.
     *
     * @return array{license: License, old: Plan, plan: Plan, days: int, of: int, until: Carbon, from: float, to: float, bdt: float}|null
     */
    public function quote(License $license, Plan $plan): ?array
    {
        if (! self::holds((string) $license->product_code, $license->plan_code, $plan->license_plan) || ! $license->expires_at?->isFuture()) {
            return null;
        }
        $old = $this->paidPlan($license);
        if (! $old || $plan->is_trial || ! $plan->is_active || $plan->termMonths() !== $old->termMonths()) {
            return null;
        }
        $until = $license->expires_at;
        $days = (int) ceil(now()->diffInSeconds($until) / 86400);
        $of = (int) round($until->copy()->subMonthsNoOverflow((int) $old->termMonths())->diffInDays($until));
        [$from, $to] = [(float) $old->price_bdt, (float) $plan->price_bdt];
        if ($to <= $from || $of < 1) {
            return null;
        }

        return ['license' => $license, 'old' => $old, 'plan' => $plan, 'days' => $days, 'of' => $of, 'until' => $until, 'from' => $from, 'to' => $to,
            'bdt' => (float) ceil(round(($to - $from) * $days / $of, 2))];
    }

    /** @return Collection<int, array<string, mixed>> every bigger package this licence can have today, the cheapest first */
    public function offers(License $license): Collection
    {
        if (! config("tools.{$license->product_code}.plan_change") || $license->type !== 'subscription' || $license->status !== 'active') {
            return collect();
        }

        return $this->plans($license)->map(fn (Plan $p) => $this->quote($license, $p))->filter()->sortBy('bdt')->values();
    }

    /** What buying $plan means for a customer who already has a running package: a quote, or null when it is a normal purchase. */
    public function for(?User $user, Plan $plan): ?array
    {
        $license = $plan->is_trial ? null : $this->running($user, $plan->product?->license_product_code);

        return $license ? $this->quote($license, $plan) : null;
    }

    /**
     * The customer has a running package and $plan is neither the same one nor a change that can be made now:
     * the same package for the right term instead, or null with the licence they must first let end.
     *
     * @return array{plan: ?Plan, license: License}|null
     */
    public function instead(?User $user, Plan $plan): ?array
    {
        $license = $plan->is_trial ? null : $this->running($user, $plan->product?->license_product_code);
        if (! $license || $license->plan_code === $plan->license_plan || $this->quote($license, $plan)) {
            return null;
        }

        return ['license' => $license, 'plan' => $this->offers($license)->first(fn (array $o) => $o['plan']->license_plan === $plan->license_plan)['plan'] ?? null];
    }

    /** The same shape as Pricing::quote(), so checkout shows and charges it like any other price. */
    public function price(array $change, ?string $currency = null): array
    {
        $currency = Currency::normalize($currency ?? current_currency()) ?? 'BDT';
        $shown = Plan::bdtIn($currency, $change['bdt']);
        if ($shown === null) {
            [$currency, $shown] = ['BDT', $change['bdt']];
        }

        return ['currency' => $currency, 'list' => $shown, 'list_bdt' => $change['bdt'], 'subtotal' => $shown, 'subtotal_bdt' => $change['bdt'], 'custom' => null,
            'fx_rate' => $currency === 'BDT' || $shown <= 0 ? 1.0 : round($change['bdt'] / $shown, 6)];
    }

    /** The plan of the website this licence was last paid with; else the shortest priced one of its package. */
    protected function paidPlan(License $license): ?Plan
    {
        $months = Order::with('plan')->where('user_id', $license->user_id)->where('payment_status', 'paid')->whereNull('change_license_id')
            ->where(fn ($q) => $q->where('license_ref', $license->license_id)->orWhere('renew_license_id', $license->license_id)->orWhere('id', $license->order_id))
            ->latest('paid_at')->latest('id')->first()?->plan?->termMonths();
        $own = $this->plans($license)->where('license_plan', $license->plan_code)->sortBy(fn (Plan $p) => $p->termMonths());

        return $months ? $own->first(fn (Plan $p) => $p->termMonths() === $months) : $own->first();
    }

    /** @return Collection<int, Plan> */
    protected function plans(License $license): Collection
    {
        return Plan::query()->with('product')->where('is_trial', false)->where('price_bdt', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('license_product_code', $license->product_code))->orderBy('sort')->get()
            ->filter(fn (Plan $p) => $p->termMonths() !== null);
    }
}
