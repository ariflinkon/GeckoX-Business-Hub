@extends('layouts.portal', ['title' => $face ? \App\Services\ToolFace::name($face) : ($license->product_name ?: $license->product_code)])
@php
    $tool = \App\Services\OnlineTools::is($license->product_code);
    $face = app(\App\Services\ToolFace::class)->of($license->product_code);
    $subscription = $license->soldAsSubscription();
    $key = $license->key();
    $devices = collect($license->devices ?? [])->where('status', 'active')->values();
    $date = fn ($d) => $d ? bn_digits($d->translatedFormat('d M Y')) : '—';
@endphp
@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        @include('portal._badge', ['license' => $license])
        @if($tool)<a href="{{ \App\Services\OnlineTools::openUrl($license->product_code) }}" class="btn btn-dark btn-sm">{{ \App\Services\OnlineTools::text($license->product_code, 'open_tool') }} →</a>@endif
        @if($license->download_url)<a href="{{ $license->download_url }}" class="btn btn-ghost btn-sm" rel="noopener" target="_blank"><x-site.icon name="arrow-down-tray" class="h-4 w-4" />{{ __('portal.download') }}</a>@endif
        @if($license->renewable())
            <a href="#renew" class="btn btn-primary btn-sm">{{ __('portal.renew') }}</a>
            <a href="#renew" class="btn btn-ghost btn-sm">{{ __('portal.extend') }}</a>
        @elseif($license->upgradeable())
            <a href="#upgrade" class="btn btn-primary btn-sm">{{ __('portal.upgrade') }}</a>
        @endif
    </div>
@endsection
@section('content')
<a href="{{ route($subscription ? 'portal.subscriptions' : 'portal.licenses') }}" class="-mt-4 mb-6 inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"><x-site.icon name="arrow-left" class="h-4 w-4" />{{ __($subscription ? 'portal.nav.subscriptions' : 'portal.nav.licenses') }}</a>

<div class="grid gap-6 lg:grid-cols-[1.5fr_1fr] lg:items-start">
    <div class="space-y-6">
        {{-- Key and devices: not for an online tool, which opens with the website account --}}
        @if($tool)
        <section class="pt-card p-5 sm:p-6">@if($face)<x-site.face-logo :face="$face" class="theme-scope mb-4" />@endif<p class="text-muted">{{ \App\Services\OnlineTools::text($license->product_code, 'in_browser') }}</p>@unless($subscription)<p class="mt-3 font-mono text-xs text-muted">{{ $license->license_id }}</p>@endunless</section>
        @if(\App\Services\OnlineTools::video($license->product_code))
        <section class="pt-card p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ \App\Services\OnlineTools::text($license->product_code, 'video_title') }}</h2>
            <p class="mb-4 mt-1 text-sm text-muted">{{ \App\Services\OnlineTools::text($license->product_code, 'video_text') }}</p>
            @include('site.partials.tool-video', ['tool' => $license->product_code])
        </section>
        @endif
        @else
        <section class="pt-card p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __($subscription ? 'portal.activation_key' : 'portal.license_key') }}</h2>
            @if($key)
                <div class="pt-key mt-4">
                    <code class="min-w-0 flex-1 truncate font-mono text-sm" id="lic-key-mask" @if(session('reveal')) hidden @endif>{{ str_repeat('•', 6) }}-{{ $license->key_hint }}</code>
                    <code class="min-w-0 flex-1 break-all font-mono text-sm" id="lic-key" @unless(session('reveal')) hidden @endunless>{{ $key }}</code>
                    <button type="button" class="text-xs font-semibold text-muted hover:text-ink" data-toggle="#lic-key" onclick="document.getElementById('lic-key-mask').toggleAttribute('hidden')">{{ __('portal.show') }}</button>
                    <button type="button" class="text-xs font-semibold text-primary" data-copy="{{ $key }}" data-copied="{{ __('portal.copied') }}">{{ __('portal.copy') }}</button>
                </div>
            @else
                <div class="pt-key mt-4"><code class="font-mono text-sm">{{ str_repeat('•', 6) }}-{{ $license->key_hint ?: '????' }}</code></div>
                <p class="mt-2 text-sm text-muted">{{ \App\Support\Wording::for($subscription, __('portal.key_hidden')) }}</p>
            @endif
            @unless($subscription)<p class="mt-3 font-mono text-xs text-muted">{{ $license->license_id }}</p>@endunless
        </section>

        {{-- Devices --}}
        @if($license->max_devices || $devices->isNotEmpty())
        <section class="pt-card p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div><h2 class="font-display text-lg font-semibold">{{ __('portal.devices') }}</h2><p class="mt-1 text-sm text-muted">{{ \App\Support\Wording::for($subscription, __('portal.devices_lead')) }}</p></div>
                @if($license->max_devices)<span class="text-sm font-medium">{{ __('portal.devices_used', ['used' => bn_digits((string) $license->active_devices), 'max' => bn_digits((string) $license->max_devices)]) }}</span>@endif
            </div>
            @if($license->max_devices)<div class="pt-meter mt-3"><span style="width: {{ min(100, round($license->active_devices / max(1, $license->max_devices) * 100)) }}%"></span></div>@endif
            @if($devices->isEmpty())
                <p class="mt-5 text-sm text-muted">{{ \App\Support\Wording::for($subscription, __('portal.no_devices')) }}</p>
            @else
                <ul class="mt-5 divide-y divide-line">
                    @foreach($devices as $d)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 place-items-center rounded-xl bg-paper text-primary"><x-site.icon :name="$license->category === 'android' ? 'device-phone-mobile' : 'computer-desktop'" class="h-5 w-5" /></span>
                                <div>
                                    <p class="font-medium">{{ $d['name'] ?? '—' }}@if(!empty($d['app_version']))<span class="ml-2 font-mono text-xs text-muted">v{{ $d['app_version'] }}</span>@endif</p>
                                    @if(!empty($d['last_seen_at']))<p class="text-xs text-muted">{{ __('portal.device_last_seen', ['when' => bn_digits(\Illuminate\Support\Carbon::createFromTimestamp((int) $d['last_seen_at'])->diffForHumans())]) }}</p>@endif
                                </div>
                            </div>
                            @if(!empty($d['id']))
                                <form method="post" action="{{ route('portal.device.release', [$license->license_id, $d['id']]) }}" onsubmit="return confirm(@js(__('portal.release_confirm')))">@csrf
                                    <button class="btn btn-ghost btn-sm">{{ __('portal.release') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        @endif

        @endif

        {{-- Renew --}}
        @if($license->renewable())
        <section id="renew" class="pt-card scroll-mt-24 p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.extend_title') }}</h2>
            @if($renewPlans->isEmpty())
                <p class="mt-2 text-sm text-muted">{{ \App\Support\Wording::for($subscription, __('portal.renew_none')) }}</p>
                <a href="{{ url('/contact') }}" class="btn btn-ghost btn-sm mt-4">{{ __('portal.nav.support') }}</a>
            @else
                <p class="mt-1 text-sm text-muted">{{ \App\Support\Wording::for($subscription, __('portal.extend_lead')) }}</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    {{-- Every length the product is sold in (3, 6, 8, 12, 24 months…), at the customer's own price when they have one. --}}
                    @foreach($renewPlans as $p)
                        @php($q = $quotes[$p->id] ?? null)
                        <a href="{{ route('checkout.show', ['plan' => $p->id, 'renew_license' => $license->license_id]) }}" class="group flex items-center justify-between gap-3 rounded-[var(--gx-radius)] border border-line p-4 transition hover:border-primary hover:bg-primary/5">
                            <span><span class="block font-semibold">{{ $p->tr('name') }}</span><span class="text-sm text-muted">+ {{ trans_choice('portal.months', (int) $p->termMonths(), ['n' => bn_digits((string) $p->termMonths())]) }}</span>
                                @if($q && $q['custom'])<span class="mt-1 block text-xs font-semibold text-primary">{{ __('portal.locked_rate') }}</span>@endif</span>
                            <span class="text-right"><span class="block font-display text-xl font-semibold">{{ $q ? money($q['subtotal'], $q['currency']) : money($p->renewal_price_bdt ?: $p->price_bdt) }}</span>
                                @if($q && $q['custom'] && $q['list'] > $q['subtotal'])<s class="block text-xs text-muted">{{ money($q['list'], $q['currency']) }}</s>@endif
                                <span class="text-xs font-semibold text-primary group-hover:underline">{{ __('portal.renew_now') }} →</span></span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        {{-- A bigger package now, for the difference of the days that are left (App\Services\PlanChange) --}}
        @if($changes->isNotEmpty())
        <section id="change" class="pt-card scroll-mt-24 p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.change_title') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('portal.change_lead', ['date' => $date($license->expires_at)]) }}</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach($changes as $c)
                    @php($q = app(\App\Services\PlanChange::class)->price($c))
                    <a href="{{ route('checkout.show', $c['plan']) }}" class="group flex items-center justify-between gap-3 rounded-[var(--gx-radius)] border border-line p-4 transition hover:border-primary hover:bg-primary/5">
                        <span><span class="block font-semibold">{{ $c['plan']->tr('name') }}</span><span class="text-sm text-muted">{{ trans_choice('portal.change_days', $c['days'], ['n' => bn_digits((string) $c['days'])]) }}</span></span>
                        <span class="text-right"><span class="block font-display text-xl font-semibold">{{ money($q['subtotal'], $q['currency']) }}</span><span class="text-xs font-semibold text-primary group-hover:underline">{{ __('portal.change_now') }} →</span></span>
                    </a>
                @endforeach
            </div>
            <p class="mt-4 text-sm text-muted">{{ __('portal.change_smaller') }}</p>
        </section>
        @endif

        {{-- Trial → paid: the license server converts the trial when the order is paid. --}}
        @if($license->upgradeable() && $upgradePlans->isNotEmpty())
        <section id="upgrade" class="pt-card scroll-mt-24 p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.upgrade_title') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ $tool ? \App\Services\OnlineTools::text($license->product_code, 'upgrade_lead') : \App\Support\Wording::for($subscription, __('portal.upgrade_lead')) }}</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach($upgradePlans as $p)
                    @php($q = $quotes[$p->id] ?? null)
                    <a href="{{ route('checkout.show', ['plan' => $p->id, 'upgrade' => $license->license_id]) }}" class="group flex items-center justify-between gap-3 rounded-[var(--gx-radius)] border border-line p-4 transition hover:border-primary hover:bg-primary/5">
                        <span><span class="block font-semibold">{{ $p->tr('name') }}</span><span class="text-sm text-muted">{{ __('site.period_name.'.$p->billing_period) }}</span></span>
                        <span class="text-right"><span class="block font-display text-xl font-semibold">{{ $q ? money($q['subtotal'], $q['currency']) : money($p->price_bdt) }}</span><span class="text-xs font-semibold text-primary group-hover:underline">{{ __('portal.upgrade_now') }} →</span></span>
                    </a>
                @endforeach
            </div>
        </section>
        @endif
    </div>

    <div class="space-y-6">
        <section class="pt-card p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.details') }}</h2>
            <dl class="mt-4 space-y-3 text-sm">
                @if($license->plan_name)<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.plan') }}</dt><dd class="font-medium text-right">{{ $license->plan_name }}</dd></div>@endif
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.type') }}</dt><dd class="font-medium text-right">{{ __('portal.types.'.($license->type ?: 'term')) }}</dd></div>
                @if($license->period)<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.period') }}</dt><dd class="font-medium text-right">{{ $license->period }}</dd></div>@endif
                @if($license->hosting)<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.hosting') }}</dt><dd class="font-medium text-right">{{ __('portal.hosting_names.'.$license->hosting) }}</dd></div>@endif
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.issued') }}</dt><dd class="font-medium text-right">{{ $date($license->issued_at) }}</dd></div>
                @if($license->activated_at)<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.activated') }}</dt><dd class="font-medium text-right">{{ $date($license->activated_at) }}</dd></div>@endif
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.col.expires') }}</dt><dd class="font-medium text-right">@include('portal._expiry', ['license' => $license])</dd></div>
                @if($license->grace_until && in_array($license->state(), ['grace', 'expired'], true))<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('portal.grace_until') }}</dt><dd class="font-medium text-right">{{ $date($license->grace_until) }}</dd></div>@endif
            </dl>
        </section>

        @if(! $tool && in_array($license->status, ['active', 'suspended'], true))
        <section class="pt-card p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.reset_title') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('portal.reset_lead') }}</p>
            <form method="post" action="{{ route('portal.license.reset', $license->license_id) }}" class="mt-4 space-y-3">@csrf
                <label class="flex items-start gap-2.5 text-sm"><input type="checkbox" name="confirm" value="1" required class="mt-0.5 h-4 w-4 accent-[var(--gx-primary)]">{{ __('portal.reset_confirm') }}</label>
                <button class="btn btn-dark btn-sm w-full">{{ __('portal.reset_button') }}</button>
            </form>
        </section>
        @endif

        @if($orders->isNotEmpty())
        <section class="pt-card p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ \App\Support\Wording::for($subscription, __('portal.history')) }}</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach($orders as $o)
                    <li class="flex items-center justify-between gap-3 py-2.5"><a href="{{ $o->statusUrl() }}" class="font-mono hover:text-primary">{{ $o->number }}</a><span class="text-muted">{{ bn_digits($o->created_at->translatedFormat('d M Y')) }}</span><span class="font-semibold">{{ money($o->amount) }}</span></li>
                @endforeach
            </ul>
        </section>
        @endif
    </div>
</div>
@endsection
