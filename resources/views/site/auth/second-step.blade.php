@extends('site.auth.shell', ['title' => __('portal.second.ask'), 'intro' => __('portal.second.ask_lead')])
@section('form')
<form method="post" action="{{ route('second-step.answer') }}" class="mt-7 space-y-4">
    @csrf
    <div><label class="label" for="code">{{ __('portal.second.code') }}</label><input id="code" name="code" required autofocus maxlength="20" class="field" autocomplete="one-time-code"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="trust" value="1" class="accent-[var(--gx-primary)]"> {{ __('portal.second.trust') }}</label>
    <button class="btn btn-dark w-full">{{ __('portal.second.go') }}</button>
</form>
<form method="post" action="{{ route('logout') }}" class="mt-4 text-center">@csrf<button class="text-sm text-muted hover:text-ink">{{ __('site.account.logout') }}</button></form>
@endsection
