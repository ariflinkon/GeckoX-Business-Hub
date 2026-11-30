{{-- Product card: real screenshot when uploaded; otherwise a clean typographic card (no drawn mock-ups). --}}
@php
    $start = $p->startingPlan();
    $price = $start?->priceFor();
    $initials = collect(preg_split('/\s+/u', (string) $p->tr('name', 'en')))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $kind = $p->type === 'package' ? __('site.pages.services') : ($p->category?->tr('name') ?: __('site.home.software'));
@endphp
<a href="{{ $p->url() }}" class="reveal group flex flex-col overflow-hidden rounded-[var(--gx-radius)] border border-line bg-surface transition hover:border-ink/40">
    @if($p->cover)
        <div class="aspect-[16/10] overflow-hidden border-b border-line bg-paper">
            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('name') }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]">
        </div>
    @endif
    <div class="flex flex-1 flex-col p-6">
        <div class="flex items-center justify-between gap-3">
            @if($p->logo)
                <img src="{{ media($p->logo) }}" alt="" class="h-11 w-11 rounded-lg border border-line object-contain p-1">
            @else
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-ink font-display text-[15px] font-semibold tracking-tight text-paper">{{ $initials }}</span>
            @endif
            <span class="text-right text-[12px] leading-tight text-muted">
                <span class="block font-medium text-ink/80">{{ $kind }}</span>
                @if($p->hosting)<span class="block">{{ __('site.hosting.'.$p->hosting) }}</span>@endif
            </span>
        </div>
        <h3 class="mt-6 font-display text-[1.3rem] font-semibold leading-snug tracking-tight">{{ $p->tr('name') }}</h3>
        <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ $p->tr('tagline') }}</p>
        <div class="mt-auto pt-6"><div class="flex items-end justify-between gap-4 border-t border-line pt-5">
            @if($price && $price['amount'] > 0)
                <p class="text-sm"><span class="text-muted">{{ __('site.home.from') }}</span> <span class="font-display text-xl font-semibold text-ink">{{ money($price['amount'], $price['currency']) }}</span><span class="text-muted">{{ $start->periodLabel() }}</span></p>
            @else
                <p class="text-sm font-medium text-ink">{{ __('site.home.see_plans') }}</p>
            @endif
            <span class="text-muted transition group-hover:translate-x-0.5 group-hover:text-ink" aria-hidden="true">→</span>
        </div></div>
    </div>
</a>
