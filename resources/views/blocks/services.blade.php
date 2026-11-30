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
            <div class="mt-12 grid gap-4 lg:grid-cols-2">
                @foreach($items->groupBy('division') as $division => $list)
                    <div class="reveal overflow-hidden rounded-2xl border {{ $dark ? 'border-white/10 bg-dark-2' : 'border-line bg-surface' }}" style="--d:{{ $loop->index * 80 }}ms">
                        <div class="flex items-center justify-between gap-4 border-b {{ $dark ? 'border-white/10' : 'border-line' }} px-6 py-5">
                            <p class="flex items-center gap-2.5 font-display text-lg font-semibold"><span class="h-2 w-2 rounded-full bg-{{ $division }}"></span>{{ division_name($division) }}</p>
                            <a href="{{ url('/'.$division.'/pricing') }}" class="group text-[13.5px] font-semibold {{ $dark ? 'text-paper/70 hover:text-paper' : 'text-ink/70 hover:text-ink' }}">{{ __('site.home.all_prices') }} <span class="inline-block transition group-hover:translate-x-0.5" aria-hidden="true">→</span></a>
                        </div>
                        <ul>
                            @foreach($list as $svc)
                                <li>
                                    <a href="{{ $svc->url() }}" class="group flex items-center gap-4 px-6 py-4 transition {{ $dark ? 'hover:bg-white/[0.03]' : 'hover:bg-paper' }} {{ $loop->last ? '' : 'border-b '.($dark ? 'border-white/[0.07]' : 'border-line') }}">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg {{ $dark ? 'border border-white/10 text-accent' : 'bg-dark text-accent' }}"><x-site.icon :name="$svc->icon ?: 'arrow-right'" class="h-[17px] w-[17px]" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[15.5px] font-semibold">{{ $svc->tr('title') }}</span>
                                            @if($ex = $svc->tr('excerpt'))<span class="mt-0.5 hidden truncate text-[13px] sm:block {{ $dark ? 'text-paper/50' : 'text-muted' }}">{{ $ex }}</span>@endif
                                            @if($svc->starting_price)<span class="mt-0.5 block text-[13px] sm:hidden {{ $dark ? 'text-paper/50' : 'text-muted' }}">{{ __('site.home.from') }} <span class="font-mono font-semibold {{ $dark ? 'text-paper' : 'text-ink' }}">{{ money($svc->starting_price) }}</span></span>@elseif($ex)<span class="mt-0.5 block truncate text-[13px] sm:hidden {{ $dark ? 'text-paper/50' : 'text-muted' }}">{{ $ex }}</span>@endif
                                        </span>
                                        @if($svc->starting_price)
                                            <span class="hidden shrink-0 text-right sm:block"><span class="block text-[11px] {{ $dark ? 'text-paper/45' : 'text-muted' }}">{{ __('site.home.from') }}</span><span class="block font-mono text-[14px] font-semibold">{{ money($svc->starting_price) }}</span></span>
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
            <div class="mt-12 border-t {{ $dark ? 'border-white/10' : 'border-line' }}">
                @foreach($items as $i => $s)
                    <a href="{{ $s->url() }}" class="reveal group grid items-center gap-4 border-b {{ $dark ? 'border-white/10' : 'border-line' }} py-7 md:grid-cols-[80px_1.1fr_1.4fr_auto]">
                        <span class="font-mono text-sm opacity-50">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="font-display text-2xl md:text-[1.75rem] font-semibold tracking-tight transition group-hover:translate-x-1">{{ $s->tr('title') }}</h3>
                        <p class="{{ $dark ? 'text-paper/60' : 'text-muted' }}">{{ $s->tr('excerpt') }}</p>
                        <span class="hidden md:grid h-11 w-11 place-items-center rounded-[calc(var(--gx-radius)*.75)] border {{ $dark ? 'border-white/15' : 'border-line' }} transition group-hover:bg-{{ $s->division }} group-hover:border-transparent group-hover:text-white">→</span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($items as $s)
                    <a href="{{ $s->url() }}" class="reveal group flex flex-col rounded-[var(--gx-radius)] border p-7 transition {{ $dark ? 'border-white/10 bg-white/[.03] hover:bg-white/[.06]' : 'card hover:border-ink' }}">
                        <div class="flex items-center justify-between">
                            <span class="grid h-11 w-11 place-items-center rounded-[calc(var(--gx-radius)*.75)] border border-line bg-paper text-ink/75"><x-site.icon :name="$s->icon" class="h-5 w-5" /></span>
                            <span class="text-sm opacity-0 transition group-hover:opacity-100">→</span>
                        </div>
                        <h3 class="mt-8 font-display text-xl font-semibold">{{ $s->tr('title') }}</h3>
                        <p class="mt-2.5 text-[15px] leading-relaxed {{ $dark ? 'text-paper/60' : 'text-muted' }}">{{ $s->tr('excerpt') }}</p>
                        @if($s->starting_price)
                            <p class="mt-auto pt-6 text-sm"><span class="{{ $dark ? 'text-paper/50' : 'text-muted' }}">{{ __('site.common.starting_at') }}</span> <strong>{{ money($s->starting_price) }}</strong></p>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-site.section>
@endif
