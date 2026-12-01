@extends('layouts.site', ['title' => t($product->seo['title'] ?? null) ?: $product->tr('name'), 'description' => t($product->seo['description'] ?? null) ?: $product->tr('tagline'), 'ogImage' => $product->cover, 'keywords' => $product->seo['keywords'] ?? null])
@section('content')
    <section class="relative isolate overflow-hidden border-b border-line">
        @include('blocks.partials.hero-rings')
        <div class="container-x grid gap-12 py-14 md:py-20 lg:grid-cols-[1.1fr_1fr] lg:items-center">
            <div class="reveal">
                <nav class="mb-6 flex gap-2 text-sm text-muted"><a href="{{ route('products.index') }}" class="hover:text-ink">{{ __('site.pages.products') }}</a><span>/</span><span class="text-ink">{{ $product->tr('name') }}</span></nav>
                <div class="flex items-center gap-4">
                    @if($product->logo)<img src="{{ media($product->logo) }}" alt="" class="h-14 w-14 rounded-[var(--gx-radius)] border border-line bg-surface object-contain p-1.5">@endif
                    <span class="inline-flex items-center gap-2.5 text-[14px] font-medium text-muted"><span class="h-2 w-2 rounded-full bg-{{ $product->division }}"></span>{{ $product->category?->tr('name') ?: division_name($product->division) }}</span>
                </div>
                <h1 class="mt-6 font-display text-[2.4rem] font-semibold leading-[1.04] text-ink sm:text-5xl lg:text-[3.5rem]" style="letter-spacing:-.04em">{{ $product->tr('name') }}</h1>
                <p class="mt-5 max-w-xl text-lg md:text-xl text-muted leading-relaxed">{{ $product->tr('tagline') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                    <a href="#pricing" class="btn btn-dark !px-6">{{ __('site.pages.pricing') }} <span aria-hidden="true">↓</span></a>
                    @if($product->demo_url)<a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.common.live_demo') }}</span> ↗</a>@endif
                    <a href="{{ url('/get-a-quote') }}?service={{ urlencode($product->tr('name', 'en')) }}&amp;demo=1" class="inline-flex items-center gap-1.5 text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.common.request_demo') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                    @if($product->docs_url)<a href="{{ $product->docs_url }}" target="_blank" rel="noopener" class="text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.common.docs') }}</span> ↗</a>@endif
                </div>
            </div>
            <div class="reveal" style="--d:120ms">
                @if($product->cover)
                    <img src="{{ media($product->cover) }}" alt="{{ $product->tr('name') }}" class="frame w-full">
                @else
                    {{-- At-a-glance facts instead of a drawn mock-up. --}}
                    @php($facts = array_filter([
                        __('site.product_facts.category') => $product->category?->tr('name'),
                        __('site.product_facts.runs') => $product->hosting ? __('site.hosting.'.$product->hosting) : null,
                        __('site.product_facts.licence') => $product->license_kind ? __('site.product_facts.kind_'.$product->license_kind) : null,
                        __('site.product_facts.delivery') => __('site.product_facts.delivery_text'),
                        __('site.product_facts.payment') => __('site.product_facts.payment_text'),
                        __('site.product_facts.support') => __('site.product_facts.support_text'),
                    ]))
                    <dl class="border-t-2 border-ink">
                        @foreach($facts as $label => $value)
                            <div class="grid grid-cols-[130px_1fr] gap-4 border-b border-line py-4 text-[15px]">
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

    {{-- Sales page sections (Admin → Products → Sales page); without any, the standard layout. --}}
    @php($sections = $product->landing ?: [['type' => 'product_features', 'data' => []], ['type' => 'product_pricing', 'data' => ['background' => 'surface']], ['type' => 'product_faq', 'data' => []]])
    @foreach($sections as $i => $block)
        @includeIf('blocks.'.$block['type'], ['d' => $block['data'] ?? [], 'i' => $i, 'product' => $product, 'checkout' => $checkout ?? null])
    @endforeach
    {{-- No closing banner: the footer opens with the call to action. --}}
@endsection

@push('head')
{!! \App\Support\Seo::script(\App\Support\Seo::product($product), \App\Support\Seo::breadcrumbs([[__('site.pages.products'), route('products.index')], [$product->tr('name'), $product->url()]])) !!}
@endpush
