<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CareerOpening;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\Project;
use App\Models\Service;
use App\Services\EpsGateway;
use App\Services\ToolFace;
use App\Support\TrackEvents;

class ContentController extends Controller
{
    public function services()
    {
        return view('site.services-index', ['services' => Service::active()->get()]);
    }

    public function service(string $slug)
    {
        $service = Service::where('slug', $slug)->where('is_active', true)->with('package.activePlans')->firstOrFail();
        $others = Service::active()->where('division', $service->division)->whereKeyNot($service->id)->limit(6)->get();

        return view('site.service-show', compact('service', 'others'));
    }

    /** /products and /tools: the same list, for the categories of that menu (route default 'menu'). */
    public function products(string $menu = 'products')
    {
        $categories = ProductCategory::active()->where('menu', $menu)->whereHas('products', fn ($q) => $q->where('is_active', true)->where('type', 'saas'))->get();
        $category = $categories->firstWhere('slug', request('category'));
        $products = Product::active()->where('type', 'saas')->inMenu($menu)->with(['activePlans', 'category'])
            ->when($category, fn ($q) => $q->where('product_category_id', $category->id))->get();
        // The niches of what is listed; one of them narrows the list further.
        $niches = ProductNiche::active()->whereKey($products->pluck('product_niche_id')->filter()->unique()->all())->get();
        $niche = $niches->firstWhere('slug', request('niche'));
        $products = $niche ? $products->where('product_niche_id', $niche->id)->values() : $products;

        $trackEvents = [['event' => 'ViewCategory', 'data' => TrackEvents::plans($products->map(fn ($p) => $p->startingPlan()), $category?->tr('name', 'en') ?: 'All '.$menu)]];

        return view('site.products-index', compact('menu', 'products', 'categories', 'category', 'niches', 'niche', 'trackEvents'));
    }

    /** Old address /products/<slug>: send people and search engines to /<slug> for good, keeping ?plan= and the like. */
    public function legacyProduct(string $slug)
    {
        $query = request()->getQueryString();

        return redirect()->to(url($slug).($query ? '?'.$query : ''), 301);
    }

    public function product(string $slug)
    {
        $product = Product::where('slug', $slug)->where('is_active', true)->with('activePlans')->firstOrFail();
        app(ToolFace::class)->wear($product->license_product_code);
        $shown = $product->activePlans->firstWhere('id', (int) request('plan')) ?? $product->activePlans->firstWhere('is_popular', true) ?? $product->startingPlan();
        $trackEvents = $shown ? [['event' => 'ViewContent', 'data' => TrackEvents::plan($shown)]] : [];

        // Sales page with an order form: the chosen plan (?plan=), else the most chosen one, else the cheapest.
        $checkout = null;
        if (collect($product->landing ?? [])->contains('type', 'checkout') && $product->activePlans->isNotEmpty()) {
            $plans = $product->activePlans;
            $plan = $plans->firstWhere('id', (int) request('plan')) ?? $plans->firstWhere('is_popular', true) ?? $plans->sortBy('price_bdt')->first();
            $checkout = app(CheckoutController::class)->prepare(request(), $plan, app(EpsGateway::class));
            if (request()->filled('plan')) {
                $trackEvents = array_merge($trackEvents, $checkout['trackEvents']);
            }
        }

        return view('site.product-show', compact('product', 'trackEvents', 'checkout'));
    }

    public function work()
    {
        $division = request('division');
        $projects = Project::active()->when(in_array($division, ['studio', 'technology'], true), fn ($q) => $q->where('division', $division))->get();

        return view('site.work-index', compact('projects', 'division'));
    }

    public function project(string $slug)
    {
        $project = Project::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $more = Project::active()->whereKeyNot($project->id)->limit(2)->get();

        return view('site.work-show', compact('project', 'more'));
    }

    public function blog(?string $slug = null)
    {
        $category = $slug ? Category::where('slug', $slug)->firstOrFail() : null;
        $posts = Post::published()->with('category')->when($category, fn ($q) => $q->where('category_id', $category->id))->paginate(9);
        $categories = Category::where('type', 'post')->orderBy('sort')->get();

        return view('site.blog-index', compact('posts', 'categories', 'category'));
    }

    public function post(string $slug)
    {
        $post = Post::published()->where('slug', $slug)->with('category', 'author')->firstOrFail();
        $related = Post::published()->whereKeyNot($post->id)->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))->limit(3)->get();

        return view('site.blog-show', compact('post', 'related'));
    }

    public function careers()
    {
        return view('site.careers-index', ['jobs' => CareerOpening::active()->get()]);
    }

    public function career(string $slug)
    {
        $job = CareerOpening::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('site.career-show', compact('job'));
    }
}
