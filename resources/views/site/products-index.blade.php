@extends('layouts.site', ['title' => __('site.pages.products')])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => division_name('technology'), 'heading' => __('site.pages.products'), 'intro' => __('site.pages.products_intro')])
    <section class="py-16 md:py-24">
        <div class="container-x">
            @if($products->isEmpty())
                <p class="card p-8 text-muted">{{ __('site.common.no_items') }}</p>
            @else
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($products as $p)@include('site.partials.product-card', ['p' => $p])@endforeach
                </div>
            @endif
        </div>
    </section>
    @include('blocks.faq', ['d' => ['heading' => ['en' => 'Licensing & billing', 'bn' => 'লাইসেন্স ও বিলিং'], 'group' => 'billing']])
@endsection
