@php
    $q = \App\Models\Service::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where('division', $d['division']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    if (!empty($d['quote_only'])) $q->whereNull('product_id');
    $limit = (int) ($d['limit'] ?? 9) ?: 9;
    // Price-list columns take the limit per division; other styles take it overall.
    $items = ($d['style'] ?? null) === 'columns'
        ? $q->get()->groupBy('division')->flatMap(fn ($g) => $g->take($limit))
        : $q->limit($limit)->get();
    $dark = ($d['background'] ?? '') === 'dark';
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.section-head :d="$d" :href="!empty($d['show_all_link']) ? route('services.index').(!empty($d['division']) && $d['division'] !== 'all' ? '#'.$d['division'] : '') : null" />
        @if(($d['style'] ?? 'grid') === 'columns')
            {{-- Both divisions side by side, each a short price list: what we do and where the price starts. --}}
            <div class="mt-12 grid gap-x-16 gap-y-12 lg:grid-cols-2">
                @foreach($items->groupBy('division') as $division => $list)
                    <div class="reveal" style="--d:{{ $loop->index * 80 }}ms">
                        <div class="flex items-end justify-between gap-4 border-b-2 pb-4 {{ $dark ? 'border-paper' : 'border-ink' }}">
                            <p class="flex items-center gap-2.5 font-display text-xl font-semibold"><span class="h-2.5 w-2.5 rounded-full bg-{{ $division }}"></span>{{ division_name($division) }}</p>
                            <a href="{{ url('/'.$division.'/pricing') }}" class="group text-[14px] font-semibold text-primary">{{ __('site.home.all_prices') }} <span class="inline-block transition group-hover:translate-x-0.5" aria-hidden="true">→</span></a>
                        </div>
                        <ul>
                            @foreach($list as $svc)
                                <li>
                                    <a href="{{ $svc->url() }}" class="group flex items-center gap-4 border-b py-[18px] {{ $dark ? 'border-white/10' : 'border-line' }}">
                                        <x-site.icon :name="$svc->icon ?: 'arrow-right'" class="h-5 w-5 shrink-0 text-primary" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[16px] font-semibold transition group-hover:text-primary">{{ $svc->tr('title') }}</span>
                                            @if($svc->starting_price)<span class="mt-0.5 block text-[13px] sm:hidden {{ $dark ? 'text-paper/55' : 'text-muted' }}">{{ __('site.home.from') }} <span class="font-semibold {{ $dark ? 'text-paper' : 'text-ink' }}">{{ money($svc->starting_price) }}</span></span>@endif
                                        </span>
                                        @if($svc->starting_price)
                                            <span class="hidden shrink-0 text-[14px] sm:block"><span class="{{ $dark ? 'text-paper/55' : 'text-muted' }}">{{ __('site.home.from') }}</span> <span class="font-semibold">{{ money($svc->starting_price) }}</span></span>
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
                        <p class="mt-2.5 text-[15px] leading-relaxed text-muted">{{ $s->tr('excerpt') }}</p>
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
