<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Whole-page cache for visitors who are not signed in. Pages are stored as files for a few minutes
 * (Admin → Settings → SEO & speed) and rebuilt after any change in the admin. The CSRF token is
 * swapped in on every hit, so forms in cached pages keep working.
 */
class PageCache
{
    protected const PLACEHOLDER = '__GX_CSRF_TOKEN__';

    /** Query parameters that never change the page (ad click IDs, UTM tags). */
    protected const IGNORED = ['fbclid', 'gclid', 'ttclid', 'msclkid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id'];

    /** Paths that are personal or change on every request. */
    protected const SKIP = ['panel', 'panel/*', 'account', 'account/*', 'checkout/*', 'order/*', 'orders/*', 'invoice/*', 'login', 'register', 'logout', 'password/*', 'forgot-password', 'reset-password/*', 'email/*', 'auth/*', 'search', 'payment/*', 'api/*', 'currency/*', 'livewire/*', 'sms/*', 'unsubscribe/*', 'm/*', 'q/*', 'sitemap.xml', 'robots.txt', 'license-sso', 'license-server', 'tools/*', 'downloads/*'];

    public static function minutes(): int
    {
        return max(0, (int) setting('seo.page_cache_minutes', 60));
    }

    public static function cacheable(Request $request): bool
    {
        if (static::minutes() === 0 || ! $request->isMethod('GET') || $request->user() || app()->runningUnitTests()) {
            return false;
        }
        if ($request->is(...static::SKIP)) {
            return false;
        }
        $session = $request->hasSession() ? $request->session() : null;

        // Anything flashed for this visitor (errors, old input, status, pixel events) makes the page personal.
        return ! $session || (! $session->has('errors') && ! $session->has('_old_input') && ! $session->has('status') && ! $session->has('gx_track') && empty($session->get('_flash.new')) && empty($session->get('_flash.old')));
    }

    public static function key(Request $request): string
    {
        $query = collect($request->query())->except(static::IGNORED)->sortKeys()->all();

        return 'gxpage:'.static::version().':'.static::build().':'.sha1($request->getHost().'|'.$request->path().'|'.http_build_query($query).'|'.app()->getLocale().'|'.current_currency());
    }

    public static function get(Request $request): ?string
    {
        $html = static::store()->get(static::key($request));

        return $html === null ? null : str_replace(static::PLACEHOLDER, csrf_token(), $html);
    }

    public static function put(Request $request, Response $response): void
    {
        $type = (string) $response->headers->get('Content-Type');
        if ($response->getStatusCode() !== 200 || ! str_contains($type, 'text/html') || $response->headers->has('X-No-Page-Cache')) {
            return;
        }
        $html = (string) $response->getContent();
        if ($html === '') {
            return;
        }
        static::store()->put(static::key($request), str_replace(csrf_token(), static::PLACEHOLDER, $html), now()->addMinutes(static::minutes()));
    }

    /** Called after any change in the admin: every cached page is rebuilt on its next visit. */
    public static function flush(): void
    {
        static::store()->forever('gxpage:version', static::version() + 1);
    }

    protected static function version(): int
    {
        return (int) static::store()->get('gxpage:version', 1);
    }

    /**
     * Changes with every front-end build, so after a deploy no saved page points at CSS/JS files the new
     * build removed (optimize:clear does not empty this file cache).
     */
    protected static function build(): string
    {
        static $build = null;
        $manifest = public_path('build/manifest.json');

        return $build ??= substr(md5((string) (is_file($manifest) ? md5_file($manifest) : '')), 0, 8);
    }

    protected static function store()
    {
        return Cache::store('file');
    }
}
