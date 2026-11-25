<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CareerOpening;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = collect([url('/'), route('services.index'), route('products.index'), route('work.index'), route('blog.index'), route('careers.index')]);
        $urls = $urls
            ->merge(Page::published()->where('is_home', false)->where('layout', '!=', 'blank')->get()->filter(fn ($p) => empty($p->seo['noindex']))->map->url())
            ->merge(Service::active()->get()->map->url())
            ->merge(Product::active()->get()->map->url())
            ->merge(Project::active()->get()->map->url())
            ->merge(Post::published()->get()->map->url())
            ->merge(CareerOpening::active()->get()->map->url())
            ->unique()->values();

        return response()->view('site.sitemap', compact('urls'))->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $lines = setting('seo.noindex')
            ? ['User-agent: *', 'Disallow: /']
            : ['User-agent: *', 'Disallow: /'.trim(config('geckox.admin_path', 'panel'), '/'), 'Disallow: /checkout', 'Disallow: /account', 'Disallow: /orders', '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }
}
