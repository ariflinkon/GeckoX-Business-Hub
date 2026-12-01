{{-- Product card: a flat tray with the cover inset. Real screenshot when uploaded; otherwise the name typeset on Leaf green. --}}
@php
    $start = $p->startingPlan();
    $price = $start?->priceFor();
    $kind = $p->type === 'package' ? __('site.pages.services') : ($p->category?->tr('name') ?: __('site.home.software'));
@endphp
<a href="{{ $p->url() }}" class="reveal group flex flex-col rounded-[12px] bg-surface p-2 transition duration-300 hover:-translate-y-0.5">
    <div class="relative aspect-[16/10] overflow-hidden rounded-[10px] {{ $p->cover ? 'bg-paper' : 'band-leaf' }}">
        @if($p->cover)
            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('name') }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full flex-col justify-between p-5 sm:p-6">
                <span class="flex items-center justify-between gap-3 text-[12.5px] font-medium text-muted">
                    <span>{{ $kind }}</span>
                    @if($p->logo)<img src="{{ media($p->logo) }}" alt="" class="h-9 w-9 rounded-lg bg-white object-contain p-1">@elseif($p->hosting)<span>{{ __('site.hosting.'.$p->hosting) }}</span>@endif
                </span>
                <h3 class="font-display text-[1.7rem] font-semibold leading-[1.05] text-spark line-clamp-3 transition duration-500 group-hover:translate-x-1 sm:text-[1.9rem]" style="letter-spacing:-.035em">{{ $p->tr('name') }}</h3>
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col px-3 pb-3 pt-4 sm:px-4">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                @if($p->cover)
                    <p class="text-[13px] text-muted">{{ $kind }}@if($p->hosting) · {{ __('site.hosting.'.$p->hosting) }}@endif</p>
                    <h3 class="mt-0.5 font-display text-[1.15rem] font-semibold leading-snug text-ink">{{ $p->tr('name') }}</h3>
                @else
                    <p class="text-[14.5px] leading-relaxed text-muted line-clamp-2">{{ $p->tr('tagline') }}</p>
                @endif
            </div>
            <span class="mt-1 grid h-9 w-9 shrink-0 place-items-center rounded-full border border-line text-ink transition group-hover:border-transparent group-hover:bg-primary group-hover:text-primary-ink" aria-hidden="true">→</span>
        </div>
        @if($p->cover)<p class="mt-2 text-[14.5px] leading-relaxed text-muted line-clamp-2">{{ $p->tr('tagline') }}</p>@endif
        <p class="mt-auto pt-4 text-[14px]">
            @if($price && $price['amount'] > 0)
                <span class="text-muted">{{ __('site.home.from') }}</span> <span class="font-semibold text-ink">{{ money($price['amount'], $price['currency']) }}</span><span class="text-muted">{{ $start->periodLabel() }}</span>
            @else
                <span class="font-semibold text-primary">{{ __('site.home.see_plans') }}</span>
            @endif
        </p>
    </div>
</a>
