@php
    $menu = \App\Support\Menu::get('header');
    // Split each dropdown into category columns (items with a category) and a highlight column (items without one).
    $mega = fn ($item) => [
        'groups' => $item->children->filter(fn ($c) => $c->tr('group') !== '')->groupBy(fn ($c) => $c->tr('group')),
        'aside' => $item->children->filter(fn ($c) => $c->tr('group') === '')->values(),
    ];
    $active = fn ($item) => request()->url() === $item->href() || $item->children->contains(fn ($c) => request()->url() === $c->href());
    // One recent project per division for the menu's "from our work" column (plain arrays, cached for ten minutes).
    $work = \Illuminate\Support\Facades\Cache::remember('geckox.menu.work.'.app()->getLocale(), 600, function () {
        try {
            return \App\Models\Project::active()->get()->groupBy('division')->map(fn ($g) => [
                'url' => $g->first()->url(), 'title' => $g->first()->tr('title'), 'client' => $g->first()->client,
                'industry' => $g->first()->tr('industry'), 'cover' => $g->first()->cover ? media($g->first()->cover) : null,
                'value' => $g->first()->results[0]['value'] ?? null, 'label' => t($g->first()->results[0]['label'] ?? null),
            ])->all();
        } catch (\Throwable) {
            return [];
        }
    });
    $division = fn ($item) => collect(['studio', 'technology'])->first(fn ($k) => str_contains((string) $item->url, $k));
@endphp
@if($msg = t(setting('general.announcement')))
    <div class="band-pine text-[13px]">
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
                        <button type="button" class="gx-nav flex items-center gap-1 px-3.5 py-2 text-[15px] font-medium transition group-hover/mm:text-ink group-focus-within/mm:text-ink {{ $active($item) ? 'text-ink is-active' : 'text-ink/70' }}" aria-haspopup="true" aria-expanded="false">
                            {{ $item->tr('label') }}
                            <svg class="h-3.5 w-3.5 opacity-60 transition group-hover/mm:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>

                        {{-- Mega panel: what this section is (left), its links in groups, one recent project (right), and a help line --}}
                        @php($lead = $aside->first())
                        @php($case = ($k = $division($item)) ? ($work[$k] ?? null) : null)
                        <div class="invisible absolute inset-x-0 top-full -translate-y-1 opacity-0 transition duration-200 group-hover/mm:visible group-hover/mm:translate-y-0 group-hover/mm:opacity-100 group-focus-within/mm:visible group-focus-within/mm:translate-y-0 group-focus-within/mm:opacity-100">
                            <div class="border-y border-line bg-paper shadow-[0_24px_40px_-28px_rgba(0,0,0,.3)]">
                                <div class="container-x grid gap-8 py-9" style="grid-template-columns: 210px repeat({{ max(1, $groups->count()) }}, minmax(0, 1fr)) {{ $case ? '220px' : '' }}">
                                    <div class="border-r border-line pr-7">
                                        <p class="font-display text-[26px] font-semibold leading-tight text-ink" style="letter-spacing:-.02em">{{ $item->tr('label') }}</p>
                                        @if($lead && ($desc = $lead->tr('description')))<p class="mt-3 text-[14px] leading-relaxed text-muted">{{ $desc }}</p>@endif
                                        @if($lead)
                                            <a href="{{ $lead->href() }}" class="group/lead mt-5 inline-flex items-center gap-1.5 text-[14px] font-semibold text-primary">{{ $lead->tr('label') }} <span class="transition group-hover/lead:translate-x-0.5" aria-hidden="true">→</span></a>
                                        @endif
                                        @if($aside->count() > 1)
                                            <ul class="mt-5 space-y-2.5 border-t border-line pt-5">
                                                @foreach($aside->slice(1) as $child)
                                                    <li><a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="text-[14px] text-ink/75 transition hover:text-ink">{{ $child->tr('label') }}</a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                    @foreach($groups as $groupName => $links)
                                        <div>
                                            <p class="mb-2 px-2.5 text-[13px] font-semibold text-muted">{{ $groupName }}</p>
                                            <ul class="space-y-0.5">
                                                @foreach($links as $child)
                                                    <li>@include('partials.mega-link', ['link' => $child])</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                    @if($case)
                                        <a href="{{ $case['url'] }}" class="group/case block">
                                            <p class="text-[13px] font-semibold text-muted">{{ __('site.nav.from_work') }}</p>
                                            <span class="band-pine mt-3 flex aspect-[4/3] flex-col justify-between overflow-hidden rounded-xl p-5">
                                                @if($case['cover'])
                                                    <img src="{{ $case['cover'] }}" alt="" loading="lazy" class="-m-5 h-[calc(100%+2.5rem)] w-[calc(100%+2.5rem)] max-w-none object-cover">
                                                @else
                                                    <span class="text-[12.5px] text-muted">{{ $case['industry'] }}</span>
                                                    <span class="font-display text-[1.6rem] font-semibold leading-none text-spark" style="letter-spacing:-.03em">{{ $case['client'] }}</span>
                                                @endif
                                            </span>
                                            <span class="mt-3 block text-[14.5px] font-semibold leading-snug text-ink decoration-1 underline-offset-4 group-hover/case:underline">{{ $case['title'] }}</span>
                                            @if($case['value'])<span class="mt-1 block text-[13px] text-muted"><span class="font-semibold text-primary">{{ bn_digits($case['value']) }}</span> {{ $case['label'] }}</span>@endif
                                        </a>
                                    @endif
                                </div>
                                <div class="border-t border-line bg-surface">
                                    <div class="container-x flex items-center justify-between gap-6 py-3.5 text-[13.5px]">
                                        <span class="text-muted">{{ __('site.nav.mega_help') }}</span>
                                        <span class="flex items-center gap-6">
                                            @if($p = setting('general.phone'))<a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $p) }}" class="inline-flex items-center gap-1.5 text-ink/80 hover:text-ink"><x-site.icon name="phone" class="h-4 w-4" />{{ bn_digits($p) }}</a>@endif
                                            <a href="{{ url('/get-a-quote') }}" class="font-semibold text-ink">{{ __('site.nav.cta') }} →</a>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif
                       class="gx-nav my-auto px-3.5 py-2 text-[15px] font-medium transition hover:text-ink {{ $active($item) ? 'text-ink is-active' : 'text-ink/70' }}">{{ $item->tr('label') }}</a>
                @endif
            @endforeach
        </nav>

        {{-- Right side kept quiet: search, one small menu for language / theme / account, and the call to action --}}
        <div class="flex items-center justify-end gap-1.5">
            <button type="button" data-search-open class="gx-icon-btn" aria-label="{{ __('site.search.open') }}" title="{{ __('site.search.title') }}">
                <x-site.icon name="magnifying-glass" class="h-[19px] w-[19px]" />
            </button>
            <details class="relative hidden lg:block" data-pop>
                <summary class="gx-icon-btn w-auto gap-1.5 px-3 text-[13.5px] font-semibold" aria-label="{{ __('site.nav.settings') }}">
                    <x-site.icon name="globe-alt" class="h-[18px] w-[18px]" />{{ app()->getLocale() === 'bn' ? 'বাং' : 'EN' }}
                    <x-site.icon name="chevron-down" class="h-3.5 w-3.5 opacity-60" />
                </summary>
                <div class="gx-pop absolute right-0 top-full mt-3 w-72 rounded-2xl border border-line bg-paper p-2 shadow-[0_24px_48px_-20px_rgba(0,0,0,.28)]">
                    <p class="px-3 pb-1.5 pt-2 text-[12.5px] font-medium text-muted">{{ __('site.nav.language') }}</p>
                    <div class="grid grid-cols-2 gap-1 px-1">
                        @foreach(config('geckox.locales') as $code => $l)
                            <a href="{{ localized_url($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" @if(app()->getLocale() === $code) aria-current="true" @endif
                               class="rounded-xl px-3 py-2 text-center text-[14px] font-medium transition {{ app()->getLocale() === $code ? 'bg-ink text-paper' : 'text-ink/80 hover:bg-surface' }}">{{ $l['native'] === 'বাংলা' ? 'বাংলা' : 'English' }}</a>
                        @endforeach
                    </div>
                    <p class="px-3 pb-1.5 pt-4 text-[12.5px] font-medium text-muted">{{ __('site.nav.appearance') }}</p>
                    <button type="button" data-theme-toggle aria-pressed="false" class="mx-1 flex w-[calc(100%-.5rem)] items-center justify-between rounded-xl px-3 py-2 text-[14px] font-medium text-ink/80 transition hover:bg-surface">
                        <span class="flex items-center gap-2.5"><x-site.icon name="moon" class="theme-icon-light h-[18px] w-[18px]" /><x-site.icon name="sun" class="theme-icon-dark h-[18px] w-[18px]" /><span class="theme-icon-light">{{ __('site.nav.dark_mode') }}</span><span class="theme-icon-dark">{{ __('site.nav.light_mode') }}</span></span>
                        <span class="gx-switch" aria-hidden="true"></span>
                    </button>
                    <div class="mx-1 mt-2 border-t border-line pt-2">
                        <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-[14px] font-medium text-ink/80 transition hover:bg-surface">
                            <x-site.icon name="user-circle" class="h-[18px] w-[18px]" />{{ auth()->check() ? __('site.nav.account') : __('site.nav.login') }}
                        </a>
                    </div>
                </div>
            </details>
            <a href="{{ url('/get-a-quote') }}" class="btn btn-dark btn-sm ml-1.5 hidden !rounded-full !px-4 sm:inline-flex">{{ __('site.nav.cta') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
            <button class="gx-icon-btn lg:hidden" data-toggle="#mobile-nav" data-lock aria-expanded="false" aria-controls="mobile-nav" aria-label="{{ __('site.nav.menu') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg>
            </button>
        </div>
    </div>

</header>

{{-- Mobile menu: a dark full-screen sheet. Top level in large type; a section slides in with its categories. --}}
@php($wa = setting('general.whatsapp'))
<div id="mobile-nav" hidden data-mnav class="fixed inset-0 z-50 flex flex-col bg-dark text-paper lg:hidden">
    <div class="container-x relative flex h-[68px] shrink-0 items-center justify-between">
        <x-site.logo :dark="true" />
        <button class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/15 text-paper transition hover:border-paper" data-toggle="#mobile-nav" data-lock aria-label="{{ __('site.nav.close') }}">
            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <div class="relative flex-1 overflow-hidden">
        {{-- Level 1 --}}
        <div class="mnav-root absolute inset-0 overflow-y-auto overscroll-contain">
            <div class="container-x pb-6">
                <form action="{{ route('search') }}" method="get" role="search" class="mnav-item mt-2 flex items-center gap-2.5 rounded-full border border-white/12 bg-white/[0.04] px-4 focus-within:border-accent" style="--i:0">
                    <x-site.icon name="magnifying-glass" class="h-4 w-4 text-paper/45" />
                    <input type="search" name="q" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent py-3 text-[15px] text-paper placeholder:text-paper/35 focus:outline-none">
                </form>

                <ul class="mt-6">
                    @foreach($menu as $i => $item)
                        <li class="mnav-item border-b border-white/[0.08]" style="--i:{{ $i + 1 }}">
                            @if($item->children->isNotEmpty())
                                <button type="button" data-drill="#mnav-{{ $item->id }}" class="group flex w-full items-center gap-4 py-[18px] text-left">
                            @else
                                <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif class="group flex w-full items-center gap-4 py-[18px]">
                            @endif
                                <span class="w-6 font-mono text-[11px] tabular-nums text-paper/30">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="flex-1 font-display text-[26px] font-semibold leading-none tracking-tight {{ $active($item) ? 'text-accent' : '' }}">{{ $item->tr('label') }}</span>
                                @if($item->children->isNotEmpty())
                                    <span class="font-mono text-[11px] text-paper/35">{{ bn_digits($item->children->count()) }}</span>
                                    <svg class="h-4 w-4 text-paper/40 transition group-hover:translate-x-0.5 group-hover:text-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7.3 5.3a1 1 0 0 1 1.4 0l4 4a1 1 0 0 1 0 1.4l-4 4a1 1 0 1 1-1.4-1.4L10.6 10 7.3 6.7a1 1 0 0 1 0-1.4Z"/></svg>
                                @else
                                    <svg class="h-4 w-4 -rotate-45 text-paper/25 transition group-hover:text-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 10a1 1 0 0 1 1-1h9.6l-3.3-3.3a1 1 0 1 1 1.4-1.4l5 5a1 1 0 0 1 0 1.4l-5 5a1 1 0 0 1-1.4-1.4l3.3-3.3H4a1 1 0 0 1-1-1Z"/></svg>
                                @endif
                            @if($item->children->isNotEmpty())</button>@else</a>@endif
                        </li>
                    @endforeach
                </ul>

                <div class="mnav-item mt-6 flex items-center justify-between text-[13px] text-paper/55" style="--i:{{ $menu->count() + 1 }}">
                    <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="inline-flex items-center gap-2 transition hover:text-paper"><x-site.icon name="user-circle" class="h-4 w-4" /> {{ __('site.nav.account') }}</a>
                    <span class="flex items-center gap-2">
                        <button type="button" data-theme-toggle aria-pressed="false" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/15 text-paper/70" aria-label="{{ __('site.nav.theme') }}"><x-site.icon name="moon" class="theme-icon-light h-4 w-4" /><x-site.icon name="sun" class="theme-icon-dark h-4 w-4" /></button>
                        @include('partials.lang-switch', ['class' => '!border-white/15 [&_a]:!text-paper/60 [&_a[aria-current]]:!bg-paper [&_a[aria-current]]:!text-ink'])
                    </span>
                </div>
            </div>
        </div>

        {{-- Level 2: one sliding panel per section --}}
        @foreach($menu->filter(fn ($m) => $m->children->isNotEmpty()) as $item)
            @php(['groups' => $groups, 'aside' => $aside] = $mega($item))
            <div id="mnav-{{ $item->id }}" class="mnav-panel absolute inset-0 overflow-y-auto overscroll-contain" aria-hidden="true">
                <div class="container-x pb-8">
                    <button type="button" data-drill-back class="mt-1 inline-flex items-center gap-1.5 rounded-full py-2 pr-3 text-[13px] text-paper/60 transition hover:text-paper">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M12.7 5.3a1 1 0 0 1 0 1.4L9.4 10l3.3 3.3a1 1 0 1 1-1.4 1.4l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 0Z"/></svg>
                        {{ __('site.nav.back') }}
                    </button>
                    <p class="mt-3 font-display text-[34px] font-semibold leading-none tracking-tight">{{ $item->tr('label') }}</p>
                    @if($lead = $aside->first())
                        <a href="{{ $lead->href() }}" class="mt-3 inline-flex items-center gap-1.5 text-[14px] text-accent">{{ $lead->tr('label') }} <span aria-hidden="true">→</span></a>
                    @endif

                    @foreach($groups as $groupName => $links)
                        <section class="mt-8">
                            <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[.16em] text-paper/40">{{ $groupName }}<span class="h-px flex-1 bg-white/[0.08]"></span></p>
                            <ul class="mt-1">
                                @foreach($links as $child)
                                    <li class="border-b border-white/[0.07] last:border-0">
                                        <a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="group flex items-center gap-3.5 py-3.5">
                                            <x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-[18px] w-[18px] shrink-0 text-paper/40 transition group-hover:text-accent" />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[16px] font-medium leading-snug text-paper/90 group-hover:text-paper">{{ $child->tr('label') }}</span>
                                                @if($m = $child->tr('meta'))<span class="mt-0.5 block text-[12px] text-paper/40">{{ $m }}</span>@endif
                                            </span>
                                            @if($b = $child->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-[10px] font-bold uppercase text-dark">{{ $b }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach

                    @if($aside->count() > 1)
                        <div class="mt-8 grid gap-2">
                            @foreach($aside->slice(1) as $child)
                                <a href="{{ $child->href() }}" class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3.5 text-[15px] font-medium transition hover:border-accent/50">
                                    <span class="flex items-center gap-3"><x-site.icon :name="$child->icon ?: 'arrow-right'" class="h-[18px] w-[18px] text-accent" /> {{ $child->tr('label') }}</span>
                                    <span class="text-paper/40" aria-hidden="true">→</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-10 bg-gradient-to-t from-dark to-transparent"></div>
    </div>

    {{-- Pinned actions --}}
    <div class="container-x relative grid shrink-0 grid-cols-2 gap-2 border-t border-white/10 pb-[max(1rem,env(safe-area-inset-bottom))] pt-4">
        <a href="{{ url('/get-a-quote') }}" class="btn btn-accent justify-center">{{ __('site.nav.cta') }}</a>
        @if($wa)
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $wa) }}" target="_blank" rel="noopener" class="btn btn-ghost-light justify-center"><x-site.icon name="chat-bubble-left-right" class="h-4 w-4" /> WhatsApp</a>
        @elseif($p = setting('general.phone'))
            <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $p) }}" class="btn btn-ghost-light justify-center"><x-site.icon name="phone" class="h-4 w-4" /> {{ __('site.footer.call') }}</a>
        @endif
    </div>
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
