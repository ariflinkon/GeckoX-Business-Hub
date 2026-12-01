@extends('layouts.site', ['title' => __('site.checkout.title'), 'noindex' => true])
@section('content')
@php($product = $plan->product)
<section class="py-12 md:py-16">
    <div class="container-x">
        <a href="{{ $product->url() }}#pricing" class="text-sm text-muted hover:text-ink">← {{ $product->tr('name') }}</a>
        <h1 class="mt-4 font-display text-[2.4rem] font-semibold leading-[1.04] text-ink md:text-[3.4rem]" style="letter-spacing:-.04em">{{ __('site.checkout.title') }}</h1>

        @include('site.partials.checkout-form')
    </div>
</section>
@endsection
