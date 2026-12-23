@extends('layouts.portal', ['title' => __('portal.nav.security')])
@section('content')
@if(session('codes'))
<section class="pt-card mb-6 p-5 sm:p-6">
    <h2 class="font-display text-lg font-semibold">{{ __('portal.second.codes') }}</h2>
    <p class="mt-1 text-sm text-muted">{{ __('portal.second.codes_lead') }}</p>
    <div class="mt-4 flex flex-wrap gap-2 font-mono text-sm">@foreach(session('codes') as $code)<span class="rounded-xl border border-line bg-paper px-3 py-2">{{ $code }}</span>@endforeach</div>
</section>
@endif
<div class="grid gap-6 lg:grid-cols-2 lg:items-start">
    <section class="pt-card space-y-5 p-5 sm:p-6">
        <div>
            <h2 class="font-display text-lg font-semibold">{{ __('portal.second.title') }}: {{ __($on ? 'portal.second.on' : 'portal.second.off') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('portal.second.lead') }}</p>
        </div>
        @if($staff)
            <p class="text-sm">{{ __('portal.second.staff') }}</p>
        @elseif($on)
            <p class="text-sm">{{ __('portal.second.left', ['n' => bn_digits((string) $left)]) }}</p>
            <form method="post" action="{{ route('portal.security.disable') }}" class="space-y-4">@csrf
                <div><label class="label" for="s-off">{{ __('portal.second.stop_lead') }}</label><input id="s-off" name="code" required maxlength="20" class="field" autocomplete="one-time-code"></div>
                <button class="btn btn-ghost">{{ __('portal.second.stop') }}</button>
            </form>
        @elseif($setup)
            <p class="text-sm">{{ __('portal.second.scan') }}</p>
            <img src="{{ $setup['picture'] }}" alt="QR" width="200" height="200" class="rounded-xl border border-line bg-white">
            <p class="text-sm">{{ __('portal.second.type') }}<br><span class="break-all font-mono">{{ trim(chunk_split($setup['secret'], 4, ' ')) }}</span></p>
            <form method="post" action="{{ route('portal.security.enable') }}" class="space-y-4">@csrf
                <div><label class="label" for="s-on">{{ __('portal.second.prove') }}</label><input id="s-on" name="code" required maxlength="20" class="field" inputmode="numeric" autocomplete="one-time-code" autofocus></div>
                <button class="btn btn-primary">{{ __('portal.second.finish') }}</button>
            </form>
        @else
            <a href="{{ route('portal.security', ['setup' => 1]) }}" class="btn btn-primary">{{ __('portal.second.start') }}</a>
        @endif
    </section>
    <section class="pt-card space-y-5 p-5 sm:p-6">
        <div>
            <h2 class="font-display text-lg font-semibold">{{ __('portal.devices_out.title') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('portal.devices_out.lead') }}</p>
        </div>
        <form method="post" action="{{ route('portal.security.devices') }}">@csrf<button class="btn btn-dark">{{ __('portal.devices_out.button') }}</button></form>
    </section>
</div>
@endsection
