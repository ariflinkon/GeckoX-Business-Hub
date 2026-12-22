<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CareerOpening;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** Cached for an hour so crawlers never cost database work; each entry carries its last change date. */
    public function sitemap()
    {
        $xml = Cache::remember('geckox.sitemap', now()->addHour(), function () {
            $entry = fn ($m) => ['loc' => $m->url(), 'lastmod' => $m->updated_at?->toAtomString()];
            $urls = collect([url('/'), route('services.index'), route('products.index'), route('work.index'), route('blog.index'), route('careers.index')])
                ->when(Product::active()->inMenu('tools')->exists(), fn ($c) => $c->push(route('tools.index')))
                ->map(fn ($u) => ['loc' => $u, 'lastmod' => null])
                ->merge(Page::published()->where('is_home', false)->where('layout', '!=', 'blank')->get()->filter(fn ($p) => empty($p->seo['noindex']))->map($entry))
                ->merge(Service::active()->get()->map($entry))
                ->merge(Product::active()->get()->map($entry))
                ->merge(Project::active()->get()->map($entry))
                ->merge(Post::published()->get()->map($entry))
                ->merge(CareerOpening::active()->get()->map($entry))
                ->unique('loc')->values();

            return view('site.sitemap', compact('urls'))->render();
        });

        return response($xml)->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $lines = setting('seo.noindex')
            ? ['User-agent: *', 'Disallow: /']
            : ['User-agent: *', 'Disallow: /'.trim(config('geckox.admin_path', 'panel'), '/'), 'Disallow: /checkout', 'Disallow: /account', 'Disallow: /orders', 'Disallow: /auth/', 'Disallow: /api/', 'Disallow: /license-server', 'Disallow: /login', 'Disallow: /register', 'Disallow: /livewire', '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }
}
