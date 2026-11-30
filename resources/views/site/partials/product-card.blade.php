@php($start = $p->startingPlan())
<a href="{{ $p->url() }}" class="reveal group flex flex-col card overflow-hidden transition hover:border-ink">
    <div class="relative aspect-[16/10] overflow-hidden border-b border-line bg-paper">
        @if($p->cover)
            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('name') }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="grain h-full p-5 pt-14 transition duration-500 group-hover:scale-[1.02]">@include('site.partials.product-placeholder', ['p' => $p, 'compact' => true])</div>
        @endif
        <span class="absolute left-4 top-4 tag tag-{{ $p->division }} bg-surface">{{ $p->type === 'package' ? __('site.pages.services') : ($p->category?->tr('name') ?: 'SaaS') }}</span>
    </div>
    <div class="flex flex-1 flex-col p-6">
        <div class="flex items-center gap-3">
            @if($p->logo)<img src="{{ media($p->logo) }}" alt="" class="h-9 w-9 rounded-lg object-contain">@endif
            <h3 class="font-display text-xl font-semibold">{{ $p->tr('name') }}</h3>
        </div>
        <p class="mt-2.5 text-[15px] leading-relaxed text-muted">{{ $p->tr('tagline') }}</p>
        @if($start)
            @php($price = $start->priceFor())
            <div class="mt-auto flex items-end justify-between pt-6">
                <p><span class="block text-xs text-muted">{{ __('site.common.starting_at') }}</span><span class="font-display text-2xl font-semibold">{{ $price['amount'] > 0 ? money($price['amount'], $price['currency']) : __('site.checkout.free') }}</span><span class="text-sm text-muted">{{ $price['amount'] > 0 ? $start->periodLabel() : '' }}</span></p>
                <span class="grid h-10 w-10 place-items-center rounded-[calc(var(--gx-radius)*.75)] border border-line transition group-hover:bg-ink group-hover:text-paper">→</span>
            </div>
        @endif
    </div>
</a>
