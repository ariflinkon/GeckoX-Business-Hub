@php
    $q = \App\Models\Service::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where('division', $d['division']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    if (!empty($d['quote_only'])) $q->whereNull('product_id');
    $items = $q->limit((int) ($d['limit'] ?? 9) ?: 9)->get();
    $dark = ($d['background'] ?? '') === 'dark';
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <x-site.heading :d="$d" />
            @if(!empty($d['show_all_link']))<a href="{{ route('services.index') }}" class="btn {{ $dark ? 'btn-ghost-light' : 'btn-ghost' }} btn-sm reveal">{{ __('site.common.view_all') }} →</a>@endif
        </div>
        @if(($d['style'] ?? 'grid') === 'list')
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
