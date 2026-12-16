{{-- Popup campaigns (Admin → Sales & Orders → Coupons → Popup campaigns). Page, audience and dates are checked here;
     trigger, device and how often it shows are up to resources/js/app.js. At most one shows per page view. --}}
@php
    $popups = request()->routeIs('checkout.*', 'orders.*', 'portal.*') ? collect() : \App\Models\PopupCampaign::forRequest(request()->path(), auth()->check())->take(3);
    $cur = current_currency();
@endphp
@foreach($popups as $p)
    @php
        $coupon = $p->coupon;
        $next = $p->button_url ?: (request()->getRequestUri() ?: '/');
        $applyUrl = $coupon ? route('coupon.apply', $coupon->code).'?next='.urlencode($next) : null;
        $label = $p->tr('button_label') ?: ($coupon && $p->coupon_action === 'apply' ? __('promo.popup.apply') : null);
    @endphp
    <div class="gx-popup" data-popup="{{ $p->id }}" data-style="{{ $p->style }}" data-trigger="{{ $p->trigger }}" data-delay="{{ (int) $p->delay_seconds }}"
         data-scroll="{{ (int) $p->scroll_percent }}" data-devices="{{ $p->devices }}" data-frequency="{{ $p->frequency }}" data-days="{{ (int) $p->frequency_days }}"
         @if($p->starts_at) data-starts="{{ $p->starts_at->getTimestampMs() }}" @endif @if($p->ends_at) data-ends="{{ $p->ends_at->getTimestampMs() }}" @endif
         data-hit="{{ route('promo.hit', $p->id) }}" role="dialog" aria-modal="{{ $p->style === 'modal' ? 'true' : 'false' }}" aria-labelledby="gx-popup-h-{{ $p->id }}" hidden>
        @if($p->style === 'top_bar')
            <div class="gx-popup-bar">
                <div class="container-x flex min-h-12 flex-wrap items-center justify-center gap-x-4 gap-y-1.5 py-2 pr-12 text-sm">
                    <strong id="gx-popup-h-{{ $p->id }}" class="font-semibold">{{ $p->tr('heading') }}</strong>
                    @if($p->tr('body'))<span class="opacity-80">{{ $p->tr('body') }}</span>@endif
                    @if($coupon)
                        <button type="button" class="gx-popup-code !py-1" data-copy="{{ $coupon->code }}" data-copied="{{ __('promo.popup.copied') }}" data-popup-click>{{ $coupon->code }}</button>
                    @endif
                    @if($coupon && $p->coupon_action === 'apply')
                        <a href="{{ $applyUrl }}" class="font-semibold underline underline-offset-4" data-popup-click>{{ $label }} →</a>
                    @elseif($label && $p->button_url)
                        <a href="{{ $p->button_url }}" class="font-semibold underline underline-offset-4" data-popup-click>{{ $label }} →</a>
                    @endif
                </div>
                <button type="button" class="gx-popup-x" data-popup-close aria-label="{{ __('promo.popup.close') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
            </div>
        @else
            @if($p->style === 'modal')<div class="gx-popup-backdrop" data-popup-close></div>@endif
            <div class="gx-popup-card">
                <button type="button" class="gx-popup-x" data-popup-close aria-label="{{ __('promo.popup.close') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
                @if($p->image)<img src="{{ media($p->image) }}" alt="" loading="lazy" decoding="async" class="gx-popup-img">@endif
                <div class="p-6 sm:p-7">
                    @if($coupon)<p class="text-xs font-semibold uppercase tracking-[.14em] text-primary">{{ __('promo.popup.off', ['value' => $coupon->label($cur)]) }}</p>@endif
                    <h2 id="gx-popup-h-{{ $p->id }}" class="mt-2 font-display text-2xl font-semibold leading-tight text-ink" style="letter-spacing:-.02em">{{ $p->tr('heading') }}</h2>
                    @if($p->tr('body'))<p class="mt-2.5 text-sm leading-relaxed text-muted">{{ $p->tr('body') }}</p>@endif
                    @if($coupon)
                        <div class="mt-5 flex items-center justify-between gap-3 rounded-xl border border-dashed border-primary/40 bg-surface px-4 py-3">
                            <span><span class="block text-xs text-muted">{{ __('promo.popup.code') }}</span><span class="font-mono text-lg font-semibold tracking-wider text-ink">{{ $coupon->code }}</span></span>
                            <button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $coupon->code }}" data-copied="{{ __('promo.popup.copied') }}" data-popup-click>{{ __('promo.popup.copy') }}</button>
                        </div>
                        @if($coupon->ends_at)<p class="mt-2 text-xs text-muted">{{ __('promo.popup.ends', ['date' => $coupon->ends_at->translatedFormat('d M Y')]) }}</p>@endif
                    @endif
                    @if($coupon && $p->coupon_action === 'apply')
                        <a href="{{ $applyUrl }}" class="btn btn-primary mt-5 w-full justify-center" data-popup-click>{{ $label }}</a>
                    @elseif($label && $p->button_url)
                        <a href="{{ $p->button_url }}" class="btn btn-primary mt-5 w-full justify-center" data-popup-click>{{ $label }}</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endforeach
