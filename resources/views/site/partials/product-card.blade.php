{{-- Product card: real screenshot when uploaded; otherwise a flat brand-colour cover with the product's mark. No boxes. --}}
@php
    $start = $p->startingPlan();
    $price = $start?->priceFor();
    $initials = collect(preg_split('/\s+/u', (string) $p->tr('name', 'en')))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $kind = $p->type === 'package' ? __('site.pages.services') : ($p->category?->tr('name') ?: __('site.home.software'));
@endphp
<a href="{{ $p->url() }}" class="reveal group flex flex-col">
    <div class="relative aspect-[16/10] overflow-hidden rounded-2xl {{ $p->cover ? 'bg-surface' : 'bg-olive' }}">
        @if($p->cover)
            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('name') }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full flex-col justify-between p-6 text-white">
                <span class="flex items-center justify-between gap-3 text-[12.5px] font-medium text-white/75">
                    <span>{{ $kind }}</span>
                    @if($p->hosting)<span>{{ __('site.hosting.'.$p->hosting) }}</span>@endif
                </span>
                @if($p->logo)
                    <img src="{{ media($p->logo) }}" alt="" class="h-14 w-14 rounded-xl bg-white object-contain p-1.5">
                @else
                    <span class="font-display text-[3.4rem] font-bold leading-none text-lime transition duration-500 group-hover:translate-x-1" style="letter-spacing:-.05em">{{ $initials }}</span>
                @endif
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col pt-5">
        @if($p->cover)<p class="text-[13px] text-muted">{{ $kind }}@if($p->hosting) · {{ __('site.hosting.'.$p->hosting) }}@endif</p>@endif
        <h3 class="font-display text-[1.25rem] font-semibold leading-snug tracking-tight decoration-1 underline-offset-4 group-hover:underline">{{ $p->tr('name') }}</h3>
        <p class="mt-1.5 text-[15px] leading-relaxed text-muted">{{ $p->tr('tagline') }}</p>
        <p class="mt-auto pt-4 text-[14px]">
            @if($price && $price['amount'] > 0)
                <span class="text-muted">{{ __('site.home.from') }}</span> <span class="font-semibold text-ink">{{ money($price['amount'], $price['currency']) }}</span><span class="text-muted">{{ $start->periodLabel() }}</span>
            @else
                <span class="font-semibold text-primary">{{ __('site.home.see_plans') }} →</span>
            @endif
        </p>
    </div>
</a>
