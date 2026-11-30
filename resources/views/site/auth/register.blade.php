@extends('site.auth.shell', ['title' => __('site.account.register'), 'intro' => __('site.account.login_intro')])
@section('form')
@include('partials.social-buttons')
<form method="post" action="{{ route('register') }}" class="{{ \App\Services\SocialLogin::available() ? '' : 'mt-7' }} space-y-4">
    @csrf
    <div><label class="label" for="name">{{ __('site.form.name') }}</label><input id="name" name="name" value="{{ old('name') }}" required class="field" autocomplete="name"></div>
    <div><label class="label" for="email">{{ __('site.form.email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required class="field" autocomplete="email"></div>
    <div><label class="label" for="phone">{{ __('site.form.phone') }}</label><input id="phone" name="phone" value="{{ old('phone') }}" class="field" autocomplete="tel"></div>
    <div><label class="label" for="password">{{ __('site.form.password') }}</label><input id="password" type="password" name="password" required minlength="8" class="field" autocomplete="new-password"></div>
    <div><label class="label" for="password_confirmation">{{ __('site.form.password_confirm') }}</label><input id="password_confirmation" type="password" name="password_confirmation" required class="field" autocomplete="new-password"></div>
    <button class="btn btn-primary w-full">{{ __('site.account.register') }}</button>
    <p class="text-center text-sm text-muted">{{ __('site.account.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-ink link-u">{{ __('site.account.login') }}</a></p>
</form>
@endsection
