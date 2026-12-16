<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The three shop currencies: Taka (৳), Indian Rupees (₹) and US dollars ($).
 *
 * Which one a visitor sees:
 *   1. their own choice from the ৳ / ₹ / $ switch (session, plus a cookie for a year)
 *   2. their country (Cloudflare CF-IPCountry, a server GeoIP header, else a cached IP lookup — see SetLocale):
 *      Bangladesh → BDT, India → INR, everywhere else → USD
 *   3. country unknown: Bangla pages in Taka, English pages in dollars
 * Search engine bots always get Taka. A currency switched off in Admin → Payments falls back to Taka.
 *
 * Money is always charged in Taka (EPS and bKash/Nagad only take Taka); the other currencies are what
 * the customer sees and what their order and invoice show, next to the Taka amount charged.
 */
class Currency
{
    public const CODES = ['BDT', 'INR', 'USD'];

    public const SYMBOLS = ['BDT' => '৳', 'INR' => '₹', 'USD' => '$'];

    public const COOKIE = 'gx_currency';

    public static function enabled(string $code): bool
    {
        return match ($code) {
            'BDT' => true,
            'USD' => (bool) setting('payment.usd_enabled', true),
            'INR' => (bool) setting('payment.inr_enabled', true),
            default => false,
        };
    }

    /** @return list<string> */
    public static function available(): array
    {
        return array_values(array_filter(self::CODES, fn ($c) => self::enabled($c)));
    }

    public static function normalize(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return in_array($code, self::CODES, true) && self::enabled($code) ? $code : null;
    }

    /** Default currency for a country: BD → Taka, IN → Rupees, anywhere else → dollars. */
    public static function forCountry(?string $country): string
    {
        $want = match (strtoupper((string) $country)) {
            'BD' => 'BDT',
            'IN' => 'INR',
            default => 'USD',
        };

        return self::enabled($want) ? $want : (self::enabled('USD') && $want === 'INR' ? 'USD' : 'BDT');
    }

    public static function resolve(Request $request): string
    {
        if ($chosen = self::normalize($request->hasSession() ? $request->session()->get('currency') : null)) {
            return $chosen;
        }
        if ($chosen = self::normalize((string) $request->cookie(self::COOKIE))) {
            return $chosen;
        }
        if ($request->attributes->get('bot')) {
            return 'BDT';                       // search engines index the Bangladesh prices
        }
        if ($country = $request->attributes->get('country')) {
            return self::forCountry($country);
        }

        return app()->getLocale() === 'bn' ? 'BDT' : (self::enabled('USD') ? 'USD' : 'BDT');
    }

    public static function symbol(string $code): string
    {
        return self::SYMBOLS[$code] ?? $code.' ';
    }

    /** Taka for one unit of the currency (1 for Taka), or 0 when no rate is set. */
    public static function rate(string $code): float
    {
        return match ($code) {
            'USD' => (float) setting('payment.usd_rate', 0),
            'INR' => (float) setting('payment.inr_rate', 0),
            default => 1.0,
        };
    }

    /** A Taka amount in another currency, rounded the way the admin chose; null when there is no rate. */
    public static function fromBdt(float|string|null $bdt, string $code): ?float
    {
        if ($bdt === null) {
            return null;
        }
        if ($code === 'BDT') {
            return round((float) $bdt, 2);
        }
        $rate = self::rate($code);
        if ($rate <= 0) {
            return null;
        }
        $v = (float) $bdt / $rate;
        if ($v <= 0) {
            return 0.0;
        }
        if ($code === 'USD') {
            return setting('payment.usd_round', 'whole') === '99' ? max(0.99, ceil($v) - 0.01) : (float) ceil($v);
        }

        return setting('payment.inr_round', 'whole') === '9' ? (float) max(9, ceil(($v + 1) / 10) * 10 - 1) : (float) ceil($v);
    }

    /** An amount converted without the price rounding (discounts, part payments). */
    public static function convert(float|string|null $bdt, string $code): ?float
    {
        if ($bdt === null) {
            return null;
        }
        $rate = $code === 'BDT' ? 1.0 : self::rate($code);

        return $rate > 0 ? round((float) $bdt / $rate, 2) : null;
    }
}
