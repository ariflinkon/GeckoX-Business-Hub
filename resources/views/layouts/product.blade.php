{{-- Signed-in pages that belong to an online tool with a look of its own (App\Services\ToolFace), in place of layouts.portal. --}}
@extends('layouts.site', ['title' => $title ?? null, 'noindex' => true])
@push('head')<style>.pt-card{border-radius:var(--gx-radius);box-shadow:none}</style>@endpush
@section('body')
<div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-8 sm:py-12">
    <div class="mb-7">
        <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-[2.1rem]">{{ $title ?? '' }}</h1>
        @isset($lead)<p class="mt-1.5 text-muted">{{ $lead }}</p>@endisset
    </div>
    @if($errors->any())
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-[var(--gx-radius)] border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><x-site.icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0" /><div>{{ $errors->first() }}</div></div>
    @endif
    @yield('content')
</div>
@endsection
