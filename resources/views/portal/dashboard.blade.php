@extends('layouts.portal', ['title' => __('portal.welcome', ['name' => \Illuminate\Support\Str::words($user->name, 1, '')]), 'lead' => __('portal.welcome_lead')])
@section('actions')
    <form method="post" action="{{ route('portal.refresh') }}">@csrf<button class="btn btn-ghost btn-sm"><x-site.icon name="arrow-path" class="h-4 w-4" />{{ __('portal.refresh') }}</button></form>
@endsection
@section('content')
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach(['active' => 'shield-check', 'expiring' => 'clock', 'devices' => 'computer-desktop', 'orders' => 'receipt-percent'] as $k => $icon)
        <div class="pt-card pt-stat">
            <div class="flex items-center justify-between"><span class="pt-stat-label">{{ __('portal.stats.'.$k) }}</span><x-site.icon :name="$icon" class="h-5 w-5 {{ $k === 'expiring' && $stats[$k] ? 'text-amber-600' : 'text-primary' }}" /></div>
            <p class="pt-stat-value">{{ bn_digits((string) $stats[$k]) }}</p>
        </div>
    @endforeach
</div>

@if($attention->isNotEmpty())
    <section class="mt-8 rounded-[calc(var(--gx-radius)*2+4px)] border border-amber-300 bg-amber-50/70 p-5 sm:p-6">
        <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-amber-900"><x-site.icon name="bell-alert" class="h-5 w-5" />{{ __('portal.attention') }}</h2>
        <p class="mt-1 text-sm text-amber-900/80">{{ __('portal.attention_lead') }}</p>
        <ul class="mt-4 divide-y divide-amber-200">
            @foreach($attention as $l)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div><p class="font-semibold">{{ $l->product_name ?: $l->product_code }}</p><div class="mt-1.5 flex flex-wrap items-center gap-3 text-sm">@include('portal._badge', ['license' => $l])<span class="flex gap-2 text-amber-900/80 [&>span]:inline">@include('portal._expiry', ['license' => $l])</span></div></div>
                    <a href="{{ $l->portalUrl() }}#renew" class="btn btn-primary btn-sm">{{ __('portal.renew_now') }}</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@foreach($user->portalLists() as $list)
@php($own = $licenses->filter(fn ($l) => $l->soldAsSubscription() === ($list === 'subscriptions')))
<section class="mt-8">
    <div class="mb-3 flex items-center justify-between"><h2 class="font-display text-xl font-semibold">{{ __('portal.your_'.$list) }}</h2>@if($own->count() > 6)<a href="{{ route('portal.'.$list) }}" class="text-sm font-semibold text-primary">{{ __('portal.see_all') }} →</a>@endif</div>
    @if($own->isEmpty())
        @include('portal._empty')
    @else
        @include('portal._license-table', ['licenses' => $own->take(6)])
    @endif
</section>
@endforeach

@if($orders->isNotEmpty())
<section class="mt-8">
    <div class="mb-3 flex items-center justify-between"><h2 class="font-display text-xl font-semibold">{{ __('portal.recent_orders') }}</h2><a href="{{ route('portal.orders') }}" class="text-sm font-semibold text-primary">{{ __('portal.see_all') }} →</a></div>
    @include('portal._orders-table', ['orders' => $orders])
</section>
@endif
@endsection
