<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Product;
use App\Services\EpsGateway;
use App\Support\TrackEvents;

class PageController extends Controller
{
    public function home()
    {
        $page = Page::published()->where('is_home', true)->first() ?? Page::published()->where('slug', 'home')->first();
        abort_unless($page, 404);

        return view('site.page', compact('page') + $this->offers($page));
    }

    public function show(string $slug)
    {
        $page = Page::where('slug', trim($slug, '/'))->first();
        // No page with this address: it may be a product (product pages live at geckox.net/<slug>).
        if (! $page && ! str_contains(trim($slug, '/'), '/') && Product::where('slug', trim($slug, '/'))->where('is_active', true)->exists()) {
            request()->attributes->set('gx_product_page', true);

            return app(ContentController::class)->product(trim($slug, '/'));
        }
        abort_unless($page && ($page->status === 'published' || auth()->user()?->isStaff()), 404);
        if ($page->is_home) {
            return redirect('/', 301);
        }

        return view('site.page', compact('page') + $this->offers($page));
    }

    /**
     * Order forms for the page's "Product + order form" sections, keyed by block position:
     * the plan from ?plan= (when it is offered), else the block's pick, else the most chosen one.
     */
    protected function offers(Page $page): array
    {
        $offers = [];
        $trackEvents = [];
        foreach ($page->blocks ?? [] as $i => $block) {
            $d = $block['data'] ?? [];
            if (($block['type'] ?? null) !== 'offer' || empty($d['product_id'])) {
                continue;
            }
            $product = Product::where('is_active', true)->with('activePlans')->find((int) $d['product_id']);
            $ids = array_map('intval', (array) ($d['plan_ids'] ?? []));
            $plans = $product?->activePlans->when($ids, fn ($c) => $c->whereIn('id', $ids))->values();
            if (! $plans || $plans->isEmpty()) {
                continue;
            }
            $plan = $plans->firstWhere('id', (int) request('plan')) ?? $plans->firstWhere('id', (int) ($d['plan_id'] ?? 0))
                ?? $plans->firstWhere('is_popular', true) ?? $plans->sortBy('price_bdt')->first();
            $checkout = app(CheckoutController::class)->prepare(request(), $plan, app(EpsGateway::class));
            $offers[$i] = ['product' => $product, 'plans' => $plans, 'checkout' => $checkout];
            if (! $trackEvents) {
                $trackEvents[] = ['event' => 'ViewContent', 'data' => TrackEvents::plan($plan)];
                if (request()->filled('plan')) {
                    $trackEvents = array_merge($trackEvents, $checkout['trackEvents']);
                }
            }
        }

        return compact('offers', 'trackEvents');
    }
}
