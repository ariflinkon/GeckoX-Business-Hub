{{-- Websites: a store page with local payments, plus page-speed scores (sample) --}}
@php($n = fn ($v) => bn_digits($v))
<div class="frame !rounded-xl">
    <div class="frame-bar !h-7"><i></i><i></i><i></i><span class="frame-url !h-4 !text-[9.5px] !leading-4">yourshop.com.bd</span></div>
    <div class="grid grid-cols-[1fr_auto] gap-4 p-4">
        <div>
            <div class="h-2 w-24 rounded bg-white/15"></div>
            <div class="mt-2 h-2 w-36 rounded bg-white/[0.08]"></div>
            <div class="mt-4 grid grid-cols-3 gap-2">
                @foreach([0, 1, 2] as $k)
                    <div class="rounded-md border border-white/[0.07] bg-white/[0.03] p-1.5">
                        <div class="aspect-square rounded bg-gradient-to-br {{ $k === 1 ? 'from-accent/40 to-primary/30' : 'from-white/10 to-white/[0.03]' }}"></div>
                        <div class="mt-1.5 h-1.5 w-3/4 rounded bg-white/15"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach(['bKash', 'Nagad', 'Card'] as $pay)<span class="rounded border border-white/10 px-1.5 py-0.5 font-mono text-[9.5px] text-paper/60">{{ $pay }}</span>@endforeach
            </div>
        </div>
        <div class="flex flex-col gap-2.5">
            @foreach([['perf', 98], ['seo', 100], ['a11y', 96]] as [$k, $v])
                <div class="flex items-center gap-2">
                    <svg viewBox="0 0 36 36" class="h-9 w-9 -rotate-90"><circle cx="18" cy="18" r="15" fill="none" stroke="currentColor" class="text-white/10" stroke-width="3"/><circle cx="18" cy="18" r="15" fill="none" stroke="var(--gx-accent)" stroke-width="3" stroke-linecap="round" stroke-dasharray="{{ round(94.2 * $v / 100, 1) }} 94.2"/></svg>
                    <span class="leading-tight"><span class="block font-mono text-[12px] font-semibold text-paper">{{ $n($v) }}</span><span class="block text-[10px] text-paper/45">{{ __('site.ui.'.$k) }}</span></span>
                </div>
            @endforeach
        </div>
    </div>
</div>
