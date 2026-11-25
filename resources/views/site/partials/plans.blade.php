@php
    $plans = $product->activePlans;
    $periods = $plans->pluck('billing_period')->unique()->values();
    $toggle = $periods->count() > 1 && $periods->count() <= 4;
    $monthly = $plans->firstWhere('billing_period', 'monthly');
@endphp
<div @if($toggle) data-billing @endif class="mt-12">
    @if($toggle)
        <div class="mb-10 flex justify-center">
            <div class="inline-flex rounded-[calc(var(--gx-radius)*.75)] border border-line bg-surface p-1">
                @foreach($periods as $period)
                    <button type="button" data-period="{{ $period }}" class="rounded-[calc(var(--gx-radius)*.75)] px-4 py-2 text-sm font-semibold text-muted aria-pressed:bg-ink aria-pressed:text-paper transition">{{ __('site.period_name.'.$period) }}</button>
                @endforeach
            </div>
        </div>
    @endif
    @foreach($toggle ? $periods : [null] as $period)
        @php($group = $period ? $plans->where('billing_period', $period)->values() : $plans)
        <div @if($period) data-plan-period="{{ $period }}" @endif class="grid gap-4 {{ $group->count() >= 3 ? 'lg:grid-cols-3' : ($group->count() === 2 ? 'md:grid-cols-2 max-w-4xl mx-auto' : 'max-w-md mx-auto') }}">
            @foreach($group as $plan)
                @php($price = $plan->priceFor())
                <div class="relative flex flex-col rounded-[var(--gx-radius)] p-7 md:p-8 {{ $plan->is_popular ? 'bg-dark text-paper ring-1 ring-dark' : 'card' }}">
                    @if($plan->is_popular)<span class="absolute -top-3 left-7 rounded-[3px] bg-accent px-3 py-1 text-xs font-bold text-ink">{{ __('site.common.popular') }}</span>@endif
                    <h3 class="font-display text-xl font-semibold">{{ $plan->tr('name') }}</h3>
                    @if($s = $plan->tr('summary'))<p class="mt-1.5 text-sm {{ $plan->is_popular ? 'text-paper/60' : 'text-muted' }}">{{ $s }}</p>@endif
                    <div class="mt-6 flex items-baseline gap-1.5">
                        <span class="font-display text-4xl md:text-[2.6rem] font-semibold tracking-tight">{{ $price['amount'] > 0 ? money($price['amount'], $price['currency']) : __('site.checkout.free') }}</span>
                        @if($price['amount'] > 0)<span class="text-sm {{ $plan->is_popular ? 'text-paper/60' : 'text-muted' }}">{{ $plan->periodLabel() }}</span>@endif
                    </div>
                    @if($plan->compare_price_bdt && $price['currency'] === 'BDT' && $plan->compare_price_bdt > $plan->price_bdt)
                        <p class="mt-1 text-sm"><s class="opacity-50">{{ money($plan->compare_price_bdt) }}</s> <span class="ml-1 font-semibold {{ $plan->is_popular ? 'text-accent' : 'text-primary' }}">{{ __('site.common.save', ['percent' => bn_digits(round(100 - $plan->price_bdt / $plan->compare_price_bdt * 100))]) }}</span></p>
                    @endif
                    <a href="{{ route('checkout.show', $plan) }}" class="btn mt-7 w-full {{ $plan->is_popular ? 'btn-accent' : 'btn-dark' }}">{{ $plan->tr('cta_label') ?: __('site.common.get_started') }}</a>
                    @if(!empty($plan->features))
                        <ul class="mt-7 space-y-3 border-t pt-6 text-[15px] {{ $plan->is_popular ? 'border-white/10' : 'border-line' }}">
                            @foreach($plan->features as $f)
                                @php($on = $f['included'] ?? true)
                                <li class="flex gap-3 {{ $on ? '' : 'opacity-45' }}">
                                    @if($on)<svg class="mt-0.5 h-5 w-5 shrink-0 {{ $plan->is_popular ? 'text-accent' : 'text-primary' }}" viewBox="0 0 20 20" fill="currentColor"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>@else<svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path d="M5 10h10" stroke="currentColor" stroke-width="2"/></svg>@endif
                                    <span>{{ t($f['text'] ?? null) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
    <p class="mt-8 text-center text-sm text-muted">{{ __('site.checkout.currency_note', ['currency' => current_currency() === 'USD' ? 'USD' : 'BDT (৳)']) }} @if($product->type === 'saas'){{ __('site.checkout.license') }}@endif</p>
</div>
