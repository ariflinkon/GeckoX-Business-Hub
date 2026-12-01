<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CareerOpening;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Support\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Site search over services, products, case studies, blog posts, pages and jobs (both languages).
 * The index is a small cached list, so a search costs no database query.
 */
class SearchController extends Controller
{
    protected const TYPE_ICONS = ['service' => 'briefcase', 'product' => 'cube', 'work' => 'trophy', 'post' => 'document-text', 'career' => 'user-plus', 'page' => 'document'];

    public function __invoke(Request $request)
    {
        $q = trim(Str::limit((string) $request->query('q', ''), 80, ''));
        $results = mb_strlen($q) >= 2 ? $this->search($q) : collect();

        if ($request->wantsJson() || $request->boolean('json')) {
            $top = $results->take(8)->map(fn ($r) => $r + ['icon_svg' => svg('heroicon-o-'.($r['icon'] ?: self::TYPE_ICONS[$r['type']]), 'h-4 w-4')->toHtml()]);

            return response()->json(['q' => $q, 'results' => $top->values()])
                ->header('Cache-Control', 'private, max-age=60');
        }

        $trackEvents = mb_strlen($q) >= 2 ? [['event' => 'Search', 'data' => ['search_string' => $q, 'content_type' => 'product', 'num_items' => $results->count()]]] : [];

        return view('site.search', ['q' => $q, 'results' => $results->take(40)->values(), 'trackEvents' => $trackEvents]);
    }

    public static function index(): array
    {
        return Cache::remember('geckox.search-index', now()->addMinutes(10), function () {
            $rows = [];
            $add = function (string $type, $m, string $title, string $text, string $url) use (&$rows) {
                $rows[] = [
                    'type' => $type, 'url' => $url, 'icon' => null,
                    'title' => (array) $m->getAttribute($title),
                    'text' => (array) $m->getAttribute($text),
                ];
            };
            Service::active()->get()->each(fn ($m) => $add('service', $m, 'title', 'excerpt', $m->url()));
            Product::active()->where('type', 'saas')->get()->each(fn ($m) => $add('product', $m, 'name', 'tagline', $m->url()));
            Project::active()->get()->each(fn ($m) => $add('work', $m, 'title', 'summary', $m->url()));
            Post::published()->latest('published_at')->limit(200)->get()->each(fn ($m) => $add('post', $m, 'title', 'excerpt', $m->url()));
            CareerOpening::active()->get()->each(fn ($m) => $add('career', $m, 'title', 'summary', $m->url()));
            Page::published()->where('layout', '!=', 'blank')->get()
                ->filter(fn ($p) => empty($p->seo['noindex']))
                ->each(fn ($m) => $add('page', $m, 'title', 'title', $m->url()));

            // Menu icons make service results recognisable.
            $icons = Menu::get('header')->flatMap->children->mapWithKeys(fn ($i) => [$i->href() => $i->icon])->filter()->all();
            foreach ($rows as &$r) {
                $r['icon'] = $icons[$r['url']] ?? null;
            }

            return $rows;
        });
    }

    protected function search(string $q): Collection
    {
        $needle = mb_strtolower($q);
        $words = array_filter(preg_split('/\s+/u', $needle));
        $locale = app()->getLocale();

        return collect(self::index())->map(function ($r) use ($needle, $words, $locale) {
            $title = mb_strtolower(implode(' ', array_filter($r['title'])));
            $text = mb_strtolower(implode(' ', array_filter($r['text'])));
            $score = 0;
            if (str_contains($title, $needle)) {
                $score += 10;
            }
            foreach ($words as $w) {
                $score += str_contains($title, $w) ? 3 : (str_contains($text, $w) ? 1 : 0);
            }
            if ($score === 0) {
                return null;
            }

            return [
                'type' => $r['type'],
                'type_label' => __('site.search.types.'.$r['type']),
                'title' => t($r['title'], $locale),
                'text' => Str::limit(strip_tags(t($r['text'], $locale)), 110),
                'url' => $r['url'],
                'icon' => $r['icon'],
                'score' => $score,
            ];
        })->filter()->sortByDesc('score')->values();
    }
}
