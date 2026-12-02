@php
    $q = \App\Models\Service::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where('division', $d['division']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    if (!empty($d['quote_only'])) $q->whereNull('product_id');
    $limit = (int) ($d['limit'] ?? 9) ?: 9;
    // Price-list columns take the limit per division; other styles take it overall.
    $items = match ($d['style'] ?? null) {
        'columns' => $q->get()->groupBy('division')->flatMap(fn ($g) => $g->take($limit)),
        // Capabilities: both divisions in turn (Studio, Technology, Studio...), so the grid shows the whole company.
        'capabilities', 'tiles' => (function () use ($q, $limit) {
            $groups = $q->get()->groupBy('division')->values();
            $out = collect();
            for ($i = 0; $out->count() < $limit && $i < 50; $i++) {
                foreach ($groups as $g) {
                    if ($g->has($i) && $out->count() < $limit) $out->push($g[$i]);
                }
            }
            return $out;
        })(),
        default => $q->limit($limit)->get(),
    };
    $dark = ($d['background'] ?? '') === 'dark';
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        @php($style = $d['style'] ?? 'grid')
        @if(in_array($style, ['capabilities', 'tiles'], true))
            {{-- After Brain Station 23's "core capabilities": a large heading with the link opposite, then three open columns
                 of icon, title, short text and starting price. A service with a picture takes its turn as a picture cell. --}}
            <div class="reveal flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    @if($e = t($d['eyebrow'] ?? null))<p class="eyebrow">{{ $e }}</p>@endif
                    <h2 class="mt-3 font-display text-3xl font-semibold leading-[1.1] tracking-tight sm:text-4xl lg:text-[2.6rem]" style="letter-spacing:-.025em">{!! heading_html(t($d['heading'] ?? null)) !!}</h2>
                    @if($sub = t($d['subheading'] ?? null))<p class="mt-4 max-w-xl text-[16.5px] leading-relaxed text-muted">{{ $sub }}</p>@endif
                </div>
                @if(!empty($d['show_all_link']))<a href="{{ route('services.index') }}" class="group inline-flex items-center gap-1.5 text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.home.all_services') }}</span> <span class="text-primary transition group-hover:translate-x-0.5" aria-hidden="true">→</span></a>@endif
            </div>
            @if($style === 'tiles')
            {{-- Soft cards: a brand icon tile, the title, one short line, what is included as small tags, and the starting price. --}}
            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:mt-14 lg:grid-cols-3 lg:gap-5">
                @foreach($items as $s)
                    <a href="{{ $s->url() }}" class="reveal gx-svc-card group flex flex-col rounded-[14px] p-7 sm:p-8" style="--d:{{ ($loop->index % 3) * 80 }}ms">
                        <span class="flex items-start justify-between">
                            <span class="gx-svc-tile grid h-12 w-12 place-items-center rounded-[10px]"><x-site.icon :name="$s->icon ?: 'arrow-right'" class="h-6 w-6" /></span>
                            <span class="grid h-9 w-9 place-items-center rounded-full text-ink/45 transition group-hover:bg-ink group-hover:text-paper" aria-hidden="true">→</span>
                        </span>
                        <h3 class="mt-7 font-display text-[1.4rem] font-semibold leading-tight tracking-tight text-ink">{{ $s->tr('title') }}</h3>
                        @if($ex = $s->tr('excerpt'))<p class="mt-2.5 line-clamp-2 text-[15px] leading-relaxed text-muted">{{ $ex }}</p>@endif
                        <span class="mt-5 flex flex-wrap gap-2">
                            <span class="gx-svc-tag">{{ division_name($s->division) }}</span>
                            @foreach(collect($s->features ?? [])->map(fn ($f) => t($f['title'] ?? ($f['text'] ?? null)))->filter()->take(1) as $tag)
                                <span class="gx-svc-tag">{{ $tag }}</span>
                            @endforeach
                        </span>
                        @if($s->starting_price)
                            <span class="mt-auto block pt-7 text-sm"><span class="text-muted">{{ __('site.common.starting_at') }}</span> <strong class="text-ink">{{ money($s->starting_price) }}</strong></span>
                        @endif
                    </a>
                @endforeach
            </div>
            @else
            <div class="mt-14 grid gap-x-10 gap-y-14 sm:grid-cols-2 lg:grid-cols-3 lg:gap-y-16">
                @foreach($items as $s)
                    @if($s->image)
                        <a href="{{ $s->url() }}" class="reveal block overflow-hidden rounded-[12px]" style="--d:{{ ($loop->index % 3) * 80 }}ms"><img src="{{ media($s->image) }}" alt="{{ $s->tr('title') }}" class="aspect-[16/10] h-full w-full object-cover transition duration-500 hover:scale-[1.03]" loading="lazy"></a>
                    @endif
                    <a href="{{ $s->url() }}" class="reveal group flex flex-col" style="--d:{{ ($loop->index % 3) * 80 }}ms">
                        <x-site.icon :name="$s->icon ?: 'arrow-right'" class="h-8 w-8 text-primary" />
                        <h3 class="mt-6 font-display text-[1.6rem] font-semibold leading-tight tracking-tight text-ink transition group-hover:text-primary">{{ $s->tr('title') }}</h3>
                        <p class="mt-3 text-[15px] leading-relaxed text-muted">{{ $s->tr('excerpt') }}</p>
                        <p class="mt-auto flex items-center justify-between gap-4 pt-5 text-sm">
                            <span>@if($s->starting_price)<span class="text-muted">{{ __('site.common.starting_at') }}</span> <strong class="text-ink">{{ money($s->starting_price) }}</strong>@endif</span>
                            <span class="text-ink/40 transition group-hover:translate-x-0.5 group-hover:text-primary" aria-hidden="true">→</span>
                        </p>
                    </a>
                @endforeach
            </div>
            @endif
        @else
        <x-site.section-head :d="$d" :href="!empty($d['show_all_link']) ? route('services.index').(!empty($d['division']) && $d['division'] !== 'all' ? '#'.$d['division'] : '') : null" />
        @endif
        @if(in_array($style, ['capabilities', 'tiles'], true))
        @elseif(($d['style'] ?? 'grid') === 'columns')
            {{-- Both divisions side by side, each a short price list: what we do and where the price starts. --}}
            <div class="mt-12 grid gap-x-16 gap-y-12 lg:grid-cols-2">
                @foreach($items->groupBy('division') as $division => $list)
                    <div class="reveal" style="--d:{{ $loop->index * 80 }}ms">
                        <div class="flex items-end justify-between gap-4 border-b-2 pb-4 {{ $dark ? 'border-paper' : 'border-ink' }}">
                            <p class="flex items-center gap-2.5 font-display text-xl font-semibold"><span class="h-2.5 w-2.5 rounded-full bg-{{ $division }}"></span>{{ division_name($division) }}</p>
                            <a href="{{ url('/'.$division.'/pricing') }}" class="group text-sm font-semibold text-primary">{{ __('site.home.all_prices') }} <span class="inline-block transition group-hover:translate-x-0.5" aria-hidden="true">→</span></a>
                        </div>
                        <ul>
                            @foreach($list as $svc)
                                <li>
                                    <a href="{{ $svc->url() }}" class="group flex items-center gap-4 border-b py-[18px] {{ $dark ? 'border-white/10' : 'border-line' }}">
                                        <x-site.icon :name="$svc->icon ?: 'arrow-right'" class="h-5 w-5 shrink-0 text-primary" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-base font-semibold transition group-hover:text-primary">{{ $svc->tr('title') }}</span>
                                            @if($svc->starting_price)<span class="mt-0.5 block text-xs sm:hidden {{ $dark ? 'text-paper/55' : 'text-muted' }}">{{ __('site.home.from') }} <span class="font-semibold {{ $dark ? 'text-paper' : 'text-ink' }}">{{ money($svc->starting_price) }}</span></span>@endif
                                        </span>
                                        @if($svc->starting_price)
                                            <span class="hidden shrink-0 text-sm sm:block"><span class="{{ $dark ? 'text-paper/55' : 'text-muted' }}">{{ __('site.home.from') }}</span> <span class="font-semibold">{{ money($svc->starting_price) }}</span></span>
                                        @endif
                                        <span class="{{ $dark ? 'text-paper/40' : 'text-muted' }} transition group-hover:translate-x-0.5 group-hover:text-primary" aria-hidden="true">→</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @elseif(($d['style'] ?? 'grid') === 'list')
            <div class="mt-12 border-t-2 border-ink">
                @foreach($items as $i => $s)
                    <a href="{{ $s->url() }}" class="reveal group grid items-center gap-x-8 gap-y-2 border-b border-line py-7 md:grid-cols-[64px_1.1fr_1.4fr_auto]" style="--d:{{ ($loop->index % 4) * 60 }}ms">
                        <span class="text-sm font-semibold text-muted">{{ is_bn() ? bn_digits(str_pad($i + 1, 2, '0', STR_PAD_LEFT)) : str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="font-display text-2xl font-semibold tracking-tight text-ink transition group-hover:translate-x-1 md:text-[1.75rem]">{{ $s->tr('title') }}</h3>
                        <p class="text-muted">{{ $s->tr('excerpt') }}</p>
                        <span class="hidden h-11 w-11 place-items-center rounded-full border border-ink/15 text-ink transition group-hover:border-ink group-hover:bg-ink group-hover:text-paper md:grid" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @else
            {{-- Open columns: a rule on top, icon, title, short line, price. No boxes. --}}
            <div class="mt-12 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($items as $s)
                    <a href="{{ $s->url() }}" class="reveal group flex flex-col border-t-2 border-ink pt-6" style="--d:{{ ($loop->index % 3) * 80 }}ms">
                        <div class="flex items-center justify-between">
                            <x-site.icon :name="$s->icon ?: 'arrow-right'" class="h-6 w-6 text-primary" />
                            <span class="gx-arrow text-ink/40 transition group-hover:text-ink" aria-hidden="true">→</span>
                        </div>
                        <h3 class="mt-6 font-display text-xl font-semibold text-ink transition group-hover:text-primary">{{ $s->tr('title') }}</h3>
                        <p class="mt-2.5 text-sm leading-relaxed text-muted">{{ $s->tr('excerpt') }}</p>
                        @if($s->starting_price)
                            <p class="mt-auto pt-5 text-sm"><span class="text-muted">{{ __('site.common.starting_at') }}</span> <strong class="text-ink">{{ money($s->starting_price) }}</strong></p>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-site.section>
@endif
