@extends('site.auth.shell', ['title' => __('site.account.reset')])
@section('form')
<form method="post" action="{{ route('password.email') }}" class="mt-7 space-y-4">
    @csrf
    <div><label class="label" for="email">{{ __('site.form.email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required class="field"></div>
    <button class="btn btn-primary w-full">{{ __('site.account.send_link') }}</button>
</form>
@endsection
