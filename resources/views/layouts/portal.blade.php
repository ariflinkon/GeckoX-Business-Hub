@php
    $user = auth()->user();
    $siteName = t(setting('general.site_name'));
    $initials = collect(preg_split('/\s+/', trim((string) $user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'G';
    $nav = [
        ['account.dashboard', 'home', __('portal.nav.overview'), 'account.dashboard'],
        ...array_map(fn ($list) => $list === 'licenses'
            ? ['portal.licenses', 'key', __('portal.nav.licenses'), 'portal.license*']
            : ['portal.subscriptions', 'arrow-path', __('portal.nav.subscriptions'), 'portal.subscription*'], $user->portalLists()),
        ['portal.orders', 'receipt-percent', __('portal.nav.orders'), 'portal.orders'],
        ['portal.support', 'lifebuoy', __('portal.nav.tickets'), 'portal.support*'],
        ['portal.profile', 'user-circle', __('portal.nav.profile'), 'portal.profile'],
        ['portal.business', 'building-office-2', __('portal.nav.business'), 'portal.business'],
        ['portal.security', 'shield-check', __('portal.nav.security'), 'portal.security'],
    ];
    $support = array_filter([
        ['url' => route('products.index'), 'icon' => 'squares-2x2', 'label' => __('portal.nav.shop')],
        setting('general.whatsapp') ? ['url' => 'https://wa.me/'.preg_replace('/\D+/', '', (string) setting('general.whatsapp')), 'icon' => 'chat-bubble-left-right', 'label' => __('portal.nav.whatsapp'), 'external' => true] : null,
        ['url' => url('/contact'), 'icon' => 'envelope', 'label' => __('portal.nav.support')],
    ]);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($title ?? __('portal.nav.overview')).' · '.$siteName }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="{{ media(setting('general.favicon')) ?? asset('favicon.svg') }}">
    <meta name="theme-color" content="{{ setting('theme.dark') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper text-ink">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-dark btn-sm">{{ __('site.nav.skip') }}</a>
<div id="pt-root">
    <aside class="pt-side" id="pt-side" aria-label="{{ __('portal.nav.menu') }}">
        <div class="flex-1 overflow-y-auto px-3 pb-4 pt-5">
            <div class="mb-5 px-3"><x-site.logo :dark="true" /></div>
            <p class="pt-nav-label">{{ __('portal.nav.my_account') }}</p>
            <nav class="space-y-0.5">
                @foreach($nav as [$route, $icon, $label, $match])
                    <a href="{{ route($route) }}" class="pt-nav {{ request()->routeIs($match) ? 'is-active' : '' }}" @if(request()->routeIs($match)) aria-current="page" @endif><x-site.icon :name="$icon" />{{ $label }}</a>
                @endforeach
            </nav>
            <p class="pt-nav-label">{{ __('portal.nav.help') }}</p>
            <nav class="space-y-0.5">
                @foreach($support as $s)
                    <a href="{{ $s['url'] }}" class="pt-nav" @if(!empty($s['external'])) target="_blank" rel="noopener" @endif><x-site.icon :name="$s['icon']" />{{ $s['label'] }}</a>
                @endforeach
                @if($user->isStaff())<a href="{{ admin_url() }}" class="pt-nav"><x-site.icon name="cog-6-tooth" />{{ __('portal.nav.admin') }}</a>@endif
            </nav>
        </div>
        <div class="border-t border-white/10 px-6 py-4 text-xs leading-relaxed text-white/55">
            © {{ date('Y') }} {{ $siteName }}
        </div>
    </aside>
    <div class="pt-scrim" data-portal-nav></div>

    <div class="pt-main min-h-screen">
        <header class="pt-top">
            <button type="button" class="pt-iconbtn lg:hidden" data-portal-nav aria-controls="pt-side" aria-label="{{ __('portal.nav.menu') }}"><x-site.icon name="bars-3" class="h-6 w-6" /></button>
            <a href="{{ url('/') }}" class="hidden text-sm text-muted hover:text-ink sm:inline-flex items-center gap-1.5"><x-site.icon name="arrow-left" class="h-4 w-4" />{{ __('portal.back_to_site') }}</a>
            <div class="ml-auto flex items-center gap-2">
                @include('partials.lang-switch')
                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full py-1 pl-1 pr-2 hover:bg-surface">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-primary text-sm font-semibold text-primary-ink">{{ $initials }}</span>
                        <span class="hidden text-left leading-tight md:block"><span class="block text-sm font-semibold">{{ $user->name }}</span><span class="block text-xs text-muted">{{ $user->email }}</span></span>
                    </summary>
                    <div class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-line bg-surface py-1 text-sm shadow-xl">
                        <a href="{{ route('portal.profile') }}" class="flex items-center gap-2.5 px-4 py-2.5 hover:bg-paper"><x-site.icon name="user-circle" class="h-4 w-4" />{{ __('portal.nav.profile') }}</a>
                        <form method="post" action="{{ route('logout') }}" class="border-t border-line">@csrf<button class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left hover:bg-paper"><x-site.icon name="arrow-right-start-on-rectangle" class="h-4 w-4" />{{ __('site.account.logout') }}</button></form>
                    </div>
                </details>
            </div>
        </header>

        <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-8 sm:py-10">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-[2.1rem]">{{ $title ?? '' }}</h1>
                    @isset($lead)<p class="mt-1.5 text-muted">{{ $lead }}</p>@endisset
                </div>
                @yield('actions')
            </div>
            @if(session('status'))
                <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-primary/30 bg-primary/5 px-4 py-3 text-sm"><x-site.icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-primary" /><div>{{ session('status') }}</div></div>
            @endif
            @if($errors->any())
                <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><x-site.icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0" /><div>{{ $errors->first() }}</div></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
    {!! app(\App\Support\IconSprite::class)->render() !!}
</body>
</html>
