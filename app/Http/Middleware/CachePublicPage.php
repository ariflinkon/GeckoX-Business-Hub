<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Serves a stored copy of public pages to visitors who are not signed in. See App\Support\PageCache. */
class CachePublicPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PageCache::cacheable($request)) {
            return $next($request);
        }
        if (($html = PageCache::get($request)) !== null) {
            return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Page-Cache' => 'hit']);
        }
        $response = $next($request);
        PageCache::put($request, $response);
        $response->headers->set('X-Page-Cache', 'miss');

        return $response;
    }
}
