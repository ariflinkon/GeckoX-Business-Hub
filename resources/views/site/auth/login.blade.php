@extends('site.auth.shell', ['title' => __('site.account.login'), 'intro' => __('site.account.login_intro')])
@section('form')
@include('partials.social-buttons')
<form method="post" action="{{ route('login') }}" class="{{ \App\Services\SocialLogin::available() ? '' : 'mt-7' }} space-y-4">
    @csrf
    <div><label class="label" for="email">{{ __('site.form.email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="field" autocomplete="email"></div>
    <div><div class="flex justify-between"><label class="label" for="password">{{ __('site.form.password') }}</label><a href="{{ route('password.request') }}" class="text-sm text-muted hover:text-ink">{{ __('site.account.forgot') }}</a></div><input id="password" type="password" name="password" required class="field" autocomplete="current-password"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-[var(--gx-primary)]"> {{ __('site.form.remember') }}</label>
    <button class="btn btn-primary w-full">{{ __('site.account.login') }}</button>
    <p class="text-center text-sm text-muted">{{ __('site.account.no_account') }} <a href="{{ route('register') }}" class="font-semibold text-ink link-u">{{ __('site.account.register') }}</a></p>
</form>
@endsection
