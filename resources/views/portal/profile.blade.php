@extends('layouts.portal', ['title' => __('portal.nav.profile'), 'lead' => __('portal.profile_lead')])
@section('content')
<div class="grid gap-6 lg:grid-cols-2 lg:items-start">
    <form method="post" action="{{ route('portal.profile.update') }}" class="pt-card space-y-5 p-5 sm:p-6">@csrf
        <h2 class="font-display text-lg font-semibold">{{ __('portal.profile_details') }}</h2>
        <div><label class="label" for="p-name">{{ __('site.form.name') }}</label><input id="p-name" name="name" required class="field" value="{{ old('name', $user->name) }}" autocomplete="name"></div>
        <div><label class="label" for="p-email">{{ __('site.form.email') }}</label><input id="p-email" class="field bg-paper" value="{{ $user->email }}" readonly><p class="mt-1 text-xs text-muted">{{ __('portal.email_note') }}</p></div>
        <div><label class="label" for="p-phone">{{ __('site.form.phone') }}</label><input id="p-phone" name="phone" required class="field" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel"></div>
        <div><label class="label" for="p-company">{{ __('site.form.company') }}</label><input id="p-company" name="company" class="field" value="{{ old('company', $user->company) }}" autocomplete="organization"></div>
        <p class="text-xs text-muted">{{ __('portal.customer_id') }}: <span class="font-mono">{{ \App\Services\StoreApi::externalId($user) }}</span></p>
        <button class="btn btn-primary">{{ __('portal.save') }}</button>
    </form>
    <form method="post" action="{{ route('portal.password.update') }}" class="pt-card space-y-5 p-5 sm:p-6">@csrf
        <h2 class="font-display text-lg font-semibold">{{ __('portal.password') }}</h2>
        <div><label class="label" for="p-cur">{{ __('portal.current_password') }}</label><input id="p-cur" type="password" name="current_password" required class="field" autocomplete="current-password"></div>
        <div><label class="label" for="p-new">{{ __('portal.new_password') }}</label><input id="p-new" type="password" name="password" required minlength="8" class="field" autocomplete="new-password"></div>
        <div><label class="label" for="p-new2">{{ __('portal.confirm_password') }}</label><input id="p-new2" type="password" name="password_confirmation" required minlength="8" class="field" autocomplete="new-password"></div>
        <button class="btn btn-dark">{{ __('portal.password') }}</button>
    </form>
</div>
@endsection
