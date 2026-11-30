{{-- Product card: real screenshot when uploaded; otherwise a clean typographic card (no drawn mock-ups). --}}
@php
    $start = $p->startingPlan();
    $price = $start?->priceFor();
    $initials = collect(preg_split('/\s+/u', (string) $p->tr('name', 'en')))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $kind = $p->type === 'package' ? __('site.pages.services') : ($p->category?->tr('name') ?: __('site.home.software'));
@endphp
<a href="{{ $p->url() }}" class="reveal group flex flex-col overflow-hidden rounded-2xl border border-line bg-surface transition duration-300 hover:-translate-y-0.5 hover:border-primary/50 hover:shadow-[0_24px_40px_-28px_rgba(11,15,8,.45)]">
    @if($p->cover)
        <div class="aspect-[16/10] overflow-hidden border-b border-line bg-paper">
            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('name') }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]">
        </div>
    @else
        {{-- No screenshot yet: a dark brand band with the product's mark, not a drawn mock-up --}}
        <div class="relative isolate flex h-32 items-end justify-between overflow-hidden bg-dark p-5 text-paper">
            <div aria-hidden="true" class="tech-grid pointer-events-none absolute inset-0 -z-10 opacity-80 [background-size:28px_28px]"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-16 -z-10 h-40 w-40 rounded-full bg-accent/20 blur-3xl transition duration-500 group-hover:bg-accent/30"></div>
            @if($p->logo)
                <img src="{{ media($p->logo) }}" alt="" class="h-12 w-12 rounded-xl bg-white object-contain p-1.5">
            @else
                <span class="grid h-12 w-12 place-items-center rounded-xl border border-accent/40 bg-accent/10 font-mono text-[15px] font-bold text-accent">{{ $initials }}</span>
            @endif
            <span class="text-right text-[11.5px] leading-tight">
                <span class="chip-d chip-lime">{{ $kind }}</span>
                @if($p->hosting)<span class="mt-1.5 block text-paper/50">{{ __('site.hosting.'.$p->hosting) }}</span>@endif
            </span>
        </div>
    @endif
    <div class="flex flex-1 flex-col p-6">
        @if($p->cover)
        <div class="flex items-center justify-between gap-3">
            @if($p->logo)
                <img src="{{ media($p->logo) }}" alt="" class="h-11 w-11 rounded-lg border border-line object-contain p-1">
            @else
                <span class="grid h-11 w-11 place-items-center rounded-lg bg-dark font-mono text-[14px] font-bold text-accent">{{ $initials }}</span>
            @endif
            <span class="text-right text-[12px] leading-tight text-muted">
                <span class="block font-medium text-ink/80">{{ $kind }}</span>
                @if($p->hosting)<span class="block">{{ __('site.hosting.'.$p->hosting) }}</span>@endif
            </span>
        </div>
        @endif
        <h3 class="{{ $p->cover ? 'mt-6' : '' }} font-display text-[1.3rem] font-semibold leading-snug tracking-tight">{{ $p->tr('name') }}</h3>
        <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ $p->tr('tagline') }}</p>
        <div class="mt-auto pt-6"><div class="flex items-end justify-between gap-4 border-t border-line pt-5">
            @if($price && $price['amount'] > 0)
                <p class="text-sm"><span class="text-muted">{{ __('site.home.from') }}</span> <span class="font-mono text-lg font-semibold text-ink">{{ money($price['amount'], $price['currency']) }}</span><span class="text-muted">{{ $start->periodLabel() }}</span></p>
            @else
                <p class="text-sm font-medium text-ink">{{ __('site.home.see_plans') }}</p>
            @endif
            <span class="grid h-8 w-8 place-items-center rounded-full border border-line text-muted transition group-hover:border-dark group-hover:bg-dark group-hover:text-accent" aria-hidden="true">→</span>
        </div></div>
    </div>
</a>
