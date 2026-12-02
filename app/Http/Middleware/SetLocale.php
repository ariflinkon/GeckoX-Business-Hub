<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Picks the site language for each visitor:
 *  1. ?lang=bn|en (explicit switch, remembered in a cookie)
 *  2. the remembered cookie
 *  3. visitor country (Cloudflare header, then an IP lookup) mapped in Admin → Language
 *     (Bangladesh → Bangla by default, everyone else → English)
 *  4. the browser's Accept-Language, then the site default.
 * Search engine bots always get the default language unless ?lang is set, so both
 * versions stay crawlable through hreflang links.
 */
class SetLocale
{
    public const COOKIE = 'gx_locale';

    public const COUNTRY_COOKIE = 'gx_country';

    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('geckox.locales'));
        $default = setting('locale.default', 'en');
        $isBot = $this->isBot($request);
        $country = $isBot ? null : $this->country($request);
        $request->attributes->set('country', $country);
        $request->attributes->set('bot', $isBot);

        $locale = null;
        $remember = false;

        if (in_array($request->query('lang'), $supported, true)) {
            $locale = $request->query('lang');
            $remember = true;
        } elseif (in_array($request->cookie(self::COOKIE), $supported, true)) {
            $locale = $request->cookie(self::COOKIE);
        } elseif (! $isBot) {
            $map = (array) setting('locale.country_locales', ['BD' => 'bn']);
            if ($country && isset($map[$country]) && in_array($map[$country], $supported, true)) {
                $locale = $map[$country];
            } elseif (! $country && str_contains(strtolower((string) $request->header('Accept-Language')), 'bn')) {
                $locale = 'bn';
            }
        }

        $locale ??= $default;
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        if ($remember && method_exists($response, 'withCookie')) {
            $response->withCookie(Cookie::make(self::COOKIE, $locale, 60 * 24 * 365));
        }

        return $response;
    }

    protected function country(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'X-Country-Code', 'X-Geo-Country'] as $header) {
            $value = strtoupper((string) $request->header($header));
            if (preg_match('/^[A-Z]{2}$/', $value) && $value !== 'XX') {
                return $value;
            }
        }

        $cookie = strtoupper((string) $request->cookie(self::COUNTRY_COOKIE));
        if (preg_match('/^[A-Z]{2}$/', $cookie)) {
            return $cookie;
        }

        if (! setting('locale.geo_detect', true)) {
            return null;
        }

        $ip = $request->ip();
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $country = Cache::remember('geo:'.sha1($ip), now()->addDays(30), function () use ($ip) {
            try {
                $url = str_replace('{ip}', $ip, (string) setting('locale.geo_provider'));
                $json = Http::timeout(2)->connectTimeout(1)->acceptJson()->get($url)->json();
                $code = $json['country_code'] ?? $json['countryCode'] ?? $json['country'] ?? null;

                return is_string($code) && strlen($code) === 2 ? strtoupper($code) : '';
            } catch (Throwable) {
                return '';
            }
        });

        if ($country) {
            Cookie::queue(self::COUNTRY_COOKIE, $country, 60 * 24 * 30);
        }

        return $country ?: null;
    }

    protected function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|lighthouse|preview|headless/i', (string) $request->userAgent());
    }
}
