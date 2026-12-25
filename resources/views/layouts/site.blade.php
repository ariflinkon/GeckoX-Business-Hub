@php
    $locale = app()->getLocale();
    $layout = $layout ?? 'default';
    // An online tool with a look of its own shows that instead of GeckoX's (App\Services\ToolFace).
    $face = app(\App\Services\ToolFace::class)->current();
    $siteName = $face ? \App\Services\ToolFace::name($face) : t(setting('general.site_name'));
    $metaTitle = $face
        ? (($title ?? '') !== '' && $title !== $siteName ? $title.' · ' : '').\App\Services\ToolFace::title($face)
        : trim(($title ?? '') !== '' ? $title.setting('seo.title_suffix') : $siteName.' — '.t(setting('general.tagline')));
    $metaDescription = $description ?? ($face ? $siteName : t(setting('seo.description')));
    $ogImage = media($ogImage ?? null) ?? ($face ? null : media(setting('seo.og_image')));
    $canonical = url()->current();
@endphp
<!doctype html>
<html lang="{{ $locale }}" class="scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 160) }}">
    @if($kw = collect(is_array($keywords ?? null) ? $keywords : explode(',', (string) ($keywords ?? '')))->map(fn ($k) => trim(strip_tags((string) $k)))->filter()->unique()->take(12)->implode(', '))<meta name="keywords" content="{{ $kw }}">@endif
    <link rel="canonical" href="{{ $locale === setting('locale.default', 'en') ? $canonical : $canonical.'?lang='.$locale }}">
    @foreach(array_keys(config('geckox.locales')) as $alt)
        <link rel="alternate" hreflang="{{ $alt }}" href="{{ $canonical }}?lang={{ $alt }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $canonical }}">
    @if(setting('seo.noindex') || ($noindex ?? false))<meta name="robots" content="noindex,nofollow">@endif
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 200) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $locale === 'bn' ? 'bn_BD' : 'en_US' }}">
    @if($ogImage)<meta property="og:image" content="{{ $ogImage }}"><meta property="og:image:alt" content="{{ $metaTitle }}">@endif
    <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 200) }}">
    @if($ogImage)<meta name="twitter:image" content="{{ $ogImage }}">@endif
    @if(! $face && $tw = setting('seo.twitter_handle'))<meta name="twitter:site" content="{{ '@'.ltrim($tw, '@') }}">@endif
    @if($v = setting('seo.google_verification'))<meta name="google-site-verification" content="{{ $v }}">@endif
    @if($v = setting('seo.bing_verification'))<meta name="msvalidate.01" content="{{ $v }}">@endif
    <link rel="icon" href="{{ $face ? \App\Services\ToolFace::favicon($face) : (media(setting('general.favicon')) ?? asset('favicon.svg')) }}">
    <meta name="theme-color" content="{{ $face['colours']['ground'] ?? setting('theme.paper') }}">
    <script>(function(d){d.classList.add('js');@unless($face)try{if(localStorage.getItem('gx-theme')==='dark')d.dataset.theme='dark'}catch(e){}@endunless })(document.documentElement)</script>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pixels-head')
    @unless($face)@include('partials.schema')@endunless
    @stack('head')
    @if(!empty($customHead)){!! $customHead !!}@endif
    @if(!empty($customCss))<style>{!! $customCss !!}</style>@endif
</head>
<body class="min-h-screen flex flex-col">
    @include('partials.pixels-body')
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-dark btn-sm">{{ __('site.nav.skip') }}</a>

    @if($face)
        @include('partials.face-header')
    @elseif($layout === 'default')
        @include('partials.header')
    @elseif($layout === 'landing')
        @include('partials.header-minimal')
    @endif

    <main id="main" class="flex-1">
        @hasSection('body')@yield('body')@else @yield('content')@endif
    </main>

    @if($face)
        @include('partials.face-footer')
    @elseif($layout === 'default')
        @include('partials.footer')
    @elseif($layout === 'landing')
        @include('partials.footer-minimal')
    @endif

    @if(setting('general.show_chat_button'))
        @include('partials.chat-button')
    @endif
    @unless($face)@include('partials.popups')@endunless
    @include('partials.track-events')
    @stack('scripts')
    {!! app(\App\Support\IconSprite::class)->render() !!}
</body>
</html>
