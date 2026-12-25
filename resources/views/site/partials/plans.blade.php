@php
    $order = array_keys(\App\Models\Plan::PERIODS);
    $plans = ($planList ?? $product->activePlans)->sortBy(fn ($p) => [array_search($p->billing_period, $order, true), (float) $p->price_bdt])->values();
    // An online tool shows its free trial as a line of its own, so the cards and the period switch hold only the paid plans.
    $tool = \App\Services\OnlineTools::is($product->license_product_code);
    $toolTrial = $tool ? $plans->firstWhere('is_trial', true) : null;
    $plans = $tool ? $plans->where('is_trial', false)->values() : $plans;
    $periods = $plans->pluck('billing_period')->unique()->values();
    // Tiers: several plans share a period (Starter · Business · Enterprise, each monthly / 6 months / yearly) → a period switch over the tier cards.
    // One plan per period (Excel tools: Monthly · 6 months · Yearly · Lifetime) → one card per period, side by side.
    $tiered = $plans->groupBy('billing_period')->contains(fn ($g) => $g->count() > 1);
    $toggle = $tiered && $periods->count() > 1;
    $default = $plans->firstWhere('is_popular', true)?->billing_period ?? $periods->first();
    $groups = $toggle ? $plans->groupBy('billing_period') : collect(['all' => $plans]);
    // A tool with its own price table sells the same few packages in several sizes (both-25: up to 25 workers), so the visitor
    // picks the size first and sees only the cards of that size.
    $sizeOf = fn ($p) => preg_match('/-(\d+)$/', (string) $p->license_plan, $m) ? (int) $m[1] : 0;
    $sizes = $toggle && config("tools.{$product->license_product_code}.prices") ? $plans->map($sizeOf)->filter()->unique()->sort()->values() : collect();
    $sized = $sizes->count() > 1;
    if ($sized) {
        $size = $sizeOf($toolTrial ?? $plans->first());
        $size = $sizes->contains($size) ? $size : $sizes->first();
        $default = $periods->first();
    }
    $currency = $plans->first()?->priceFor()['currency'] ?? 'BDT';
    $tones = ['lime', 'pine', 'sand', 'lake'];
    // Saving on a longer period, against the same tier billed monthly (e.g. "2 months free" on yearly).
    $monthly = $plans->where('billing_period', 'monthly')->keyBy(fn ($p) => mb_strtolower($p->tr('name', 'en')));
    $months = ['quarterly' => 3, 'half_yearly' => 6, 'yearly' => 12];
@endphp
{{-- Plan cards: hairline cards with a thin tone bar on top; the most chosen plan sits on deep green. --}}
@if($toolTrial)
    <div class="reveal mx-auto mt-10 flex max-w-4xl flex-wrap items-center justify-between gap-x-8 gap-y-4 rounded-[12px] border border-line bg-paper p-5 sm:p-6">
        <div class="min-w-0 flex-1 basis-72"><p class="font-display text-lg font-semibold text-ink">{{ \App\Services\OnlineTools::text($product->license_product_code, 'trial_title') }}</p><p class="mt-1 text-sm text-muted">{{ \App\Services\OnlineTools::text($product->license_product_code, 'trial_text') }}</p></div>
        <a href="{{ route('checkout.show', $toolTrial) }}" class="btn btn-dark">{{ \App\Services\OnlineTools::text($product->license_product_code, 'try_free') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
    </div>
@endif
<div data-currency-scope @if($toggle) data-billing data-default="{{ $default }}" @endif @if($sized) data-default-size="{{ $size }}" @endif class="mt-10">
    @if($sized)
        <div class="mb-6 text-center">
            <p class="mb-3 text-sm font-semibold text-ink" id="plan-size">{{ __('site.checkout.waiting_sizes') }}</p>
            <div class="gx-seg" role="group" aria-labelledby="plan-size">
                @foreach($sizes as $s)
                    <button type="button" data-size="{{ $s }}" aria-pressed="{{ $s === $size ? 'true' : 'false' }}">{{ bn_digits((string) $s) }}</button>
                @endforeach
            </div>
        </div>
    @endif
    <div class="mb-8 flex flex-wrap items-center justify-center gap-3">
        @if($toggle)
            <div class="gx-seg" role="group" aria-label="{{ __('site.checkout.billing') }}">
                @foreach($periods as $period)
                    <button type="button" data-period="{{ $period }}" aria-pressed="{{ $period === $default ? 'true' : 'false' }}">{{ __('site.period_name.'.$period) }}</button>
                @endforeach
            </div>
        @endif
        {{-- ৳ / ₹ / $ switch: only currencies that are on and have a rate (Admin → Payments → Currency). --}}
        @php
            $switch = collect(\App\Support\Currency::available())->filter(fn ($c) => \App\Support\Currency::rate($c) > 0);
        @endphp
        @if($switch->count() > 1)
            <div class="gx-seg gx-seg-sm" role="group" aria-label="{{ __('site.checkout.currency') }}">
                @foreach($switch as $c)
                    <a href="{{ route('currency', $c) }}" rel="nofollow" aria-pressed="{{ $currency === $c ? 'true' : 'false' }}">{{ currency_symbol($c) }} {{ $c }}</a>
                @endforeach
            </div>
        @endif
    </div>
    @foreach($groups as $period => $group)
        <div @if($toggle) data-plan-period="{{ $period }}" @if($period !== $default) hidden @endif @endif
             class="grid gap-4 {{ ($n = $sized ? $group->groupBy($sizeOf)->max->count() : $group->count()) >= 4 ? 'gx-swipe-lg lg:grid-cols-4' : ($n === 3 ? 'gx-swipe-lg lg:grid-cols-3' : ($n === 2 ? 'gx-swipe-md mx-auto max-w-4xl md:grid-cols-2' : 'mx-auto max-w-md')) }}">
            @foreach($group as $plan)
                @php
                    $best = $sized ? str_starts_with((string) $plan->license_plan, 'both-') : $plan->is_popular;
                    $price = $plan->priceFor();
                    $old = $plan->comparePriceFor();
                    $base = $months[$plan->billing_period] ?? null ? $monthly->get(mb_strtolower($plan->tr('name', 'en'))) : null;
                    $baseTotal = $base ? $base->priceFor()['amount'] * $months[$plan->billing_period] : 0;
                    $saving = $baseTotal > 0 && $price['amount'] > 0 && $price['amount'] < $baseTotal ? (int) round(100 - $price['amount'] / $baseTotal * 100) : 0;
                @endphp
                <div class="gx-pcard reveal {{ $best ? 'is-popular band-pine' : '' }}" @if($sized) data-plan-size="{{ $sizeOf($plan) }}" @if($sizeOf($plan) !== $size) hidden @endif @endif data-tone="{{ $tones[$loop->index % 4] }}" style="--d:{{ $loop->index * 70 }}ms">
                    <div class="flex min-h-7 items-center justify-between gap-3">
                        <h3 class="text-base font-semibold text-ink">{{ $toggle || $tiered ? $plan->tr('name') : ($plan->tr('name') ?: __('site.period_name.'.$plan->billing_period)) }}</h3>
                        @if($best)
                            <span class="rounded-[5px] bg-spark px-2 py-1 text-xs font-semibold leading-none text-dark">{{ __($tool ? 'site.common.recommended' : 'site.common.popular') }}</span>
                        @elseif($saving >= 5)
                            <span class="gx-save">{{ __('site.common.save', ['percent' => bn_digits((string) $saving)]) }}</span>
                        @endif
                    </div>
                    @if($s = $plan->tr('summary'))<p class="mt-1.5 min-h-10 text-xs leading-snug text-muted">{{ $s }}</p>@endif

                    <div class="mt-6 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                        <span class="font-display text-[2.5rem] font-semibold leading-none text-ink" style="letter-spacing:-.04em">{{ $price['amount'] > 0 ? money($price['amount'], $price['currency']) : __('site.checkout.free') }}</span>
                        @if($price['amount'] > 0)<span class="text-xs text-muted">{{ $plan->periodLabel() }}</span>@endif
                    </div>
                    <p class="mt-2 min-h-5 text-xs text-muted">
                        @if($old)
                            <s>{{ money($old, $price['currency']) }}</s> <span class="ml-1 font-semibold text-primary">{{ __('site.common.save', ['percent' => bn_digits((string) round(100 - $price['amount'] / $old * 100))]) }}</span>
                        @elseif($plan->delivery_days)
                            {{ __('site.checkout.delivery') }}: {{ __('site.checkout.delivery_days', ['days' => bn_digits((string) $plan->delivery_days)]) }}
                        @elseif($baseTotal > 0 && $saving >= 5)
                            <s>{{ money($baseTotal, $price['currency']) }}</s> {{ __('site.plans.if_monthly') }}
                        @endif
                    </p>

                    <a href="{{ !empty($buyHere) ? ($buyBase ?? $product->url()).'?plan='.$plan->id.'#buy' : route('checkout.show', $plan) }}" data-gx-event="AddToCart" data-gx-data="{{ json_encode(\App\Support\TrackEvents::plan($plan)) }}" class="btn mt-6 w-full {{ $best ? 'btn-accent' : 'btn-dark' }}">{{ $plan->tr('cta_label') ?: __('site.common.get_started') }} <span class="gx-arrow" aria-hidden="true">→</span></a>

                    @if(!empty($plan->features))
                        <p class="mt-7 text-xs font-semibold text-muted">{{ __('site.plans.included') }}</p>
                        <ul class="mt-2 text-sm">
                            @foreach($plan->features as $f)
                                <li class="flex items-start gap-2.5 py-[7px] {{ ($on = $f['included'] ?? true) ? 'text-ink' : 'text-muted line-through decoration-1 opacity-60' }}">
                                    <span class="gx-check {{ $on ? '' : 'is-off' }}" aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">@if($on)<path d="m4 8.5 2.5 2.5L12 5.5"/>@else<path d="M4.5 8h7"/>@endif</svg></span>
                                    <span>{{ t($f['text'] ?? null) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
    <p class="mt-7 text-center text-xs text-muted">
        {{ match ($currency) { 'USD' => __('site.plans.usd_note'), 'INR' => __('site.plans.inr_note'), default => __('site.checkout.currency_note', ['currency' => 'BDT (৳)']) } }}
        @if($tool){{ \App\Services\OnlineTools::text($product->license_product_code, 'once') }}@elseif($product->sellsLicense()){{ __('site.checkout.license') }}@endif
    </p>
</div>
