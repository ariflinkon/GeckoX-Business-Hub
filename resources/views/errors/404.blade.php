@extends('layouts.site', ['title' => '404', 'noindex' => true])
@section('content')
<section class="grain py-24 md:py-36">
    <div class="container-x text-center">
        <p class="font-mono text-sm text-muted">404</p>
        <h1 class="mt-4 font-display text-5xl md:text-7xl font-semibold tracking-tight">{{ __('site.errors.404') }}</h1>
        <p class="mt-5 text-lg text-muted">{{ __('site.errors.404_text') }}</p>
        <div class="mt-9 flex justify-center gap-3"><a href="{{ url('/') }}" class="btn btn-primary">{{ __('site.errors.home') }}</a><a href="{{ url('/contact') }}" class="btn btn-ghost">{{ __('site.common.contact_us') }}</a></div>
    </div>
</section>
@endsection
