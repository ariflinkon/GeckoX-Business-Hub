@extends('layouts.site', ['title' => $title, 'noindex' => true])
@section('content')
<section class="py-14 md:py-24">
    <div class="container-x max-w-md">
        <div class="reveal">
            <h1 class="font-display text-[2.4rem] font-semibold leading-tight tracking-tight text-ink" style="letter-spacing:-.04em">{{ $title }}</h1>
            @if(!empty($intro))<p class="mt-2 text-muted">{{ $intro }}</p>@endif
            @if(session('status'))<div class="mt-5 rounded-[var(--gx-radius)] border border-primary/30 bg-primary/5 p-3 text-sm">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="mt-5 rounded-[var(--gx-radius)] border border-red-300 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
            @yield('form')
        </div>
    </div>
</section>
@endsection
