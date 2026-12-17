@extends('layouts.site', ['title' => __('site.checkout.title'), 'noindex' => true])
@section('content')
@php($product = $plan->product)
<section class="gx-co-page py-10 md:py-14">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ $product->url() }}#pricing" class="inline-flex items-center gap-1.5 text-sm text-muted transition hover:text-ink"><span aria-hidden="true">←</span> {{ $product->tr('name') }}</a>
                <h1 class="mt-3 font-display text-[2rem] font-semibold leading-tight text-ink md:text-[2.5rem]" style="letter-spacing:-.035em">{{ __('site.checkout.title') }}</h1>
            </div>
            <p class="inline-flex items-center gap-2 rounded-full bg-paper px-3.5 py-2 text-xs font-semibold text-ink shadow-[0_1px_2px_rgba(0,0,0,.06)] ring-1 ring-line">
                <x-site.icon name="lock-closed" class="h-4 w-4 text-primary" />{{ __('promo.checkout.secure_title') }} · {{ __('promo.checkout.secure_badge') }}
            </p>
        </div>

        @include('site.partials.checkout-form')
    </div>
</section>
@endsection
