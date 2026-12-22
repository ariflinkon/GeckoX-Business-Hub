@extends('layouts.site', ['title' => __('site.pages.'.$menu), 'description' => (t(setting('seo.index_descriptions.'.$menu)) ?: ($menu === 'tools' ? __('site.pages.tools_intro') : null))])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => division_name('technology'), 'heading' => __('site.pages.'.$menu), 'intro' => __('site.pages.'.$menu.'_intro')])
    <section class="py-16 md:py-24">
        <div class="container-x">
            @if($categories->count() > 1)
                <nav class="gx-tabs {{ $niches->count() > 1 ? 'mb-6' : 'mb-12' }}" aria-label="{{ __('site.pages.'.$menu) }}">
                    <a href="{{ route($menu.'.index') }}" @if(!$category) aria-current="page" @endif>{{ __('site.products_menu.filter_all') }}</a>
                    @foreach($categories as $c)
                        <a href="{{ route($menu.'.index', ['category' => $c->slug]) }}" @if($category?->is($c)) aria-current="page" @endif>{{ $c->tr('name') }}</a>
                    @endforeach
                </nav>
            @endif
            @if($niches->count() > 1)
                @php($chip = fn ($on) => 'rounded-full border px-3.5 py-1.5 text-sm transition '.($on ? 'border-ink bg-ink font-semibold text-paper' : 'border-line text-muted hover:border-ink hover:text-ink'))
                <nav class="mb-12 flex flex-wrap gap-2" aria-label="{{ __('site.products_menu.niches') }}">
                    <a href="{{ route($menu.'.index', array_filter(['category' => $category?->slug])) }}" class="{{ $chip(! $niche) }}" @if(!$niche) aria-current="page" @endif>{{ __('site.products_menu.all_niches') }}</a>
                    @foreach($niches as $n)
                        <a href="{{ route($menu.'.index', array_filter(['category' => $category?->slug, 'niche' => $n->slug])) }}" class="{{ $chip($niche?->is($n)) }}" @if($niche?->is($n)) aria-current="page" @endif>{{ $n->tr('name') }}</a>
                    @endforeach
                </nav>
            @endif
            @if($products->isEmpty() && $menu === 'tools')
                <div class="border-t border-line py-10">
                    <h2 class="font-display text-2xl font-semibold text-ink">{{ __('site.tools_menu.empty_title') }}</h2>
                    <p class="mt-3 max-w-xl text-muted">{{ __('site.tools_menu.empty_text') }}</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ url('/contact') }}" class="btn btn-dark">{{ __('site.common.contact_us') }}</a>
                        <a href="{{ route('products.index') }}" class="btn btn-ghost">{{ __('site.products_menu.all') }}</a>
                    </div>
                </div>
            @elseif($products->isEmpty())
                <p class="border-t border-line py-10 text-muted">{{ __('site.common.no_items') }}</p>
            @else
                <div class="grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($products as $p)@include('site.partials.product-card', ['p' => $p])@endforeach
                </div>
            @endif
        </div>
    </section>
    @include('blocks.faq', ['d' => ['heading' => ['en' => 'Licensing & billing', 'bn' => 'লাইসেন্স ও বিলিং'], 'group' => 'billing']])
@endsection
