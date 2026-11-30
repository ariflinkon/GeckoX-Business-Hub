{{-- Ads: weekly results by channel (sample) --}}
@php
    $bars = [34, 42, 38, 51, 47, 58, 55, 63, 61, 72, 69, 84];
    $n = fn ($v) => bn_digits($v);
@endphp
<div class="rounded-xl border border-white/[0.08] bg-dark/60 p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex gap-1.5"><span class="chip-d chip-lime">Meta</span><span class="chip-d">Google</span><span class="chip-d">TikTok</span></div>
        <span class="font-mono text-[10.5px] text-paper/35">{{ __('site.ui.sample') }}</span>
    </div>
    <div class="mt-5 grid grid-cols-[auto_1fr] gap-x-6 gap-y-4 sm:grid-cols-[150px_1fr]">
        <div class="space-y-4">
            <div><p class="text-[11px] text-paper/45">{{ __('site.ui.cpo') }}</p><p class="font-display text-2xl font-semibold leading-tight">৳{{ $n('86') }} <span class="font-mono text-[11px] font-normal text-accent">{{ $n('−12%') }}</span></p></div>
            <div><p class="text-[11px] text-paper/45">{{ __('site.ui.roas') }}</p><p class="font-display text-2xl font-semibold leading-tight">{{ $n('4.6') }}× <span class="font-mono text-[11px] font-normal text-accent">{{ $n('+0.8') }}</span></p></div>
        </div>
        <div class="bars flex h-[118px] items-end gap-[5px]">
            @foreach($bars as $i => $b)
                <span class="flex-1 rounded-[3px] {{ $i >= 9 ? 'bg-accent' : 'bg-white/[0.12]' }}" style="height: {{ $b }}%; --i: {{ $i }}"></span>
            @endforeach
        </div>
    </div>
    <div class="mt-4 flex items-center gap-3 border-t border-white/[0.07] pt-3.5 text-[12px] text-paper/60">
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-md bg-accent/15 font-mono text-[10px] font-bold text-accent">B</span>
        <span class="min-w-0 flex-1 truncate">{{ __('site.ui.creative_win') }}</span>
        <span class="chip-d chip-lime shrink-0">{{ __('site.ui.scaling') }}</span>
    </div>
</div>
