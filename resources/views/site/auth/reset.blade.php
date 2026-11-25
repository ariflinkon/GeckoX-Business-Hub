@extends('site.auth.shell', ['title' => __('site.account.reset')])
@section('form')
<form method="post" action="{{ route('password.update') }}" class="mt-7 space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div><label class="label" for="email">{{ __('site.form.email') }}</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="field"></div>
    <div><label class="label" for="password">{{ __('site.form.password') }}</label><input id="password" type="password" name="password" required minlength="8" class="field"></div>
    <div><label class="label" for="password_confirmation">{{ __('site.form.password_confirm') }}</label><input id="password_confirmation" type="password" name="password_confirmation" required class="field"></div>
    <button class="btn btn-primary w-full">{{ __('site.account.reset') }}</button>
</form>
@endsection
