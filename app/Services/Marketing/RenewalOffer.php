<?php

namespace App\Services\Marketing;

use App\Models\License;
use App\Services\Mail\EmailDesign;
use App\Services\Pricing;

/**
 * What a license reminder offers: the signed one-click renewal (or trial upgrade) link and each plan at this customer's
 * own price (a kept renewal rate wins over the public price), in their currency. Used by the "License renewal reminder"
 * template ({renew_plans}, {link}) in license and trial automations.
 */
class RenewalOffer
{
    /** @return array<int, string> plan id => price text */
    public static function prices(License $license, string $locale): array
    {
        $pricing = app(Pricing::class);
        $currency = $license->order?->display_currency ?: 'BDT';

        return self::plans($license)->mapWithKeys(function ($plan) use ($pricing, $currency, $license, $locale) {
            $q = $pricing->quote($plan, $license->user, ! $license->upgradeable(), $currency);

            return [$plan->id => money($q['subtotal'], $q['currency']).($q['custom'] ? ($locale === 'bn' ? ' (আপনার নির্ধারিত রেট)' : ' (your locked rate)') : '')];
        })->all();
    }

    /** A trial is offered its paid plans; a paid license its renewal plans. */
    public static function plans(License $license)
    {
        return $license->upgradeable() ? $license->upgradePlans() : $license->renewPlans();
    }

    /** The {renew_plans} block: one row per plan with this customer's price. */
    public static function block(License $license, string $locale, array $palette): string
    {
        $plans = self::plans($license);
        if ($plans->isEmpty()) {
            return '';
        }
        $prices = self::prices($license, $locale);

        return EmailDesign::rows($plans->mapWithKeys(fn ($plan) => [
            e($plan->tr('name', $locale)) => '<strong>'.e($prices[$plan->id] ?? money($plan->renewal_price_bdt ?: $plan->price_bdt)).'</strong>',
        ])->all(), $palette);
    }

    /** The link a reminder points to: one-click renewal or upgrade when the license allows it, else the license page. */
    public static function link(License $license): string
    {
        if ($license->renewable() || $license->upgradeable()) {
            if ($url = $license->quickRenewUrl()) {
                return $url;
            }
        }

        return route('portal.license', $license->license_id).($license->type === 'trial' ? '' : '#renew');
    }
}
