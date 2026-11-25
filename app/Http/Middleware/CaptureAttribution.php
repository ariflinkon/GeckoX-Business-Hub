<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps the last-touch campaign parameters in the session so leads and orders carry them. */
class CaptureAttribution
{
    protected const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid', 'ttclid'];

    public function handle(Request $request, Closure $next): Response
    {
        $found = [];
        foreach (self::KEYS as $key) {
            if ($value = $request->query($key)) {
                $found[str_replace('utm_', '', $key)] = mb_substr((string) $value, 0, 255);
            }
        }

        if ($found) {
            $found['landing'] = mb_substr($request->fullUrl(), 0, 500);
            $found['at'] = now()->toIso8601String();
            $request->session()->put('utm', $found);
        }

        return $next($request);
    }
}
