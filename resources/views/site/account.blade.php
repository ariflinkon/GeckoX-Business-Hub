@extends('layouts.site', ['title' => __('site.account.title'), 'noindex' => true])
@section('content')
<section class="py-12 md:py-16">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">{{ __('site.account.title') }}</p><h1 class="mt-3 font-display text-4xl font-semibold">{{ __('site.account.welcome', ['name' => $user->name]) }}</h1></div>
            <div class="flex gap-2">
                @if($user->isStaff())<a href="{{ url('/admin') }}" class="btn btn-ghost btn-sm">Admin</a>@endif
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('site.account.logout') }}</button></form>
            </div>
        </div>
        <h2 class="mt-12 font-display text-2xl font-semibold">{{ __('site.account.orders') }}</h2>
        @if($orders->isEmpty())
            <div class="mt-6 card p-8"><p class="text-muted">{{ __('site.account.empty') }}</p><a href="{{ route('products.index') }}" class="btn btn-primary mt-5">{{ __('site.account.browse') }}</a></div>
        @else
            <div class="mt-6 grid gap-4">
                @foreach($orders as $o)
                    <div class="card p-5 md:p-6 grid gap-4 md:grid-cols-[1.4fr_1.6fr_auto] md:items-center">
                        <div>
                            <p class="font-semibold">{{ $o->plan?->product?->tr('name') ?? $o->item_name }}</p>
                            <p class="text-sm text-muted">{{ $o->plan?->tr('name') }} · {{ $o->number }} · {{ bn_digits($o->created_at->translatedFormat('d M Y')) }}</p>
                            <span class="mt-2 inline-block tag {{ $o->isPaid() ? '!text-primary !border-primary/30' : '' }}">{{ __('site.order.statuses.'.$o->payment_status) }}</span>
                        </div>
                        <div>
                            @if($o->license_key)
                                <div class="flex items-center gap-2 rounded-lg border border-line bg-paper px-3 py-2"><code class="flex-1 truncate font-mono text-sm">{{ $o->license_key }}</code><button class="text-xs font-semibold text-primary" data-copy="{{ $o->license_key }}" data-copied="{{ __('site.order.copied') }}">{{ __('site.order.copy') }}</button></div>
                            @endif
                            @if($o->license_expires_at)<p class="mt-1.5 text-sm text-muted">{{ __('site.order.valid_until') }}: {{ bn_digits($o->license_expires_at->translatedFormat('d M Y')) }}</p>@endif
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ $o->statusUrl() }}" class="btn btn-ghost btn-sm">{{ __('site.order.view') }}</a>
                            @if($o->isPaid() && $o->plan && in_array($o->plan->billing_period, ['monthly','quarterly','half_yearly','yearly']))<a href="{{ route('checkout.show', ['plan' => $o->plan_id, 'renew' => 1]) }}" class="btn btn-dark btn-sm">{{ __('site.order.renew') }}</a>@endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
