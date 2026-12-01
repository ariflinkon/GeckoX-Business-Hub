@extends('layouts.site', ['title' => __('site.pages.products'), 'description' => (t(setting('seo.index_descriptions.products')) ?: null)])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => division_name('technology'), 'heading' => __('site.pages.products'), 'intro' => __('site.pages.products_intro')])
    <section class="py-16 md:py-24">
        <div class="container-x">
            @if($categories->count() > 1)
                <nav class="gx-tabs mb-12" aria-label="{{ __('site.pages.products') }}">
                    <a href="{{ route('products.index') }}" @if(!$category) aria-current="page" @endif>{{ __('site.products_menu.filter_all') }}</a>
                    @foreach($categories as $c)
                        <a href="{{ route('products.index', ['category' => $c->slug]) }}" @if($category?->is($c)) aria-current="page" @endif>{{ $c->tr('name') }}</a>
                    @endforeach
                </nav>
            @endif
            @if($products->isEmpty())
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
