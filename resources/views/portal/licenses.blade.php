@extends('layouts.portal', ['title' => __($subscriptions ? 'portal.nav.subscriptions' : 'portal.nav.licenses')])
@section('actions')
    <form method="post" action="{{ route('portal.refresh') }}">@csrf<button class="btn btn-ghost btn-sm"><x-site.icon name="arrow-path" class="h-4 w-4" />{{ __('portal.refresh') }}</button></form>
@endsection
@section('content')
    <div class="mb-5 flex flex-wrap gap-2 text-sm">
        @foreach(['' => __('portal.filter_all'), 'active' => __('portal.states.active'), 'expiring' => __('portal.states.expiring'), 'expired' => __('portal.states.expired')] as $k => $label)
            <a href="{{ route($subscriptions ? 'portal.subscriptions' : 'portal.licenses', $k ? ['state' => $k] : []) }}" class="rounded-full border px-3.5 py-1.5 font-medium {{ $filter === $k ? 'border-ink bg-ink text-paper' : 'border-line text-muted hover:text-ink' }}">{{ $label }}</a>
        @endforeach
    </div>
    @if($licenses->isEmpty())
        @include('portal._empty')
    @else
        @include('portal._license-table', ['licenses' => $licenses])
    @endif
@endsection
