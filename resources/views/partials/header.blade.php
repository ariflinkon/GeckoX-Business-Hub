@php
    $menu = \App\Support\Menu::get('header');
    // Split each dropdown into category columns (items with a category) and a highlight column (items without one).
    $mega = fn ($item) => [
        'groups' => $item->children->filter(fn ($c) => $c->tr('group') !== '')->groupBy(fn ($c) => $c->tr('group')),
        'aside' => $item->children->filter(fn ($c) => $c->tr('group') === '')->values(),
    ];
    $active = fn ($item) => request()->url() === $item->href() || $item->children->contains(fn ($c) => request()->url() === $c->href());
@endphp
@if($msg = t(setting('general.announcement')))
    <div class="bg-ink text-paper text-[13px]">
        <div class="container-x py-2 flex items-center justify-center gap-3 text-center">
            <span class="inline-block h-1.5 w-1.5 rounded-full bg-accent"></span>
            @if($u = setting('general.announcement_url'))<a href="{{ $u }}" class="link-u">{{ $msg }} →</a>@else<span>{{ $msg }}</span>@endif
        </div>
    </div>
@endif
<header data-header class="sticky top-0 z-40 border-b border-transparent bg-paper/90 backdrop-blur-xl transition-colors [&.is-scrolled]:border-line">
    <div class="container-x flex h-[68px] items-center gap-4">
        <x-site.logo />

        <nav class="ml-4 hidden h-full items-stretch lg:flex" aria-label="Main">
            @foreach($menu as $item)
                @if($item->children->isNotEmpty())
                    @php(['groups' => $groups, 'aside' => $aside] = $mega($item))
                    <div class="group/mm flex items-center" data-mega>
                        <button type="button" class="flex items-center gap-1 rounded-full px-3 py-2 text-[14.5px] font-medium transition group-hover/mm:bg-ink/5 group-hover/mm:text-ink group-focus-within/mm:bg-ink/5 {{ $active($item) ? 'text-ink' : 'text-ink/75' }}" aria-haspopup="true" aria-expanded="false">
                            {{ $item->tr('label') }}
                            <svg class="h-3.5 w-3.5 opacity-60 transition group-hover/mm:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>

                        {{-- Mega panel: opens on hover or keyboard focus, pure CSS --}}
                        <div class="invisible absolute inset-x-0 top-full -translate-y-1 opacity-0 transition duration-200 group-hover/mm:visible group-hover/mm:translate-y-0 group-hover/mm:opacity-100 group-focus-within/mm:visible group-focus-within/mm:translate-y-0 group-focus-within/mm:opacity-100">
                            <div class="border-y border-line bg-surface shadow-[0_24px_48px_-24px_rgba(11,15,8,.35)]">
                                <div class="container-x grid gap-8 py-7" style="grid-template-columns: repeat({{ max(1, $groups->count()) }}, minmax(0, 1fr)) {{ $aside->isNotEmpty() ? '300px' : '' }}">
                                    @forelse($groups as $groupName => $links)
                                        <div>
                                            <p class="mb-2 px-2.5 text-[11.5px] font-semibold uppercase tracking-[.12em] text-muted">{{ $groupName }}</p>
                                            <ul class="space-y-0.5">
                                                @foreach($links as $child)
                                                    <li>@include('partials.mega-link', ['link' => $child])</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @empty
                                        <ul class="grid grid-cols-2 gap-0.5">
                                            @foreach($aside as $child)<li>@include('partials.mega-link', ['link' => $child])</li>@endforeach
                                        </ul>
                                    @endforelse

                                    @if($groups->isNotEmpty() && $aside->isNotEmpty())
                                        @php($lead = $aside->first())
                                        <aside class="relative isolate flex flex-col overflow-hidden rounded-2xl bg-dark p-5 text-paper">
                                            <div aria-hidden="true" class="absolute -right-10 -top-10 -z-10 h-40 w-40 rounded-full bg-accent/25 blur-3xl"></div>
                                            <a href="{{ $lead->href() }}" class="group/lead block">
                                                <span class="grid h-10 w-10 place-items-center rounded-xl bg-accent text-dark"><x-site.icon :name="$lead->icon ?: 'sparkles'" class="h-5 w-5" /></span>
                                                <span class="mt-4 block font-display text-lg font-semibold leading-snug">{{ $lead->tr('label') }} <span class="text-accent transition group-hover/lead:ml-1">→</span></span>
                                                @if($d = $lead->tr('description'))<span class="mt-1 block text-[13px] leading-relaxed text-paper/60">{{ $d }}</span>@endif
                                            </a>
                                            @if($aside->count() > 1)
                                                <ul class="mb-5 mt-4 space-y-1 border-t border-white/10 pt-3">
                                                    @foreach($aside->slice(1) as $child)
                                                        <li>
                                                            <a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-[13.5px] text-paper/80 transition hover:bg-white/5 hover:text-paper">
                                                                <x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-4 w-4 text-accent" />
                                                                {{ $child->tr('label') }}
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            <a href="{{ url('/get-a-quote') }}" class="btn btn-accent btn-sm mt-auto w-full justify-center">{{ __('site.nav.cta') }} →</a>
                                        </aside>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif
                       class="my-auto rounded-full px-3 py-2 text-[14.5px] font-medium transition hover:bg-ink/5 hover:text-ink {{ $active($item) ? 'text-ink' : 'text-ink/75' }}">{{ $item->tr('label') }}</a>
                @endif
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2">
            <button type="button" data-search-open class="group hidden h-9 items-center gap-2 rounded-full border border-line bg-surface pl-3 pr-1.5 text-[13px] text-muted transition hover:border-ink hover:text-ink md:inline-flex" aria-label="{{ __('site.search.open') }}">
                <x-site.icon name="magnifying-glass" class="h-4 w-4" />
                <span class="hidden xl:inline">{{ __('site.search.title') }}</span>
                <kbd class="hidden rounded-md border border-line bg-paper px-1.5 py-0.5 font-mono text-[10.5px] xl:inline">/</kbd>
            </button>
            <button type="button" data-search-open class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line md:hidden" aria-label="{{ __('site.search.open') }}">
                <x-site.icon name="magnifying-glass" class="h-[18px] w-[18px]" />
            </button>
            @include('partials.lang-switch', ['class' => 'hidden sm:inline-flex'])
            <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="hidden h-9 w-9 items-center justify-center rounded-full border border-line transition hover:border-ink md:inline-flex" aria-label="{{ __('site.nav.account') }}">
                <x-site.icon name="user" class="h-4 w-4" />
            </a>
            <a href="{{ url('/get-a-quote') }}" class="btn btn-dark btn-sm hidden sm:inline-flex">{{ __('site.nav.cta') }}</a>
            <button class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line lg:hidden" data-toggle="#mobile-nav" data-lock aria-expanded="false" aria-controls="mobile-nav" aria-label="{{ __('site.nav.menu') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg>
            </button>
        </div>
    </div>

</header>

{{-- Mobile menu: each dropdown folds; inside, categories with compact icon links --}}
<div id="mobile-nav" hidden class="fixed inset-0 top-0 z-50 overflow-y-auto bg-paper lg:hidden">
    <div class="container-x flex h-[68px] items-center justify-between border-b border-line">
        <x-site.logo />
        <button class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line" data-toggle="#mobile-nav" data-lock aria-label="{{ __('site.nav.close') }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <nav class="container-x pb-8 pt-3" aria-label="Mobile">
        <form action="{{ route('search') }}" method="get" role="search" class="mb-2 flex items-center gap-2 rounded-xl border border-line bg-surface px-3 focus-within:border-ink">
            <x-site.icon name="magnifying-glass" class="h-4 w-4 text-muted" />
            <input type="search" name="q" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent py-3 text-[15px] focus:outline-none">
        </form>
        @foreach($menu as $item)
            @if($item->children->isNotEmpty())
                @php(['groups' => $groups, 'aside' => $aside] = $mega($item))
                <details class="group/m border-b border-line">
                    <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-lg font-semibold [&::-webkit-details-marker]:hidden">
                        {{ $item->tr('label') }}
                        <svg class="h-4 w-4 text-muted transition group-open/m:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                    </summary>
                    <div class="space-y-4 pb-5">
                        @foreach($groups as $groupName => $links)
                            <div>
                                <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-[.12em] text-muted">{{ $groupName }}</p>
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach($links as $child)
                                        <a href="{{ $child->href() }}" class="flex items-center gap-2 rounded-xl border border-line bg-surface p-2 text-[13px] font-medium leading-tight">
                                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"><x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-4 w-4" /></span>
                                            <span class="min-w-0">{{ $child->tr('label') }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                        @if($aside->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                @foreach($aside as $child)
                                    <a href="{{ $child->href() }}" class="inline-flex items-center gap-1.5 rounded-full bg-dark px-3 py-1.5 text-[13px] font-medium text-paper">
                                        <x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-3.5 w-3.5 text-accent" /> {{ $child->tr('label') }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </details>
            @else
                <a href="{{ $item->href() }}" class="flex items-center justify-between border-b border-line py-4 text-lg font-semibold">{{ $item->tr('label') }} <span class="text-muted" aria-hidden="true">→</span></a>
            @endif
        @endforeach
        <div class="grid grid-cols-2 gap-2 pt-6">
            <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="btn btn-ghost">{{ __('site.nav.account') }}</a>
            <a href="{{ url('/get-a-quote') }}" class="btn btn-primary">{{ __('site.nav.cta') }}</a>
        </div>
        <div class="pt-4">@include('partials.lang-switch')</div>
    </nav>
</div>

{{-- Site search: a native dialog, results load as you type (falls back to the /search page without JS) --}}
<dialog id="site-search" class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-dark/50 backdrop:backdrop-blur-sm sm:mx-auto sm:mt-[10vh] sm:h-auto sm:max-w-2xl" aria-label="{{ __('site.search.title') }}">
    <div class="flex h-full flex-col overflow-hidden bg-surface sm:h-auto sm:rounded-2xl sm:border sm:border-line sm:shadow-2xl">
        <form action="{{ route('search') }}" method="get" role="search" class="flex items-center gap-3 border-b border-line px-4">
            <x-site.icon name="magnifying-glass" class="h-5 w-5 shrink-0 text-muted" />
            <input type="search" name="q" data-search-input autocomplete="off" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent py-4 text-base focus:outline-none sm:text-lg">
            <button type="button" data-search-close class="rounded-md border border-line px-2 py-1 text-xs text-muted hover:text-ink">{{ __('site.search.close') }}</button>
        </form>
        <div class="max-h-[60vh] flex-1 overflow-y-auto p-2" data-search-results data-none="{{ __('site.search.none', ['q' => '__Q__']) }}">
            <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-[.12em] text-muted">{{ __('site.search.popular') }}</p>
            @foreach($menu->flatMap->children->filter(fn ($c) => $c->tr('group') !== '')->take(6) as $child)
                <a href="{{ $child->href() }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-paper">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"><x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-4 w-4" /></span>
                    <span class="text-[14.5px] font-medium">{{ $child->tr('label') }}</span>
                </a>
            @endforeach
        </div>
    </div>
</dialog>
