@php
    $style = $d['style'] ?? 'split';
    $division = $d['division'] ?? null;
    $points = collect($d['points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter();
@endphp
@if($style === 'home')
@php
    // Slides (Admin → Pages → Home → Hero → Slides): one per division, moving right to left on their own.
    // Layout after Brain Station 23's first section: light background with fine circles, text on the left,
    // two pictures set corner to corner on the right with a fact beside each, and a curved lower edge.
    $slides = collect($d['slides'] ?? [])->filter(fn ($s) => t($s['heading'] ?? null))->values();
    if ($slides->isEmpty()) {
        $slides = collect([array_merge($d, ['button_label' => $d['primary_label'] ?? null, 'button_url' => $d['primary_url'] ?? null, 'stats' => []])]);
    }
    $many = $slides->count() > 1;
    $quote = t($d['secondary_label'] ?? null);
@endphp
<section class="gx-hero-home relative isolate overflow-hidden bg-surface" @if($many) data-hero-slider style="--slide-ms: {{ (int) round(max(2, min(20, (float) ($d['slide_seconds'] ?? 0) ?: 4.5)) * 1000) }}ms" aria-roledescription="carousel" aria-label="{{ __('site.ui.slides') }}" @endif>
    @include('blocks.partials.hero-flow')
    <div class="overflow-hidden">
        <div class="gx-slides-track flex" @if($many) data-slides-track @endif>
            @foreach($slides as $i => $sl)
                @php
                    $lines = preg_split('/\R/u', trim((string) t($sl['heading'] ?? null)));
                    $stats = collect($sl['stats'] ?? [])->map(fn ($x) => array_pad(array_map('trim', explode('|', (string) t($x['text'] ?? null), 2)), 2, ''))->filter(fn ($x) => $x[0] !== '')->take(2)->values();
                    $div = in_array($sl['division'] ?? null, ['studio', 'technology'], true) ? $sl['division'] : 'studio';
                    $tag = $i ? 'h2' : 'h1';
                    $rise = $i ? '' : 'gx-rise';
                @endphp
                <div class="gx-slide w-full shrink-0" @if($many) role="group" aria-roledescription="slide" aria-label="{{ __('site.ui.slide', ['n' => bn_digits($i + 1), 'count' => bn_digits($slides->count())]) }}" @if($i) aria-hidden="true" inert @endif @endif>
                    <div class="container-x grid items-center gap-12 pb-24 pt-12 md:pt-16 lg:min-h-[540px] lg:grid-cols-[1fr_1fr] lg:gap-10 lg:pb-28 lg:pt-14">
                        <div class="{{ $i ? '' : 'reveal' }} lg:max-w-[640px]">
                            <{{ $tag }} class="font-display font-semibold text-ink {{ is_bn() ? 'text-[2.3rem] leading-[1.22] sm:text-[3rem] xl:text-[3.3rem]' : 'text-[2.5rem] leading-[1.08] sm:text-[3.1rem] xl:text-[3.4rem]' }}" style="letter-spacing:-.035em">
                                @foreach($lines as $line)
                                    <span class="gx-line"><span class="{{ $rise }}" style="--d:{{ 80 + $loop->index * 110 }}ms">{!! $loop->last ? heading_html($line) : e($line) !!}</span></span>
                                @endforeach
                            </{{ $tag }}>
                            @if($s = t($sl['subheading'] ?? null))
                                <p class="{{ $rise }} mt-5 max-w-xl text-[17px] leading-relaxed text-muted" style="--d:320ms">{{ $s }}</p>
                            @endif
                            <div class="{{ $rise }} mt-9 flex flex-wrap items-center gap-x-7 gap-y-4" style="--d:420ms">
                                @if($l = t($sl['button_label'] ?? null))
                                    <a href="{{ url($sl['button_url'] ?? '/get-a-quote') }}" class="btn btn-dark !px-6 !py-3.5 text-base">{{ $l }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                                @endif
                                @if($quote)
                                    <a href="{{ url($d['secondary_url'] ?? '/get-a-quote') }}" class="group inline-flex items-center gap-1.5 text-base font-semibold text-ink"><span class="link-u">{{ $quote }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                                @endif
                            </div>
                        </div>
                        {{-- One wide picture, a second one overlapping its lower corner, and the two facts beside it --}}
                        <div class="{{ $i ? '' : 'reveal' }} gx-hero-stack" style="--d:200ms">
                            @foreach([0, 1] as $k)
                                <figure class="gx-hero-pic {{ $k ? 'gx-hero-pic-2' : 'gx-hero-pic-1' }}">
                                    @if($img = $sl[$k ? 'image_2' : 'image'] ?? null)
                                        <img src="{{ media($img) }}" alt="{{ $k ? '' : t($sl['image_alt'] ?? null) }}" class="h-full w-full object-cover" @if($i) loading="lazy" @elseif(!$k) fetchpriority="high" @endif>
                                    @else
                                        @include('blocks.partials.hero-tile', ['kind' => $div.'-'.($k + 1)])
                                    @endif
                                </figure>
                            @endforeach
                            @if($stats->isNotEmpty())
                                <div class="gx-hero-facts">
                                    @foreach($stats as $st)
                                        <p class="gx-hero-fact"><span class="block font-display text-[1.6rem] font-semibold leading-none tracking-tight text-ink">{{ $st[0] }}</span><span class="mt-2 block text-sm leading-snug text-muted">{{ $st[1] }}</span></p>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @if($many)
        {{-- Which slide is showing: small dots, the active one long and filling until the next slide --}}
        <div class="gx-slide-dots" role="tablist">
            @foreach($slides as $i => $sl)
                <button type="button" role="tab" data-slide-to="{{ $i }}" aria-selected="{{ $i ? 'false' : 'true' }}" class="gx-slide-tab" aria-label="{{ ($sl['division'] ?? null) ? division_name($sl['division']) : bn_digits($i + 1) }}">
                    <span class="gx-slide-bar" aria-hidden="true"><i></i></span>
                </button>
            @endforeach
        </div>
    @endif
    {{-- Curved lower edge into the next section --}}
    <svg aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-[44px] w-full md:h-[68px]" viewBox="0 0 1440 68" preserveAspectRatio="none"><path d="M0 68V64C420 6 1020 6 1440 64V68Z" fill="var(--gx-paper)"/></svg>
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
{{-- split / division: plain page background (no coloured hero), the division's real prices on the right --}}
@php
    // Division pages show their real services and starting prices beside the headline, instead of an illustration.
    $menu = $division && empty($d['image']) ? \App\Models\Service::active()->where('division', $division)->limit(6)->get() : collect();
    $wide = $division || !empty($d['image']);
    $lines = preg_split('/\R/u', trim((string) t($d['heading'] ?? null)));
@endphp
<section class="relative isolate overflow-hidden border-b border-line">
    @include('blocks.partials.hero-rings')
    <div class="container-x grid gap-12 py-14 md:py-20 {{ $wide ? 'lg:grid-cols-[1.1fr_1fr] lg:items-center lg:gap-16' : '' }}">
        <div class="reveal {{ $wide ? '' : 'max-w-3xl' }}">
            @if($division)
                <p class="gx-rise inline-flex items-center gap-2.5 text-sm font-medium text-muted"><span class="h-2 w-2 rounded-full bg-{{ $division }}"></span>{{ division_name($division) }}</p>
            @elseif($e = t($d['eyebrow'] ?? null))
                <p class="gx-rise eyebrow">{{ $e }}</p>
            @endif
            <h1 class="mt-5 font-display font-semibold text-ink {{ is_bn() ? 'text-[2.2rem] leading-[1.22] sm:text-5xl lg:text-[3.2rem]' : 'text-[2.5rem] leading-[1.04] sm:text-[3.3rem] lg:text-[3.6rem]' }}" style="letter-spacing:-.04em">
                @foreach($lines as $line)
                    <span class="gx-line"><span class="gx-rise" style="--d:{{ 60 + $loop->index * 100 }}ms">@if($loop->last && count($lines) > 1)<span class="mark mark-sweep">{{ $line }}</span>@else{{ $line }}@endif</span></span>
                @endforeach
            </h1>
            @if($s = t($d['subheading'] ?? null))<p class="gx-rise mt-6 max-w-xl text-lg leading-relaxed text-muted md:text-[1.15rem]" style="--d:260ms">{{ $s }}</p>@endif
            <div class="gx-rise mt-8 flex flex-wrap items-center gap-x-7 gap-y-4" style="--d:340ms">
                @if($l = t($d['primary_label'] ?? null))
                    <a href="{{ url($d['primary_url'] ?? '/get-a-quote') }}" class="btn btn-dark !px-6 !py-3.5">{{ $l }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                @endif
                @if($l = t($d['secondary_label'] ?? null))
                    <a href="{{ url($d['secondary_url'] ?? '/pricing') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink"><span class="link-u">{{ $l }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                @endif
            </div>
            @if($points->isNotEmpty())
                <ul class="gx-rise mt-9 grid gap-x-6 gap-y-2.5 text-sm text-muted sm:grid-cols-2" style="--d:420ms">
                    @foreach($points as $p)<li class="flex items-start gap-2.5"><x-site.icon name="check-circle" class="mt-px h-[18px] w-[18px] shrink-0 text-primary" />{{ $p }}</li>@endforeach
                </ul>
            @endif
        </div>
        @if(!empty($d['image']))
            <div class="reveal" style="--d:160ms"><img src="{{ media($d['image']) }}" alt="" class="aspect-[4/3.4] w-full rounded-[12px] object-cover"></div>
        @elseif($menu->isNotEmpty())
            <div class="reveal" style="--d:160ms">
                <p class="flex items-center justify-between border-b-2 border-ink pb-3 text-sm font-semibold text-ink">
                    <span>{{ __('site.home.services_prices') }}</span>
                    <a href="{{ url('/'.$division.'/pricing') }}" class="inline-flex items-center gap-1 font-medium text-muted hover:text-ink">{{ __('site.home.all_prices') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                </p>
                @foreach($menu as $svc)
                    <a href="{{ $svc->url() }}" class="group flex items-center gap-4 border-b border-line py-4">
                        <x-site.icon :name="$svc->icon ?: 'arrow-right'" class="h-[18px] w-[18px] shrink-0 text-muted transition group-hover:text-primary" />
                        <span class="min-w-0 flex-1 truncate text-base font-medium text-ink">{{ $svc->tr('title') }}</span>
                        @if($svc->starting_price)<span class="shrink-0 text-xs text-muted">{{ __('site.home.from') }} <span class="font-semibold text-ink">{{ money($svc->starting_price) }}</span></span>@endif
                        <span class="text-muted transition group-hover:translate-x-1 group-hover:text-ink" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
