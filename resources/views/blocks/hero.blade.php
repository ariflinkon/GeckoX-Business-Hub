@php
    $style = $d['style'] ?? 'split';
    $division = $d['division'] ?? null;
    $points = collect($d['points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter();
@endphp
@if($style === 'home')
@php
    // Three ways in: the visitor picks a door at a glance. Counts come from the catalog, so they never go stale.
    $doors = [
        ['url' => '/studio', 'icon' => 'megaphone', 'title' => division_name('studio'), 'line' => t($d['studio_line'] ?? null),
            'count' => \App\Models\Service::active()->where('division', 'studio')->count(), 'unit' => 'site.home.services'],
        ['url' => '/technology', 'icon' => 'code-bracket', 'title' => division_name('technology'), 'line' => t($d['technology_line'] ?? null),
            'count' => \App\Models\Service::active()->where('division', 'technology')->count(), 'unit' => 'site.home.services'],
        ['url' => '/products', 'icon' => 'cube', 'title' => __('site.pages.products'), 'line' => t($d['products_line'] ?? null),
            'count' => \App\Models\Product::active()->where('type', 'saas')->count(), 'unit' => 'site.home.products'],
    ];
@endphp
<section class="border-b border-line">
    <div class="container-x pt-12 pb-12 md:pt-20 md:pb-16">
        <div class="grid gap-12 lg:grid-cols-[1.3fr_1fr] lg:items-center lg:gap-16">
            <div>
                @if($e = t($d['eyebrow'] ?? null))
                    <p class="reveal inline-flex items-center gap-2 text-[13px] font-medium text-muted"><span class="h-1.5 w-1.5 rounded-full bg-primary"></span>{{ $e }}</p>
                @endif
                <h1 class="reveal mt-5 font-display font-semibold tracking-tight {{ is_bn() ? 'text-[2.3rem] leading-[1.15] sm:text-5xl lg:text-[3.3rem]' : 'text-[2.6rem] leading-[1.02] sm:text-6xl lg:text-[4.6rem]' }}" style="letter-spacing:-.035em">
                    {!! nl2br(e(t($d['heading'] ?? null))) !!}
                </h1>
                @if($s = t($d['subheading'] ?? null))
                    <p class="reveal mt-6 max-w-xl text-lg leading-relaxed text-muted md:text-[1.2rem]">{{ $s }}</p>
                @endif
                <div class="reveal mt-8 flex flex-wrap gap-3">
                    <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" variant="dark" />
                    <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" variant="ghost" />
                </div>
            </div>

            <nav class="reveal overflow-hidden rounded-[var(--gx-radius)] border border-line bg-surface" aria-label="{{ __('site.home.doors') }}">
                <p class="border-b border-line px-5 py-3.5 text-[12px] font-semibold uppercase tracking-[.12em] text-muted">{{ __('site.home.doors') }}</p>
                @foreach($doors as $i => $door)
                    <a href="{{ url($door['url']) }}" class="group flex items-center gap-4 px-5 py-5 transition hover:bg-paper {{ $loop->last ? '' : 'border-b border-line' }}">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg {{ $i === 0 ? 'bg-ink text-paper' : 'border border-line text-ink' }}"><x-site.icon :name="$door['icon']" class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                                <span class="font-display text-[17px] font-semibold text-ink">{{ $door['title'] }}</span>
                                @if($door['count'])<span class="font-mono text-[11.5px] text-muted">{{ __($door['unit'], ['count' => bn_digits($door['count'])]) }}</span>@endif
                            </span>
                            @if($door['line'])<span class="mt-0.5 block text-[14px] leading-snug text-muted">{{ $door['line'] }}</span>@endif
                        </span>
                        <span class="text-muted transition group-hover:translate-x-0.5 group-hover:text-ink" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    @if($points->isNotEmpty())
        {{-- Proof strip: plain facts a buyer checks before trusting a company. --}}
        <div class="border-t border-line bg-surface">
            <ul class="container-x grid grid-cols-2 lg:grid-cols-{{ min(4, $points->count()) }}">
                @foreach($points as $p)
                    <li class="flex items-center gap-2.5 py-4 pr-4 text-[13.5px] leading-snug text-ink/80 {{ $loop->index % 2 ? 'pl-4 border-l border-line lg:border-l-0 lg:pl-0' : '' }} {{ $loop->index >= 2 ? 'border-t border-line lg:border-t-0' : '' }}">
                        <svg class="h-4 w-4 shrink-0 text-primary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>{{ $p }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
@elseif($style === 'centered')
<x-site.section :d="$d" class="grain border-b border-line" pad="pt-20 pb-20 md:pt-28 md:pb-24">
    <div class="container-x text-center">
        @if($division)<span class="tag tag-{{ $division }} reveal">{{ division_name($division) }}</span>@elseif($e = t($d['eyebrow'] ?? null))<p class="eyebrow reveal justify-center">{{ $e }}</p>@endif
        <h1 class="reveal mx-auto mt-6 max-w-4xl font-display font-semibold text-4xl sm:text-6xl lg:text-7xl leading-[1.02] tracking-tight" style="letter-spacing:-.035em">{!! nl2br(e(t($d['heading'] ?? null))) !!}</h1>
        @if($s = t($d['subheading'] ?? null))<p class="reveal mx-auto mt-6 max-w-2xl text-lg md:text-xl text-muted leading-relaxed">{{ $s }}</p>@endif
        <div class="reveal mt-9 flex flex-wrap justify-center gap-3">
            <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" variant="primary" />
            <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" variant="ghost" />
        </div>
    </div>
</x-site.section>
@else
{{-- split / division --}}
@php
    // Division pages show their real services and starting prices beside the headline, instead of an illustration.
    $menu = $division && empty($d['image']) ? \App\Models\Service::active()->where('division', $division)->limit(6)->get() : collect();
    $wide = $division || !empty($d['image']);
@endphp
<section class="border-b {{ $division ? 'border-transparent bg-dark text-paper' : 'border-line' }}">
    <div class="container-x grid gap-12 py-14 md:py-20 {{ $wide ? 'lg:grid-cols-[1.15fr_1fr] lg:items-center lg:gap-16' : '' }}">
        <div class="{{ $wide ? '' : 'max-w-3xl' }}">
            @if($division)
                <p class="reveal inline-flex items-center gap-2 text-[13px] font-medium text-paper/60"><span class="h-1.5 w-1.5 rounded-full bg-{{ $division }}"></span>{{ division_name($division) }}</p>
            @elseif($e = t($d['eyebrow'] ?? null))
                <p class="eyebrow reveal">{{ $e }}</p>
            @endif
            <h1 class="reveal mt-5 font-display font-semibold tracking-tight {{ is_bn() ? 'text-[2.2rem] leading-[1.15] sm:text-5xl lg:text-[3.3rem]' : 'text-4xl leading-[1.03] sm:text-6xl lg:text-[4.2rem]' }}" style="letter-spacing:-.035em">{!! nl2br(e(t($d['heading'] ?? null))) !!}</h1>
            @if($s = t($d['subheading'] ?? null))<p class="reveal mt-6 max-w-xl text-lg leading-relaxed md:text-[1.2rem] {{ $division ? 'text-paper/65' : 'text-muted' }}">{{ $s }}</p>@endif
            <div class="reveal mt-8 flex flex-wrap gap-3">
                <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" :variant="$division ? 'accent' : 'dark'" />
                <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" :variant="$division ? 'ghost-light' : 'ghost'" />
            </div>
            @if($points->isNotEmpty())
                <ul class="reveal mt-9 grid gap-x-6 gap-y-2.5 text-[14.5px] sm:grid-cols-2 {{ $division ? 'text-paper/70' : 'text-muted' }}">
                    @foreach($points as $p)<li class="flex items-start gap-2.5"><svg class="mt-0.5 h-4 w-4 shrink-0 {{ $division ? 'text-accent' : 'text-primary' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>{{ $p }}</li>@endforeach
                </ul>
            @endif
        </div>
        @if(!empty($d['image']))
            <div class="reveal"><img src="{{ media($d['image']) }}" alt="" class="aspect-[4/3.4] w-full rounded-[var(--gx-radius)] border object-cover {{ $division ? 'border-white/10' : 'border-line' }}"></div>
        @elseif($menu->isNotEmpty())
            <div class="reveal overflow-hidden rounded-[var(--gx-radius)] border border-white/10">
                <p class="flex items-center justify-between border-b border-white/10 px-5 py-3.5 text-[12px] font-semibold uppercase tracking-[.12em] text-paper/50">
                    <span>{{ __('site.home.services_prices') }}</span>
                    <a href="{{ url('/'.$division.'/pricing') }}" class="normal-case tracking-normal text-paper/70 hover:text-paper">{{ __('site.home.all_prices') }} →</a>
                </p>
                @foreach($menu as $svc)
                    <a href="{{ $svc->url() }}" class="group flex items-center gap-4 px-5 py-4 transition hover:bg-white/[0.04] {{ $loop->last ? '' : 'border-b border-white/10' }}">
                        <x-site.icon :name="$svc->icon ?: 'arrow-right'" class="h-[18px] w-[18px] shrink-0 text-paper/50" />
                        <span class="min-w-0 flex-1 truncate text-[15px] font-medium">{{ $svc->tr('title') }}</span>
                        @if($svc->starting_price)<span class="shrink-0 text-[13.5px] text-paper/55">{{ __('site.home.from') }} <span class="font-semibold text-paper">{{ money($svc->starting_price) }}</span></span>@endif
                        <span class="text-paper/40 transition group-hover:translate-x-0.5 group-hover:text-paper" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
