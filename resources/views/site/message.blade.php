@extends('layouts.site', ['title' => $heading, 'noindex' => true])
@section('content')
<section class="py-24 md:py-32">
    <div class="reveal container-x max-w-2xl">
        <h1 class="font-display text-4xl font-semibold leading-tight text-ink md:text-5xl" style="letter-spacing:-.04em">{{ $heading }}</h1>
        @if(!empty($text))<p class="mt-5 text-lg text-muted">{{ $text }}</p>@endif
        <a href="{{ url('/') }}" class="btn btn-dark !rounded-full mt-9">{{ __('site.errors.home') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
    </div>
</section>
@endsection
