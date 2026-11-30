@extends('layouts.site', ['title' => '404', 'noindex' => true])
@section('content')
<section class="py-24 md:py-36">
    <div class="reveal container-x text-center">
        <p class="gx-rise flex items-center justify-center gap-2.5 text-sm font-semibold text-muted"><span class="h-2.5 w-2.5 rounded-full bg-accent ring-1 ring-ink/25"></span>{{ is_bn() ? bn_digits('404') : '404' }}</p>
        <h1 class="mx-auto mt-5 max-w-3xl font-display text-5xl font-semibold leading-[1.02] text-ink md:text-7xl" style="letter-spacing:-.045em"><span class="gx-line"><span class="gx-rise">{{ __('site.errors.404') }}</span></span></h1>
        <p class="gx-rise mx-auto mt-6 max-w-xl text-lg text-muted" style="--d:160ms">{{ __('site.errors.404_text') }}</p>
        <div class="gx-rise mt-10 flex flex-wrap items-center justify-center gap-x-7 gap-y-3" style="--d:240ms">
            <a href="{{ url('/') }}" class="btn btn-dark !rounded-full !px-5">{{ __('site.errors.home') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
            <a href="{{ url('/contact') }}" class="text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.common.contact_us') }}</span></a>
        </div>
    </div>
</section>
@endsection
