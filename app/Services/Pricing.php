<?php

namespace App\Services;

use App\Models\CustomerPrice;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Support\Currency;

/**
 * What a customer pays for a plan, before any coupon:
 *   1. their own active custom price for the plan (Admin → Users → Custom prices), when it applies to this purchase;
 *   2. else the plan's renewal price for renewals and extensions (when the plan has one);
 *   3. else the public price.
 * Amounts come in Taka (what is charged) and in the visitor's currency (what they see).
 */
class Pricing
{
    /**
     * @return array{currency: string, list: float, list_bdt: float, subtotal: float, subtotal_bdt: float, custom: ?CustomerPrice, fx_rate: float}
     */
    public function quote(Plan $plan, ?User $user, bool $renewal = false, ?string $currency = null): array
    {
        $currency = Currency::normalize($currency ?? current_currency()) ?? 'BDT';
        $useRenewalPrice = $renewal && (float) $plan->renewal_price_bdt > 0;
        $listBdt = $useRenewalPrice ? (float) $plan->renewal_price_bdt : (float) $plan->price_bdt;
        // A plan's own ₹ / $ price is for its normal price; the renewal price is converted from Taka.
        $list = Plan::bdtIn($currency, $listBdt, $useRenewalPrice ? null : $plan->ownPrice($currency));
        if ($list === null) {
            [$currency, $list] = ['BDT', $listBdt];     // no exchange rate for that currency: show Taka
        }

        $subtotalBdt = $listBdt;
        $subtotal = $list;
        $custom = $listBdt > 0 ? CustomerPrice::for($user, $plan, $renewal) : null;
        // A price kept from the customer's first purchase never makes a renewal dearer than today's renewal price.
        if ($custom && ! ($custom->source === 'grandfathered' && (float) $custom->price_bdt >= $listBdt)) {
            $subtotalBdt = (float) $custom->price_bdt;
            $subtotal = $custom->amountIn($currency) ?? $subtotalBdt;
        } else {
            $custom = null;
        }

        return [
            'currency' => $currency,
            'list' => (float) $list,
            'list_bdt' => $listBdt,
            'subtotal' => (float) $subtotal,
            'subtotal_bdt' => $subtotalBdt,
            'custom' => $custom,
            // Taka per unit of the shown currency for this sale (a plan's own ₹ / $ price can differ from the market rate).
            'fx_rate' => $currency === 'BDT' ? 1.0 : ($subtotal > 0 ? round($subtotalBdt / $subtotal, 6) : Currency::rate($currency)),
        ];
    }

    /** The visitor-currency figures for an order whose Taka subtotal and discount are known. */
    public function display(array $quote, float $discountBdt, float $chargeBdt): array
    {
        $ratio = $quote['subtotal_bdt'] > 0 ? $quote['subtotal'] / $quote['subtotal_bdt'] : 0;
        $discount = round($discountBdt * $ratio, 2);

        return [
            'currency' => $quote['currency'],
            'list' => $quote['list'],
            'subtotal' => $quote['subtotal'],
            'discount' => $discount,
            'total' => max(0, round($quote['subtotal'] - $discount, 2)),
            'charge' => round($chargeBdt * $ratio, 2),     // what is paid now (an advance can be less than the total)
            'fx_rate' => $quote['fx_rate'],
        ];
    }

    /**
     * Admin → Payments → "Keep first purchase price for renewals": after a customer's first paid purchase of a renewable
     * plan, their price (before coupons) becomes their renewal rate, so a later public price rise does not reach them.
     */
    public function grandfather(Order $order): ?CustomerPrice
    {
        $plan = $order->plan;
        if (! setting('payment.grandfather_renewals', false) || ! $order->user_id || ! $plan || $order->is_renewal || $order->change_license_id
            || $plan->is_trial || $plan->termMonths() === null || (float) $order->subtotal <= 0 || $order->quote_id) {
            return null;
        }
        if (CustomerPrice::where('user_id', $order->user_id)->where('plan_id', $plan->id)->exists()) {
            return null;
        }
        $own = fn (string $c) => $order->display_currency === $c && $order->display_subtotal !== null ? (float) $order->display_subtotal : null;

        return CustomerPrice::create([
            'user_id' => $order->user_id,
            'product_id' => $plan->product_id,
            'plan_id' => $plan->id,
            'price_bdt' => (float) $order->subtotal,
            'price_inr' => $own('INR'),
            'price_usd' => $own('USD'),
            'applies_to' => 'renewal',
            'is_active' => true,
            'source' => 'grandfathered',
            'order_id' => $order->id,
            'notes' => 'Kept from order '.$order->number.'.',
        ]);
    }
}
