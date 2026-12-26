<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HandleRedirects
{
    public const CACHE_KEY = 'geckox.redirects';

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $map = Cache::rememberForever(self::CACHE_KEY, fn () => Schema::hasTable('redirects')
                ? Redirect::where('is_active', true)->get(['id', 'from_path', 'to_url', 'code'])->keyBy(fn ($r) => '/'.trim($r->from_path, '/'))->toArray()
                : []);
        } catch (Throwable) {
            $map = [];
        }

        $path = '/'.trim($request->path(), '/');
        if (isset($map[$path])) {
            $rule = $map[$path];
            Redirect::whereKey($rule['id'])->increment('hits');

            // What stood behind the old address (?plan=, ?lang=, the marks of an advertisement) goes along.
            $query = (string) $request->getQueryString();
            $to = $rule['to_url'].($query === '' || str_contains($rule['to_url'], '#') ? '' : (str_contains($rule['to_url'], '?') ? '&' : '?').$query);

            return redirect()->to($to, (int) $rule['code']);
        }

        return $next($request);
    }
}
