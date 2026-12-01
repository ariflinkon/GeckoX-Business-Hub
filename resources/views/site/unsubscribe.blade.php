@extends('layouts.site', ['title' => __('site.marketing.unsubscribe_title'), 'noindex' => true])
@section('content')
<section class="py-24 md:py-32">
    <div class="reveal container-x max-w-2xl">
        @if(!$message)
            <h1 class="font-display text-4xl font-semibold leading-tight text-ink md:text-5xl" style="letter-spacing:-.04em">{{ __('site.marketing.bad_link') }}</h1>
        @elseif($done)
            <h1 class="font-display text-4xl font-semibold leading-tight text-ink md:text-5xl" style="letter-spacing:-.04em">{{ __('site.marketing.unsubscribed') }}</h1>
            <p class="mt-5 text-lg text-muted">{{ __('site.marketing.unsubscribed_text') }}</p>
        @else
            <h1 class="font-display text-4xl font-semibold leading-tight text-ink md:text-5xl" style="letter-spacing:-.04em">{{ __('site.marketing.unsubscribe_title') }}</h1>
            <p class="mt-5 text-lg text-muted">{{ __('site.marketing.unsubscribe_text', ['email' => $message->contact->email]) }}</p>
            <form method="post" action="{{ route('marketing.unsubscribe', $message->token) }}" class="mt-9">
                <button class="btn btn-dark !rounded-full">{{ __('site.marketing.unsubscribe_button') }}</button>
            </form>
        @endif
    </div>
</section>
@endsection
