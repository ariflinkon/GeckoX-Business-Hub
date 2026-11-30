{{-- Ready-made software: straight from the catalog --}}
@php
    $list = \App\Models\Product::active()->where('type', 'saas')->with('category')->limit(4)->get();
@endphp
<div class="rounded-xl border border-white/[0.08] bg-dark/60">
    @forelse($list as $p)
        @php($ini = collect(preg_split('/\s+/u', (string) $p->tr('name', 'en')))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
        <div class="flex items-center gap-3 px-4 py-3 {{ $loop->last ? '' : 'border-b border-white/[0.07]' }}">
            @if($p->logo)<img src="{{ media($p->logo) }}" alt="" loading="lazy" class="h-8 w-8 rounded-md bg-white object-contain p-0.5">@else<span class="grid h-8 w-8 shrink-0 place-items-center rounded-md border border-accent/30 bg-accent/10 font-mono text-[11px] font-bold text-accent">{{ $ini }}</span>@endif
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[13.5px] font-medium text-paper">{{ $p->tr('name') }}</span>
                <span class="block truncate text-[11px] text-paper/45">{{ $p->category?->tr('name') ?: __('site.home.software') }}@if($p->hosting) · {{ __('site.hosting.'.$p->hosting) }}@endif</span>
            </span>
            <span class="chip-d chip-lime shrink-0 !text-[10px]">{{ __('site.ui.licence_instant') }}</span>
        </div>
    @empty
        <div class="px-4 py-5 text-[13px] text-paper/50">{{ __('site.ui.licence_instant') }}</div>
    @endforelse
</div>
