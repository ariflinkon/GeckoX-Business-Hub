@extends('site.auth.shell', ['title' => 'Create the admin account', 'intro' => 'This page works once. Choose the e-mail and password you will use to sign in to the admin panel.'])
@section('form')
<form method="post" action="{{ request()->fullUrl() }}" class="mt-7 space-y-4">
    @csrf
    @if($errors->any())<div class="rounded-[var(--gx-radius)] border border-red-300 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    <div><label class="label" for="name">{{ __('site.form.name') }}</label><input id="name" name="name" value="{{ old('name') }}" required autofocus class="field" autocomplete="name"></div>
    <div><label class="label" for="email">{{ __('site.form.email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required class="field" autocomplete="email"></div>
    <div><label class="label" for="password">{{ __('site.form.password') }} (10+)</label><input id="password" type="password" name="password" required minlength="10" class="field" autocomplete="new-password"></div>
    <div><label class="label" for="password_confirmation">{{ __('site.form.password') }} ✓</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="10" class="field" autocomplete="new-password"></div>
    <button class="btn btn-primary w-full">Create admin account</button>
</form>
@endsection
