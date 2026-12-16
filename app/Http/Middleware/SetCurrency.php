<?php

namespace App\Http\Middleware;

use App\Support\Currency;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the visitor's currency after SetLocale has found their country (Cloudflare CF-IPCountry, a server GeoIP
 * header such as X-Country-Code, else a cached IP lookup): Bangladesh → ৳ BDT, India → ₹ INR, anywhere else → $ USD.
 * ?currency=BDT|INR|USD (or the /currency/{code} switch) overrides it and is remembered in the session and a cookie.
 */
class SetCurrency
{
    public function handle(Request $request, Closure $next): Response
    {
        $chosen = Currency::normalize($request->query('currency'));
        if ($chosen) {
            self::remember($request, $chosen);
        }
        $request->attributes->set('currency', Currency::resolve($request));

        return $next($request);
    }

    public static function remember(Request $request, string $currency): void
    {
        if ($request->hasSession()) {
            $request->session()->put('currency', $currency);
        }
        Cookie::queue(Currency::COOKIE, $currency, 60 * 24 * 365);
        $request->attributes->set('currency', $currency);
    }
}
