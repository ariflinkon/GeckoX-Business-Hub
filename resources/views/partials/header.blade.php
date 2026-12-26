@php
    $menu = \App\Support\Menu::get('header');
    // Split each dropdown into category columns (items with a category) and a highlight column (items without one).
    $mega = fn ($item) => [
        'groups' => $item->children->filter(fn ($c) => $c->tr('group') !== '')->groupBy(fn ($c) => $c->tr('group')),
        'aside' => $item->children->filter(fn ($c) => $c->tr('group') === '')->values(),
    ];
    $active = fn ($item) => request()->url() === $item->href() || $item->children->contains(fn ($c) => request()->url() === $c->href());
    $division = fn ($item) => collect(['studio', 'technology'])->first(fn ($k) => str_contains((string) $item->url, $k));
    // Products and Tools are filled from the catalog. Products has its categories (Cloud, Excel…) in a list on the left and the
    // niches of the chosen one beside it; Tools has plain full-width columns.
    // Studio and Technology open with an intro column in a soft brand tint (lime, pine).
    $catalog = fn ($item) => isset(\App\Support\ProductMenu::MENUS[$item->source]);
    $tone = fn ($item) => $catalog($item) ? 'products' : ($division($item) ?? 'pine');
    $onProducts = request()->is('products', 'products/*', 'tools') || request()->attributes->get('gx_product_page');
@endphp
@if($msg = t(setting('general.announcement')))
    <div class="band-pine text-xs">
        <div class="container-x py-2 flex items-center justify-center gap-3 text-center">
            <span class="inline-block h-1.5 w-1.5 rounded-full bg-spark"></span>
            @if($u = setting('general.announcement_url'))<a href="{{ $u }}" class="link-u">{{ $msg }} →</a>@else<span>{{ $msg }}</span>@endif
        </div>
    </div>
@endif
<header data-header class="gx-header sticky top-0 z-40">
    <div class="container-x grid h-[72px] grid-cols-[1fr_auto] items-center gap-4 lg:grid-cols-[1fr_auto_1fr]">
        <x-site.logo class="justify-self-start" />

        <nav class="hidden h-full items-stretch justify-center lg:flex" aria-label="Main">
            @foreach($menu as $item)
                @if($item->children->isNotEmpty())
                    @php(['groups' => $groups, 'aside' => $aside] = $mega($item))
                    <div class="group/mm flex items-center" data-mega>
                        <button type="button" class="gx-nav flex items-center gap-1 px-3.5 py-2 text-sm font-semibold text-ink transition group-hover/mm:text-primary group-focus-within/mm:text-primary {{ $active($item) ? 'is-active text-primary' : '' }}" aria-haspopup="true" aria-expanded="false">
                            {{ $item->tr('label') }}
                            <svg class="h-4 w-4 opacity-60 transition group-hover/mm:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>

                        {{-- Mega panel: a full-height tinted column on the left (what this section is; not for Products and Tools), the link
                             columns beside it, and under them only a help line in the panel's own colour (no separate band). --}}
                        @php($lead = $aside->first())
                        @php($isCatalog = $catalog($item))
                        @php($rail = $item->source === 'products')
                        @php($single = $isCatalog && $groups->count() === 1)
                        <div class="invisible absolute inset-x-0 top-full -translate-y-1 opacity-0 transition duration-200 group-hover/mm:visible group-hover/mm:translate-y-0 group-hover/mm:opacity-100 group-focus-within/mm:visible group-focus-within/mm:translate-y-0 group-focus-within/mm:opacity-100">
                            <div class="gx-mega border-y border-line bg-paper shadow-[0_24px_40px_-28px_rgba(0,0,0,.3)]" data-tone="{{ $tone($item) }}">
                                <div class="gx-mega-scroll">
                                <div class="container-x gx-mega-grid {{ $isCatalog && ! $rail ? 'is-plain' : '' }}" @if($rail) data-mega-tabs @endif>
                                    @if($rail)
                                    <ul class="gx-mega-intro gx-rail">
                                        @foreach($groups as $groupName => $links)
                                            @php($first = $links->first())
                                            <li>
                                                <a href="{{ $first->section_url ? url($first->section_url) : $first->href() }}" data-mega-tab="mega-{{ $item->id }}-{{ $loop->index }}" class="{{ $loop->first ? 'is-active' : '' }}">
                                                    <x-site.icon :name="$first->section_icon ?: 'squares-2x2'" class="h-5 w-5 shrink-0" />
                                                    <span class="min-w-0 flex-1">{{ $groupName }}</span>
                                                    <span class="gx-rail-n">{{ $first->section_url && ! $first->section_count ? __('site.products_menu.soon_short') : bn_digits($first->section_count ?: $links->count()) }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @endif
                                    @unless($isCatalog)
                                    <div class="gx-mega-intro">
                                        <p class="font-display text-[26px] font-semibold leading-tight text-ink" style="letter-spacing:-.02em">{{ $item->tr('label') }}</p>
                                        @if($lead && ($desc = $lead->tr('description')))<p class="mt-3 text-sm leading-relaxed text-muted">{{ $desc }}</p>@endif
                                        @if($lead)
                                            <a href="{{ $lead->href() }}" class="group/lead mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">{{ $lead->tr('label') }} <span class="transition group-hover/lead:translate-x-0.5" aria-hidden="true">→</span></a>
                                        @endif
                                        @if($aside->count() > 1)
                                            <ul class="mt-5 space-y-2.5 border-t border-line pt-5">
                                                @foreach($aside->slice(1) as $child)
                                                    <li><a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="text-sm text-ink/75 transition hover:text-ink">{{ $child->tr('label') }}</a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                    @endunless
                                    <div class="gx-mega-main">
                                        @if($rail)
                                        <div class="gx-panes">
                                            @foreach($groups as $groupName => $links)
                                                <div id="mega-{{ $item->id }}-{{ $loop->index }}" class="gx-pane {{ $loop->first ? 'is-active' : '' }}" role="group" aria-label="{{ $groupName }}">
                                                    @if($links->first()->section_url && ! $links->first()->section_count)
                                                        <div class="max-w-md px-2.5">
                                                            <p class="font-display text-lg font-semibold text-ink">{{ $links->first()->tr('label') }}</p>
                                                            <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $links->first()->tr('description') }}</p>
                                                            <a href="{{ url('/contact') }}" class="mt-4 inline-block text-sm font-semibold text-primary">{{ $links->first()->tr('meta') }} →</a>
                                                        </div>
                                                    @else
                                                        <div class="grid grid-cols-2 gap-x-8 gap-y-7 {{ in_array($links->groupBy(fn ($c) => $c->tr('niche'))->count(), [2, 4], true) ? '' : 'xl:grid-cols-3' }}">
                                                            @foreach($links->groupBy(fn ($c) => $c->tr('niche')) as $nicheName => $own)
                                                                <div>
                                                                    @if($nicheName !== '')
                                                                        @php($nicheUrl = $own->first()->niche_url)
                                                                        <p class="gx-niche">
                                                                            <x-site.icon :name="$own->first()->niche_icon ?: 'squares-2x2'" class="h-4 w-4 shrink-0" />
                                                                            @if($nicheUrl)<a href="{{ url($nicheUrl) }}">{{ $nicheName }}</a>@else<span>{{ $nicheName }}</span>@endif
                                                                        </p>
                                                                    @endif
                                                                    <ul>
                                                                        @foreach($own as $child)<li>@include('partials.mega-link', ['link' => $child, 'plain' => true])</li>@endforeach
                                                                    </ul>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        @else
                                        <div class="grid gap-8 py-7" style="grid-template-columns: repeat({{ $single ? 1 : ($isCatalog ? 4 : max(1, $groups->count())) }}, minmax(0, 1fr))">
                                            @foreach($groups as $groupName => $links)
                                                <div class="gx-mega-col" style="--col: {{ $loop->index % 4 }}">
                                                    <p class="mb-2 flex items-center gap-2 px-2.5 text-xs font-semibold text-ink"><span class="gx-mega-dot" aria-hidden="true"></span>{{ $groupName }}</p>
                                                    <ul class="{{ $single ? 'grid grid-cols-4 gap-x-8 gap-y-0.5' : 'space-y-0.5' }}">
                                                        @foreach($links as $child)
                                                            <li>@include('partials.mega-link', ['link' => $child])</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endforeach
                                        </div>
                                        @endif
                                        <div class="gx-mega-foot flex items-center justify-between gap-6 px-2.5 text-xs">
                                            <span class="text-muted">{{ $isCatalog ? __('promo.mega.'.$item->source.'_help') : __('site.nav.mega_help') }}</span>
                                            <span class="flex shrink-0 items-center gap-6">
                                                @if($isCatalog)
                                                    @foreach($aside->slice(1) as $child)<a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="text-ink/80 hover:text-ink">{{ $child->tr('label') }}</a>@endforeach
                                                    @if($lead)<a href="{{ $lead->href() }}" class="group/all inline-flex items-center gap-1.5 font-semibold text-primary">{{ $lead->tr('label') }} <span class="transition group-hover/all:translate-x-0.5" aria-hidden="true">→</span></a>@endif
                                                    <a href="{{ url('/contact') }}" class="font-semibold text-ink">{{ __('promo.mega.contact') }} →</a>
                                                @else
                                                    @if($p = setting('general.phone'))<a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $p) }}" class="inline-flex items-center gap-1.5 text-ink/80 hover:text-ink"><x-site.icon name="phone" class="h-4 w-4" />{{ bn_digits($p) }}</a>@endif
                                                    <a href="{{ url('/get-a-quote') }}" class="font-semibold text-ink">{{ __('site.nav.cta') }} →</a>
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif
                       class="gx-nav my-auto px-3.5 py-2 text-sm font-semibold text-ink transition hover:text-primary {{ $active($item) ? 'is-active text-primary' : '' }}">{{ $item->tr('label') }}</a>
                @endif
            @endforeach
        </nav>

        {{-- Right side: search (product pages only), language & theme, the customer account, and the call to action --}}
        <div class="flex items-center justify-end gap-1">
            @if($onProducts)
                <button type="button" data-search-open class="gx-icon-btn" aria-label="{{ __('site.search.open') }}" title="{{ __('site.search.title') }}">
                    <x-site.icon name="magnifying-glass" class="h-[19px] w-[19px]" />
                </button>
            @endif
            <details class="relative hidden lg:block" data-pop>
                <summary class="gx-icon-btn w-auto gap-1.5 px-3 text-xs font-semibold" aria-label="{{ __('site.nav.settings') }}" title="{{ __('site.nav.settings') }}">
                    <x-site.icon name="globe-alt" class="h-[18px] w-[18px]" />{{ app()->getLocale() === 'bn' ? 'বাং' : 'EN' }}
                    <x-site.icon name="chevron-down" class="h-4 w-4 opacity-60" />
                </summary>
                <div class="gx-pop absolute right-0 top-full mt-3 w-72 rounded-[10px] border border-line bg-paper p-2 shadow-[0_24px_48px_-20px_rgba(0,0,0,.28)]">
                    <p class="px-3 pb-1.5 pt-2 text-xs font-medium text-muted">{{ __('site.nav.language') }}</p>
                    <div class="grid grid-cols-2 gap-1 px-1">
                        @foreach(config('geckox.locales') as $code => $l)
                            <a href="{{ localized_url($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" @if(app()->getLocale() === $code) aria-current="true" @endif
                               class="rounded-md px-3 py-2 text-center text-sm font-medium transition {{ app()->getLocale() === $code ? 'bg-ink text-paper' : 'text-ink/80 hover:bg-surface' }}">{{ $l['native'] === 'বাংলা' ? 'বাংলা' : 'English' }}</a>
                        @endforeach
                    </div>
                    <p class="px-3 pb-1.5 pt-4 text-xs font-medium text-muted">{{ __('site.nav.appearance') }}</p>
                    <button type="button" data-theme-toggle aria-pressed="false" class="mx-1 flex w-[calc(100%-.5rem)] items-center justify-between rounded-md px-3 py-2 text-sm font-medium text-ink/80 transition hover:bg-surface">
                        <span class="flex items-center gap-2.5"><x-site.icon name="moon" class="theme-icon-light h-[18px] w-[18px]" /><x-site.icon name="sun" class="theme-icon-dark h-[18px] w-[18px]" /><span class="theme-icon-light">{{ __('site.nav.dark_mode') }}</span><span class="theme-icon-dark">{{ __('site.nav.light_mode') }}</span></span>
                        <span class="gx-switch" aria-hidden="true"></span>
                    </button>
                </div>
            </details>

            {{-- Customer account: an icon only (its name is in the tooltip and for screen readers) --}}
            <details class="relative" data-pop>
                <summary class="gx-icon-btn gx-acct" aria-label="{{ auth()->check() ? __('site.nav.account') : __('site.nav.customer_login') }}" title="{{ __('site.nav.customer_login') }}">
                    @auth
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-ink text-xs font-bold text-paper">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    @else
                        <x-site.icon name="user-circle" class="h-6 w-6" />
                    @endauth
                </summary>
                <div class="gx-pop absolute right-0 top-full mt-3 w-[19rem] rounded-[10px] border border-line bg-paper p-2 shadow-[0_24px_48px_-20px_rgba(0,0,0,.28)]">
                    @auth
                        <div class="px-3 pb-2 pt-2.5">
                            <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="border-t border-line pt-1.5">
                            @foreach([['account.dashboard', 'squares-2x2', 'site.nav.acc_home'], ...array_map(fn ($list) => $list === 'licenses' ? ['portal.licenses', 'key', 'site.nav.acc_licenses'] : ['portal.subscriptions', 'arrow-path', 'site.nav.acc_subscriptions'], auth()->user()->portalLists()), ['portal.orders', 'receipt-percent', 'site.nav.acc_orders'], ['portal.support', 'lifebuoy', 'site.nav.acc_support']] as [$r, $ic, $lb])
                                @if(\Illuminate\Support\Facades\Route::has($r))
                                    <a href="{{ route($r) }}" class="flex items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium text-ink/85 transition hover:bg-surface hover:text-ink"><x-site.icon :name="$ic" class="h-[18px] w-[18px] text-muted" />{{ __($lb) }}</a>
                                @endif
                            @endforeach
                            <form method="post" action="{{ route('logout') }}" class="mt-1 border-t border-line pt-1.5">@csrf
                                <button class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-sm font-medium text-muted transition hover:bg-surface hover:text-ink"><x-site.icon name="arrow-right-start-on-rectangle" class="h-[18px] w-[18px]" />{{ __('site.nav.sign_out') }}</button>
                            </form>
                        </div>
                    @else
                        <div class="px-3 pb-3 pt-2.5">
                            <p class="text-sm font-semibold text-ink">{{ __('site.nav.account_title') }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('site.nav.account_text') }}</p>
                        </div>
                        <div class="grid gap-1.5 px-1 pb-1">
                            <a href="{{ route('login') }}" class="btn btn-dark btn-sm w-full">{{ __('site.nav.sign_in') }}</a>
                            <a href="{{ route('register') }}" class="btn btn-ghost btn-sm w-full">{{ __('site.nav.sign_up') }}</a>
                        </div>
                        <p class="px-3 pb-2 pt-2 text-xs leading-snug text-muted">{{ __('site.nav.account_new') }}</p>
                    @endauth
                </div>
            </details>
            <a href="{{ url('/get-a-quote') }}" class="btn btn-dark btn-sm ml-1.5 hidden !px-4 sm:inline-flex">{{ __('site.nav.cta') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
            <button class="gx-menu-btn lg:hidden" data-toggle="#mobile-nav" data-lock aria-expanded="false" aria-controls="mobile-nav" aria-label="{{ __('site.nav.menu') }}">
                <svg class="h-[26px] w-[26px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

</header>

{{-- Mobile menu: a full-screen sheet in the visitor's theme (light or dark). Top level in large type; a section slides in with its categories. --}}
@php($wa = setting('general.whatsapp'))
<div id="mobile-nav" hidden data-mnav class="fixed inset-0 z-50 flex flex-col bg-paper text-ink lg:hidden">
    <div class="container-x relative flex h-[68px] shrink-0 items-center justify-between">
        <x-site.logo />
        <button class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line text-ink transition hover:border-ink" data-toggle="#mobile-nav" data-lock aria-label="{{ __('site.nav.close') }}">
            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <div class="relative flex-1 overflow-clip">{{-- clip, not hidden: a hidden box can still be scrolled sideways by a tap, which cut off the text --}}
        {{-- Level 1 --}}
        <div class="mnav-root absolute inset-0 overflow-y-auto overscroll-contain">
            <div class="container-x pb-6">
                @if($onProducts)
                <form action="{{ route('search') }}" method="get" role="search" class="mnav-item mt-2 flex items-center gap-2.5 rounded-md border border-line bg-surface px-4 focus-within:border-ink" style="--i:0">
                    <x-site.icon name="magnifying-glass" class="h-4 w-4 text-muted" />
                    <input type="search" name="q" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent py-3 text-sm text-ink placeholder:text-muted focus:outline-none">
                </form>
                @endif

                <ul class="mt-6">
                    @foreach($menu as $i => $item)
                        <li class="mnav-item border-b border-line" style="--i:{{ $i + 1 }}">
                            @if($item->children->isNotEmpty())
                                <button type="button" data-drill="#mnav-{{ $item->id }}" class="group flex w-full items-center gap-4 py-[18px] text-left">
                            @else
                                <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif class="group flex w-full items-center gap-4 py-[18px]">
                            @endif
                                <span class="w-6 font-mono text-xs tabular-nums text-muted/70">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="flex-1 font-display text-[26px] font-semibold leading-none tracking-tight {{ $active($item) ? 'text-primary' : '' }}">{{ $item->tr('label') }}</span>
                                @if($item->children->isNotEmpty())
                                    <span class="font-mono text-xs text-muted">{{ bn_digits($item->children->count()) }}</span>
                                    <svg class="h-4 w-4 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7.3 5.3a1 1 0 0 1 1.4 0l4 4a1 1 0 0 1 0 1.4l-4 4a1 1 0 1 1-1.4-1.4L10.6 10 7.3 6.7a1 1 0 0 1 0-1.4Z"/></svg>
                                @else
                                    <svg class="h-4 w-4 -rotate-45 text-muted/70 transition group-hover:text-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 10a1 1 0 0 1 1-1h9.6l-3.3-3.3a1 1 0 1 1 1.4-1.4l5 5a1 1 0 0 1 0 1.4l-5 5a1 1 0 0 1-1.4-1.4l3.3-3.3H4a1 1 0 0 1-1-1Z"/></svg>
                                @endif
                            @if($item->children->isNotEmpty())</button>@else</a>@endif
                        </li>
                    @endforeach
                </ul>

                <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="mnav-item btn btn-ghost mt-7 w-full !justify-start gap-3 !py-3.5 !text-base" style="--i:{{ $menu->count() + 1 }}"><x-site.icon name="user-circle" class="h-5 w-5" /> <span class="flex-1 text-left">{{ auth()->check() ? __('site.nav.account') : __('site.nav.customer_login') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                <div class="mnav-item mt-5 flex items-center justify-end text-sm text-muted" style="--i:{{ $menu->count() + 2 }}">
                    <span class="flex items-center gap-2">
                        <button type="button" data-theme-toggle aria-pressed="false" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line text-ink/80" aria-label="{{ __('site.nav.theme') }}"><x-site.icon name="moon" class="theme-icon-light h-5 w-5 shrink-0" /><x-site.icon name="sun" class="theme-icon-dark h-5 w-5 shrink-0" /></button>
                        @include('partials.lang-switch')
                    </span>
                </div>
            </div>
        </div>

        {{-- Level 2: one sliding panel per section --}}
        @foreach($menu->filter(fn ($m) => $m->children->isNotEmpty()) as $item)
            @php(['groups' => $groups, 'aside' => $aside] = $mega($item))
            <div id="mnav-{{ $item->id }}" class="mnav-panel absolute inset-0 overflow-y-auto overscroll-contain" aria-hidden="true">
                <div class="container-x pb-8">
                    <button type="button" data-drill-back class="mt-1 inline-flex items-center gap-1.5 rounded-full py-2 pr-3 text-xs text-muted transition hover:text-ink">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M12.7 5.3a1 1 0 0 1 0 1.4L9.4 10l3.3 3.3a1 1 0 1 1-1.4 1.4l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 0Z"/></svg>
                        {{ __('site.nav.back') }}
                    </button>
                    @if($item->source === 'products')
                        {{-- Products on a phone: the categories as four compact buttons, under them only the chosen one. A niche is a small coloured
                             label, its products stand under it in larger dark type, so the two are never mistaken for each other. --}}
                        <div class="mt-1 flex items-baseline justify-between gap-4">
                            <p class="font-display text-[26px] font-semibold leading-none tracking-tight">{{ $item->tr('label') }}</p>
                            @if($lead = $aside->first())<a href="{{ $lead->href() }}" class="shrink-0 py-1 text-sm font-semibold text-primary">{{ $lead->tr('label') }} <span aria-hidden="true">→</span></a>@endif
                        </div>
                        <div data-mega-tabs>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                @foreach($groups as $groupName => $links)
                                    @php($first = $links->first())
                                    <button type="button" data-mega-tab="mmega-{{ $item->id }}-{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="gx-mtab {{ $loop->first ? 'is-active' : '' }}">
                                        <x-site.icon :name="$first->section_icon ?: 'squares-2x2'" class="h-[18px] w-[18px] shrink-0" />
                                        <span class="min-w-0 flex-1">{{ $groupName }}</span>
                                        <span class="gx-mtab-n">{{ $first->section_url && ! $first->section_count ? __('site.products_menu.soon_short') : bn_digits($first->section_count ?: $links->count()) }}</span>
                                    </button>
                                @endforeach
                            </div>
                            @foreach($groups as $groupName => $links)
                                <div id="mmega-{{ $item->id }}-{{ $loop->index }}" class="gx-mpane {{ $loop->first ? 'is-active' : '' }}" role="group" aria-label="{{ $groupName }}">
                                    @if($links->first()->section_url && ! $links->first()->section_count)
                                        <p class="text-base font-semibold text-ink">{{ $links->first()->tr('label') }}</p>
                                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ $links->first()->tr('description') }}</p>
                                        <a href="{{ url('/contact') }}" class="mt-3 inline-block py-1 text-sm font-semibold text-primary">{{ $links->first()->tr('meta') }} →</a>
                                    @else
                                        @foreach($links->groupBy(fn ($c) => $c->tr('niche')) as $nicheName => $own)
                                            <div class="gx-mniche">
                                                @if($nicheName !== '')<p><x-site.icon :name="$own->first()->niche_icon ?: 'squares-2x2'" class="h-3.5 w-3.5 shrink-0" />{{ $nicheName }}</p>@endif
                                                @foreach($own as $child)
                                                    <a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif>
                                                        <span class="min-w-0 flex-1">{{ $child->tr('label') }}</span>
                                                        @if($b = $child->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-xs font-bold uppercase text-dark">{{ $b }}</span>@endif
                                                        <x-site.icon name="chevron-right" class="h-3.5 w-3.5 shrink-0 text-muted/60" />
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                    <p class="mt-3 font-display text-[34px] font-semibold leading-none tracking-tight">{{ $item->tr('label') }}</p>
                    @if($lead = $aside->first())
                        <a href="{{ $lead->href() }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">{{ $lead->tr('label') }} <span aria-hidden="true">→</span></a>
                    @endif

                    @foreach($groups as $groupName => $links)
                        <section class="mt-8">
                            <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[.16em] text-muted">{{ $groupName }}<span class="h-px flex-1 bg-line"></span></p>
                            <ul class="mt-1">
                                @foreach($links as $child)
                                    <li class="border-b border-line last:border-0">
                                        <a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="group flex items-center gap-3.5 py-3.5">
                                            <x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-[18px] w-[18px] shrink-0 text-muted transition group-hover:text-primary" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-base font-medium leading-snug text-ink group-hover:text-primary">{{ $child->tr('label') }}</span>
                                            </span>
                                            @if($b = $child->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-xs font-bold uppercase text-dark">{{ $b }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                    @endif

                    @if($aside->count() > 1)
                        <div class="mt-8 grid gap-2">
                            @foreach($aside->slice(1) as $child)
                                <a href="{{ $child->href() }}" class="flex items-center justify-between rounded-md border border-line bg-surface px-4 py-3.5 text-sm font-medium transition hover:border-ink/40">
                                    <span class="flex items-center gap-3"><x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-[18px] w-[18px] text-primary" /> {{ $child->tr('label') }}</span>
                                    <span class="text-muted" aria-hidden="true">→</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-10 bg-gradient-to-t from-paper to-transparent"></div>
    </div>

    {{-- Pinned actions --}}
    <div class="container-x relative grid shrink-0 grid-cols-2 gap-2 border-t border-line pb-[max(1rem,env(safe-area-inset-bottom))] pt-4">
        <a href="{{ url('/get-a-quote') }}" class="btn btn-dark justify-center">{{ __('site.nav.cta') }}</a>
        @if($wa)
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $wa) }}" target="_blank" rel="noopener" class="btn btn-ghost justify-center"><x-site.icon name="chat-bubble-left-right" class="h-4 w-4" /> WhatsApp</a>
        @elseif($p = setting('general.phone'))
            <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $p) }}" class="btn btn-ghost justify-center"><x-site.icon name="phone" class="h-4 w-4" /> {{ __('site.footer.call') }}</a>
        @endif
    </div>
</div>

@if($onProducts)
{{-- Site search: a native dialog, results load as you type (falls back to the /search page without JS) --}}
<dialog id="site-search" class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-dark/50 backdrop:backdrop-blur-sm sm:mx-auto sm:mt-[10vh] sm:h-auto sm:max-w-2xl" aria-label="{{ __('site.search.title') }}">
    <div class="flex h-full flex-col overflow-hidden bg-surface sm:h-auto sm:rounded-[10px] sm:border sm:border-line sm:shadow-2xl">
        <form action="{{ route('search') }}" method="get" role="search" class="flex items-center gap-3 border-b border-line px-4">
            <x-site.icon name="magnifying-glass" class="h-5 w-5 shrink-0 text-muted" />
            <input type="search" name="q" data-search-input autocomplete="off" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent py-4 text-base focus:outline-none sm:text-lg">
            <button type="button" data-search-close class="rounded-md border border-line px-2 py-1 text-xs text-muted hover:text-ink">{{ __('site.search.close') }}</button>
        </form>
        <div class="max-h-[60vh] flex-1 overflow-y-auto p-2" data-search-results data-none="{{ __('site.search.none', ['q' => '__Q__']) }}">
            <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-[.12em] text-muted">{{ __('site.search.popular') }}</p>
            @foreach($menu->flatMap->children->filter(fn ($c) => $c->tr('group') !== '')->take(6) as $child)
                <a href="{{ $child->href() }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-paper">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"><x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-4 w-4" /></span>
                    <span class="text-sm font-medium">{{ $child->tr('label') }}</span>
                </a>
            @endforeach
        </div>
    </div>
</dialog>
@endif
