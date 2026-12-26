@extends('layouts.site', ['title' => t($product->seo['title'] ?? null) ?: $product->tr('name'), 'description' => t($product->seo['description'] ?? null) ?: $product->tr('tagline'), 'ogImage' => $product->cover, 'keywords' => $product->seo['keywords'] ?? null])
@section('content')
    @php($tool = \App\Services\OnlineTools::is($product->license_product_code) ? $product->license_product_code : null)
    @php($waiting = \App\Services\ToolPrices::waiting($product))
    @php($trial = $tool ? $product->activePlans->firstWhere('is_trial', true) : null)
    @php($from = $tool ? $product->monthlyFrom() : null)
    @php($video = \App\Services\OnlineTools::video($tool))
    {{-- Solid brand-colour top (Admin → Appearance → "Product & service page top"); no breadcrumb or category line --}}
    <section class="band-hero relative isolate overflow-hidden">
        @include('blocks.partials.hero-rings')
        <div class="container-x grid gap-12 py-14 md:py-20 lg:grid-cols-[1.1fr_1fr] lg:items-center">
            <div class="reveal">
                @if($product->logo)<img src="{{ media($product->logo) }}" alt="" class="mb-6 h-14 w-14 rounded-[var(--gx-radius)] bg-white object-contain p-1.5">@endif
                <h1 class="font-display text-[2.4rem] font-semibold leading-[1.04] text-ink sm:text-5xl lg:text-[3.5rem]" style="letter-spacing:-.04em">{{ $product->tr('name') }}</h1>
                <p class="mt-5 max-w-xl text-lg md:text-xl text-muted leading-relaxed">{{ $product->tr('tagline') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                    @if($waiting)
                        @if($product->demo_url)<a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="btn btn-accent !px-6">{{ __('site.checkout.waiting_try') }} <span class="gx-arrow" aria-hidden="true">→</span></a>@else<a href="{{ $product->enquiryUrl() }}" class="btn btn-accent !px-6">{{ __('site.checkout.waiting_button') }} <span class="gx-arrow" aria-hidden="true">→</span></a>@endif
                    @elseif($tool)
                        @if($trial)<a href="{{ route('checkout.show', $trial) }}" class="btn btn-accent !px-6">{{ \App\Services\OnlineTools::text($tool, 'try_free') }} <span class="gx-arrow" aria-hidden="true">→</span></a>@endif
                        <a href="{{ \App\Services\OnlineTools::openUrl($tool) }}" rel="nofollow" class="{{ $trial ? 'text-sm font-semibold text-ink' : 'btn btn-accent !px-6' }}"><span class="{{ $trial ? 'link-u' : '' }}">{{ \App\Services\OnlineTools::text($tool, 'open_tool') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                    @endif
                    @if($video)<a href="#video" class="text-sm font-semibold text-ink">{{ \App\Services\OnlineTools::text($tool, 'video_watch') }} <span aria-hidden="true">↓</span></a>@endif
                    <a href="#pricing" class="{{ $tool || $waiting ? 'text-sm font-semibold text-ink' : 'btn btn-accent !px-6' }}">{{ __($waiting ? 'site.pages.packages' : 'site.pages.pricing') }} <span aria-hidden="true">↓</span></a>
                    @if($product->demo_url && ! $waiting)<a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="text-sm font-semibold text-ink"><span class="link-u">{{ __('site.common.live_demo') }}</span> ↗</a>@endif
                    @unless($tool)<a href="{{ url('/get-a-quote') }}?service={{ urlencode($product->tr('name', 'en')) }}&amp;demo=1" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink"><span class="link-u">{{ __('site.common.request_demo') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>@endunless
                    @if($product->docs_url)<a href="{{ $product->docs_url }}" target="_blank" rel="noopener" class="text-sm font-semibold text-ink"><span class="link-u">{{ __('site.common.docs') }}</span> ↗</a>@endif
                </div>
                @if($tool && ! $waiting)
                    <ul class="mt-7 flex flex-wrap gap-x-5 gap-y-2 text-sm text-muted">
                        @foreach(array_filter([$from ? __('site.product_facts.from_month', ['price' => $from]) : null, $trial ? __('site.product_facts.no_payment') : null, __('site.product_facts.payment_text')]) as $fact)
                            <li class="flex items-center gap-2"><svg class="h-4 w-4 shrink-0 text-primary" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7"/></svg>{{ $fact }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="reveal" style="--d:120ms">
                @if($product->cover)
                    <img src="{{ media($product->cover) }}" alt="{{ $product->tr('name') }}" class="frame w-full">
                @else
                    {{-- At-a-glance facts instead of a drawn mock-up. --}}
                    @php($facts = array_filter([
                        __('site.product_facts.category') => $product->category?->tr('name'),
                        __('site.product_facts.runs') => $product->hosting ? __('site.hosting.'.$product->hosting) : null,
                        ($product->isSubscription() ? __('portal.type') : __('site.product_facts.licence')) => $product->license_kind && ! $tool ? __('site.product_facts.kind_'.$product->license_kind) : null,
                        __('site.product_facts.delivery') => $tool ? \App\Services\OnlineTools::text($tool, 'in_browser') : __($product->isSubscription() ? 'site.checkout.subscription' : 'site.product_facts.delivery_text'),
                        __('site.product_facts.payment') => __('site.product_facts.payment_text'),
                        __('site.product_facts.support') => __('site.product_facts.support_text'),
                    ]))
                    <dl class="border-t-2 border-ink">
                        @foreach($facts as $label => $value)
                            <div class="grid grid-cols-[130px_1fr] gap-4 border-b border-line py-4 text-sm">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="font-medium text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </section>

    @if($d = $product->tr('description'))
        <section class="pb-8"><div class="container-x"><div class="prose-gx max-w-3xl">{!! $d !!}</div></div></section>
    @endif

    @if($video)
        <section id="video" class="scroll-mt-24 pt-14 md:pt-20"><div class="container-x"><div class="mx-auto max-w-4xl">
            <h2 class="font-display text-3xl font-semibold leading-[1.1] tracking-tight sm:text-4xl">{{ \App\Services\OnlineTools::text($tool, 'video_title') }}</h2>
            <p class="mb-6 mt-3 text-muted">{{ \App\Services\OnlineTools::text($tool, 'video_text') }}</p>
            @include('site.partials.tool-video')
        </div></div></section>
    @endif

    {{-- Sales page sections (Admin → Products → Sales page); without any, the standard layout. --}}
    @php($sections = $product->landing ?: [['type' => 'product_features', 'data' => []], ['type' => 'product_pricing', 'data' => ['background' => 'surface']], ['type' => 'product_faq', 'data' => []]])
    @foreach($sections as $i => $block)
        @includeIf('blocks.'.$block['type'], ['d' => $block['data'] ?? [], 'i' => $i, 'product' => $product, 'checkout' => $checkout ?? null])
    @endforeach
    {{-- No closing banner: the footer opens with the call to action. --}}

    {{-- On a phone the first step stays at hand while the visitor reads. It hides at the top of the page and beside the packages. --}}
    @if($trial && ! $waiting)
        <div data-buybar class="gx-buybar md:hidden" inert>
            <p class="min-w-0 text-sm leading-tight text-ink">@if($from)<span class="font-semibold">{{ __('site.product_facts.from_month', ['price' => $from]) }}</span>@endif<a href="#pricing" class="block text-xs text-muted underline underline-offset-2">{{ __('site.pages.packages') }}</a></p>
            <a href="{{ $product->trialUrl() }}" class="btn btn-accent shrink-0">{{ \App\Services\OnlineTools::text($tool, 'try_free') }}</a>
        </div>
    @endif
@endsection

@push('head')
{!! \App\Support\Seo::script(\App\Support\Seo::product($product), \App\Support\Seo::breadcrumbs([[__('site.pages.products'), route('products.index')], [$product->tr('name'), $product->url()]])) !!}
@endpush
