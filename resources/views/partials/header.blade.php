@php($menu = \App\Support\Menu::get('header'))
@if($msg = t(setting('general.announcement')))
    <div class="bg-ink text-paper text-[13px]">
        <div class="container-x py-2 flex items-center justify-center gap-3 text-center">
            <span class="inline-block h-1.5 w-1.5 rounded-full bg-accent"></span>
            @if($u = setting('general.announcement_url'))<a href="{{ $u }}" class="link-u">{{ $msg }} →</a>@else<span>{{ $msg }}</span>@endif
        </div>
    </div>
@endif
<header data-header class="sticky top-0 z-40 bg-paper border-b border-transparent transition-colors [&.is-scrolled]:border-line">
    <div class="container-x flex h-[72px] items-center gap-6">
        <x-site.logo />

        <nav class="hidden lg:flex items-center gap-1 ml-6" aria-label="Main">
            @foreach($menu as $item)
                @if($item->children->isNotEmpty())
                    <div class="relative group">
                        <button class="flex items-center gap-1 px-3 py-2 text-[15px] font-medium text-ink/80 hover:text-ink rounded-full" aria-haspopup="true">
                            {{ $item->tr('label') }}
                            <svg class="h-3.5 w-3.5 transition group-hover:rotate-180" viewBox="0 0 20 20" fill="currentColor"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>
                        <div class="invisible opacity-0 translate-y-1 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 group-focus-within:visible group-focus-within:opacity-100 group-focus-within:translate-y-0 transition absolute left-1/2 -translate-x-1/2 top-full pt-3">
                            <div class="card p-2 {{ $item->children->count() > 4 ? 'w-[620px] grid grid-cols-2' : 'w-[340px]' }}">
                                @foreach($item->children as $child)
                                    <a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="block rounded-[calc(var(--gx-radius)*.7)] px-3.5 py-3 hover:bg-paper transition">
                                        <span class="block text-[15px] font-semibold text-ink">{{ $child->tr('label') }}</span>
                                        @if($d = $child->tr('description'))<span class="block text-[13px] text-muted mt-0.5 leading-snug">{{ $d }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif
                       class="px-3 py-2 text-[15px] font-medium rounded-full {{ request()->url() === $item->href() ? 'text-ink' : 'text-ink/80 hover:text-ink' }}">{{ $item->tr('label') }}</a>
                @endif
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2.5">
            @include('partials.lang-switch', ['class' => 'hidden sm:inline-flex'])
            <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="hidden md:inline-flex h-9 w-9 items-center justify-center rounded-[calc(var(--gx-radius)*.75)] border border-line hover:border-ink transition" aria-label="{{ __('site.nav.account') }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
            </a>
            <a href="{{ url('/get-a-quote') }}" class="btn btn-dark btn-sm hidden sm:inline-flex">{{ __('site.nav.cta') }}</a>
            <button class="lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-[calc(var(--gx-radius)*.75)] border border-line" data-toggle="#mobile-nav" data-lock aria-expanded="false" aria-controls="mobile-nav" aria-label="{{ __('site.nav.menu') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg>
            </button>
        </div>
    </div>

    <div id="mobile-nav" hidden class="lg:hidden fixed inset-0 top-0 z-50 bg-paper overflow-y-auto">
        <div class="container-x flex h-[72px] items-center justify-between border-b border-line">
            <x-site.logo />
            <button class="inline-flex h-10 w-10 items-center justify-center rounded-[calc(var(--gx-radius)*.75)] border border-line" data-toggle="#mobile-nav" data-lock aria-label="{{ __('site.nav.close') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <nav class="container-x py-6" aria-label="Mobile">
            @foreach($menu as $item)
                <div class="border-b border-line py-4">
                    @if($item->children->isNotEmpty())
                        <p class="eyebrow mb-3">{{ $item->tr('label') }}</p>
                        <div class="grid gap-1">
                            @foreach($item->children as $child)
                                <a href="{{ $child->href() }}" class="py-1.5 text-lg font-medium">{{ $child->tr('label') }}</a>
                            @endforeach
                        </div>
                    @else
                        <a href="{{ $item->href() }}" class="text-2xl font-display font-semibold">{{ $item->tr('label') }}</a>
                    @endif
                </div>
            @endforeach
            <div class="flex flex-wrap items-center gap-3 pt-6">
                @include('partials.lang-switch')
                <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="btn btn-ghost btn-sm">{{ __('site.nav.account') }}</a>
                <a href="{{ url('/get-a-quote') }}" class="btn btn-primary btn-sm">{{ __('site.nav.cta') }}</a>
            </div>
        </nav>
    </div>
</header>
