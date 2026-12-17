@extends('site.auth.shell', ['title' => __('site.account.verify_title'), 'intro' => __('site.account.verify_text', ['email' => $email])])
@section('form')
<form method="post" action="{{ route('verification.send') }}" class="mt-7 space-y-4">
    @csrf
    <button class="btn btn-dark w-full">{{ __('site.account.verify_resend') }}</button>
</form>
<form method="post" action="{{ route('logout') }}" class="mt-4 text-center">
    @csrf
    <button class="text-sm text-muted link-u">{{ __('site.account.logout') }}</button>
</form>
@endsection
