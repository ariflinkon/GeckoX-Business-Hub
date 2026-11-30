@php
    $style = $d['style'] ?? 'split';
    $division = $d['division'] ?? null;
    $points = collect($d['points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter();
@endphp
@if($style === 'home')
@php
    // The last line of the heading is set in the accent colour: the promise, said twice as loud.
    $lines = preg_split('/\R/u', trim((string) t($d['heading'] ?? null)));
    $stack = collect($d['stack'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter()->values();
@endphp
<section class="relative isolate overflow-hidden bg-dark text-paper">
    <div aria-hidden="true" class="tech-grid fade-top pointer-events-none absolute inset-0 -z-10"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -top-40 left-[58%] -z-10 h-[520px] w-[820px] -translate-x-1/2 rounded-full bg-primary/25 blur-[130px]"></div>

    <div class="container-x grid gap-16 pb-24 pt-14 sm:pb-28 md:pt-20 lg:grid-cols-[1.1fr_1fr] lg:items-center lg:gap-14 lg:pb-32 xl:gap-20">
        <div>
            @if($b = t($d['badge_label'] ?? null))
                <a href="{{ url($d['badge_url'] ?? '/products') }}" class="reveal group inline-flex max-w-full items-center gap-2.5 rounded-full border border-white/12 bg-white/[0.04] py-1 pl-1 pr-3.5 text-[13px] text-paper/75 transition hover:border-accent/50 hover:text-paper">
                    <span class="rounded-full bg-accent px-2 py-0.5 text-[11px] font-bold text-dark">{{ t($d['badge_tag'] ?? null) ?: __('site.ui.new') }}</span>
                    <span class="truncate">{{ $b }}</span>
                    <span class="text-accent transition group-hover:translate-x-0.5" aria-hidden="true">→</span>
                </a>
            @elseif($e = t($d['eyebrow'] ?? null))
                <p class="reveal mono-label text-accent">{{ $e }}</p>
            @endif

            <h1 class="reveal mt-7 font-display font-semibold {{ is_bn() ? 'text-[2.2rem] leading-[1.22] sm:text-[3rem] xl:text-[3.25rem]' : 'text-[2.6rem] leading-[1.02] sm:text-[3.6rem] xl:text-[3.9rem]' }}" style="letter-spacing:-.04em; --d:60ms">
                @foreach($lines as $line)
                    <span class="block {{ $loop->last && count($lines) > 1 ? 'text-accent' : '' }}">{{ $line }}</span>
                @endforeach
            </h1>
            @if($s = t($d['subheading'] ?? null))
                <p class="reveal mt-7 max-w-xl text-[17px] leading-relaxed text-paper/65 md:text-[1.15rem]" style="--d:120ms">{{ $s }}</p>
            @endif
            <div class="reveal mt-9 flex flex-wrap gap-3" style="--d:180ms">
                <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" variant="accent" />
                <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" variant="ghost-light" />
            </div>
            @if($points->isNotEmpty())
                <ul class="reveal mt-10 grid max-w-xl gap-x-6 gap-y-2.5 border-t border-white/10 pt-6 text-[13.5px] text-paper/60 sm:grid-cols-2" style="--d:240ms">
                    @foreach($points as $p)
                        <li class="flex items-start gap-2.5"><svg class="mt-0.5 h-4 w-4 shrink-0 text-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>{{ $p }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="reveal lg:pl-4" style="--d:200ms">
            @include('blocks.partials.hero-console')
        </div>
    </div>

    @if($stack->isNotEmpty())
        {{-- The platforms and tools we work in, as a quiet ticker --}}
        <div class="relative border-t border-white/[0.08]">
            <div class="container-x flex items-center gap-6 py-5">
                @if($sl = t($d['stack_label'] ?? null))<p class="mono-label hidden shrink-0 text-paper/40 md:block">{{ $sl }}</p>@endif
                <div class="relative min-w-0 flex-1 overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_8%,#000_92%,transparent)]">
                    <div class="ticker gap-10 pr-10">
                        @foreach([1, 2] as $copy)
                            @foreach($stack as $tool)
                                <span class="flex shrink-0 items-center gap-10 whitespace-nowrap font-mono text-[13.5px] text-paper/55" @if($copy === 2) aria-hidden="true" @endif>{{ $tool }}<span class="h-1 w-1 rounded-full bg-accent/60"></span></span>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div aria-hidden="true" class="beam absolute inset-x-0 bottom-0 opacity-40"></div>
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
