@php
    $plans = $product->activePlans;
    $periods = $plans->pluck('billing_period')->unique()->values();
    $toggle = $periods->count() > 1 && $periods->count() <= 4;
@endphp
{{-- Plans sit side by side in one flat tray: each plan an inset panel, the most chosen one on deep green. --}}
<div @if($toggle) data-billing @endif class="mt-10">
    @if($toggle)
        <div class="mb-8 flex justify-center">
            <div class="inline-flex rounded-full bg-surface p-1">
                @foreach($periods as $period)
                    <button type="button" data-period="{{ $period }}" class="rounded-full px-4 py-2 text-sm font-semibold text-muted transition aria-pressed:bg-ink aria-pressed:text-paper">{{ __('site.period_name.'.$period) }}</button>
                @endforeach
            </div>
        </div>
    @endif
    @foreach($toggle ? $periods : [null] as $period)
        @php($group = $period ? $plans->where('billing_period', $period)->values() : $plans)
        <div @if($period) data-plan-period="{{ $period }}" @endif class="gx-tray {{ $group->count() >= 3 ? '' : ($group->count() === 2 ? 'mx-auto max-w-4xl' : 'mx-auto max-w-md') }}">
            <div class="grid gap-1.5 sm:gap-2 {{ $group->count() >= 3 ? 'gx-swipe-lg lg:grid-cols-3' : ($group->count() === 2 ? 'gx-swipe-md md:grid-cols-2' : '') }}">
                @foreach($group as $plan)
                    @php($price = $plan->priceFor())
                    <div class="gx-plan reveal {{ $plan->is_popular ? 'band-pine' : 'bg-paper' }}" style="--d:{{ $loop->index * 70 }}ms">
                        <div class="flex min-h-7 items-center justify-between gap-3">
                            <h3 class="text-[15px] font-semibold text-ink">{{ $plan->tr('name') }}</h3>
                            @if($plan->is_popular)<span class="rounded-full bg-spark px-2.5 py-1 text-[12px] font-semibold leading-none text-dark">{{ __('site.common.popular') }}</span>@endif
                        </div>
                        @if($s = $plan->tr('summary'))<p class="mt-1 text-sm leading-snug text-muted">{{ $s }}</p>@endif
                        <div class="mt-7 flex items-baseline gap-1.5">
                            <span class="font-display text-[2.6rem] font-semibold leading-none text-ink" style="letter-spacing:-.04em">{{ $price['amount'] > 0 ? money($price['amount'], $price['currency']) : __('site.checkout.free') }}</span>
                            @if($price['amount'] > 0)<span class="text-sm text-muted">{{ $plan->periodLabel() }}</span>@endif
                        </div>
                        <p class="mt-2 min-h-5 text-[13px] text-muted">
                            @if($plan->compare_price_bdt && $price['currency'] === 'BDT' && $plan->compare_price_bdt > $plan->price_bdt)
                                <s>{{ money($plan->compare_price_bdt) }}</s> <span class="ml-1 font-semibold text-primary">{{ __('site.common.save', ['percent' => bn_digits(round(100 - $plan->price_bdt / $plan->compare_price_bdt * 100))]) }}</span>
                            @elseif($plan->delivery_days)
                                {{ __('site.checkout.delivery') }}: {{ __('site.checkout.delivery_days', ['days' => bn_digits((string) $plan->delivery_days)]) }}
                            @endif
                        </p>
                        <a href="{{ !empty($buyHere) ? $product->url().'?plan='.$plan->id.'#buy' : route('checkout.show', $plan) }}" class="btn mt-6 w-full !rounded-full {{ $plan->is_popular ? 'btn-primary' : 'btn-dark' }}">{{ $plan->tr('cta_label') ?: __('site.common.get_started') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                        @if(!empty($plan->features))
                            <ul class="mt-7 border-t border-line pt-2 text-[14.5px]">
                                @foreach($plan->features as $f)
                                    @php($on = $f['included'] ?? true)
                                    <li class="flex items-start gap-3 py-2 {{ $on ? 'text-ink' : 'text-muted line-through decoration-1 opacity-60' }}">
                                        <svg class="mt-[3px] h-4 w-4 shrink-0 {{ $on ? 'text-primary' : '' }}" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if($on)<path d="m3.5 8.5 3 3 6-7"/>@else<path d="M4 8h8"/>@endif</svg>
                                        <span>{{ t($f['text'] ?? null) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    <p class="mt-6 text-center text-sm text-muted">{{ __('site.checkout.currency_note', ['currency' => ($plans->first()?->priceFor()['currency'] ?? 'BDT') === 'USD' ? 'USD' : 'BDT (৳)']) }} @if($product->type === 'saas'){{ __('site.checkout.license') }}@endif</p>
</div>
