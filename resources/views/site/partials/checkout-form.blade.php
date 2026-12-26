{{-- The order form: account, details and payment on the left, a sticky order summary on the right. Used by the checkout page
     and by a product's sales page ("Order form" section). Calm surfaces instead of lines: each step is one soft card. --}}
@php
    $product = $plan->product;
    $manual = collect(setting('payment.manual_methods', []));
    $user = auth()->user();
    // $total / $discount are the Taka charged; $display is the visitor's currency (৳, ₹ or $), see CheckoutController::prepare().
    $display ??= ['currency' => 'BDT', 'list' => (float) $plan->price_bdt, 'subtotal' => (float) $plan->price_bdt, 'discount' => $discount, 'total' => $total];
    $cur = $display['currency'];
    $foreign = $cur !== 'BDT' && $total > 0;
    $customPrice ??= null;
    $autoRenew ??= null;
    $change ??= null;
    $toolChange ??= null;
    $upgradeLicense ??= null;
    $extraFields = \App\Support\CheckoutFields::for($plan);
    $extraOpen = ! setting('checkout.collapsed', false) || collect($extraFields)->contains(fn ($f) => ! empty($f['required']) || old('f_'.$f['key']));
    $wa = setting('general.whatsapp');
    $phone = setting('general.phone');
    $couponOpen = $coupon || $couponError || $errors->has('coupon') || old('coupon');
    $step = 0;
    $subscription = $product->isSubscription();
@endphp
@if(empty($methods))
    <div class="gx-co-card mt-8 max-w-xl"><p class="text-lg text-ink">{{ __('site.checkout.unavailable') }}</p><a href="{{ url('/contact') }}" class="btn btn-dark mt-6">{{ __('site.common.contact_us') }}</a></div>
@else
<form method="post" action="{{ route('checkout.store', $plan) }}" class="gx-co mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_400px] lg:items-start xl:gap-10" data-track
      data-capture="{{ route('checkout.capture', $plan) }}" data-event="AddPaymentInfo" data-event-data="{{ json_encode(\App\Support\TrackEvents::plan($plan, [], (float) $total)) }}">
    @csrf
    <input type="hidden" name="cart_token" value="" data-cart-token>
    <input type="hidden" name="renew" value="{{ $renewal ? 1 : 0 }}">
    @if($renewLicense)<input type="hidden" name="renew_license" value="{{ $renewLicense->license_id }}">@endif
    @if($upgradeLicense)<input type="hidden" name="upgrade_license" value="{{ $upgradeLicense->license_id }}">@endif

    <div class="space-y-5">
        @if($errors->any())
            <div class="rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-800 ring-1 ring-red-200" role="alert"><ul class="list-disc space-y-0.5 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        @if($renewLicense)
            <div class="gx-co-note">
                <x-site.icon name="arrow-path" class="h-5 w-5 shrink-0 text-primary" />
                <span><strong class="font-semibold">{{ \App\Support\Wording::for($subscription, __('site.checkout.renewing', ['id' => $renewLicense->label()])) }}</strong>
                @if($renewLicense->expires_at)<span class="block text-muted">{{ __('site.checkout.renew_expires', ['date' => $renewLicense->expires_at->format('d M Y')]) }}</span>@endif</span>
            </div>
        @endif
        @if($autoRenew)
            {{-- Same package bought again: added onto the license they already have, unless they want a separate one. --}}
            <div class="rounded-[10px] bg-surface px-5 py-4 text-sm">
                <p>{{ \App\Support\Wording::for($subscription, __($autoRenew->expires_at ? 'site.checkout.extends' : 'site.checkout.extends_no_date', ['id' => $autoRenew->label(), 'date' => $autoRenew->expires_at?->format('d M Y'), 'months' => trans_choice('portal.months', (int) $plan->termMonths(), ['n' => bn_digits((string) $plan->termMonths())])])) }}</p>
                <a href="{{ request()->fullUrlWithQuery(['new_license' => 1]) }}" class="mt-2 inline-block text-xs font-semibold text-primary underline-offset-4 hover:underline">{{ \App\Support\Wording::for($subscription, __('site.checkout.new_license')) }}</a>
            </div>
        @elseif(request()->boolean('new_license'))
            <input type="hidden" name="new_license" value="1">
        @endif
        @if($toolChange)
            <div class="rounded-[10px] bg-surface px-5 py-4 text-sm"><p>{{ \App\Services\ToolPrices::message($toolChange) }}</p></div>
        @endif
        @if($upgradeLicense)
            <div class="rounded-[10px] bg-surface px-5 py-4 text-sm"><strong>{{ \App\Support\Wording::for($subscription, __('site.checkout.upgrading', ['id' => $upgradeLicense->label()])) }}</strong></div>
        @endif

        @if($change)
            <div class="gx-co-note" data-plan-change>
                <x-site.icon name="arrow-path" class="h-5 w-5 shrink-0 text-primary" />
                <span><strong class="font-semibold">{{ __('site.checkout.change_to', ['from' => $change['old']->tr('name'), 'to' => $plan->tr('name')]) }}</strong>
                <span class="block text-muted">{{ __('site.checkout.change_how', ['diff' => money($change['to'] - $change['from']), 'of' => bn_digits((string) $change['of']), 'days' => bn_digits((string) $change['days']), 'date' => bn_digits($change['until']->translatedFormat('d M Y'))]) }}</span></span>
            </div>
        @endif

        {{-- 1. Account --}}
        <fieldset class="gx-co-card" data-account>
            <legend class="sr-only">{{ __('site.checkout.account_step') }}</legend>
            <h2 class="gx-co-h"><span class="gx-co-no">{{ ++$step }}</span>{{ __('site.checkout.account_step') }}</h2>
            @auth
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-surface px-4 py-3 text-sm">
                    <span class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-ink text-sm font-bold text-paper">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span><strong class="block font-semibold">{{ __('site.checkout.signed_in_as', ['name' => $user->name]) }}</strong><span class="text-muted">{{ $user->email }}</span></span>
                    </span>
                    <button type="submit" form="logout-form" class="text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline">{{ __('site.checkout.not_you') }}</button>
                </div>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="c-name">{{ __('site.form.name') }}</label><input id="c-name" name="customer_name" required class="field" value="{{ old('customer_name', $user->name) }}" autocomplete="name"></div>
                    <div><label class="label" for="c-phone">{{ __('site.form.phone') }}</label><input id="c-phone" name="phone" required class="field" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX"></div>
                </div>
            @else
                @php $mode = old('account_mode', request('account') === 'login' ? 'login' : 'register'); @endphp
                <p class="mt-1.5 text-sm text-muted">{{ \App\Support\Wording::for($subscription, __('site.checkout.account_why')) }}</p>
                @include('partials.social-buttons', ['return' => '/'.ltrim(request()->getRequestUri(), '/'), 'class' => 'mt-5'])
                <div class="gx-co-seg mt-5" role="radiogroup">
                    <label><input type="radio" name="account_mode" value="register" class="sr-only" data-account-mode @checked($mode === 'register')>{{ __('site.checkout.tab_new') }}</label>
                    <label><input type="radio" name="account_mode" value="login" class="sr-only" data-account-mode @checked($mode === 'login')>{{ __('site.checkout.tab_login') }}</label>
                </div>
                <div data-account-panel="register" @if($mode !== 'register') hidden @endif class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="c-name">{{ __('site.form.name') }}</label><input id="c-name" name="customer_name" class="field" value="{{ old('customer_name') }}" autocomplete="name" data-required></div>
                    <div><label class="label" for="c-phone">{{ __('site.form.phone') }}</label><input id="c-phone" name="phone" class="field" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" data-required></div>
                    <div><label class="label" for="c-email">{{ __('site.form.email') }}</label><input id="c-email" type="email" name="email" class="field" value="{{ old('email') }}" autocomplete="email" data-required></div>
                    <div><label class="label" for="c-password">{{ __('site.checkout.choose_password') }}</label><input id="c-password" type="password" name="password" minlength="8" class="field" autocomplete="new-password" data-required><p class="mt-1.5 text-xs text-muted">{{ __('site.checkout.password_hint') }}</p></div>
                </div>
                <div data-account-panel="login" @if($mode !== 'login') hidden @endif class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="l-email">{{ __('site.form.email') }}</label><input id="l-email" type="email" name="login_email" class="field" value="{{ old('login_email') }}" autocomplete="username" data-required></div>
                    <div><label class="label" for="l-password">{{ __('site.form.password') }}</label><input id="l-password" type="password" name="login_password" class="field" autocomplete="current-password" data-required>
                        <a href="{{ route('password.request') }}" class="mt-1.5 inline-block text-xs text-muted hover:text-ink" target="_blank">{{ __('site.account.forgot') }}</a></div>
                </div>
            @endauth
        </fieldset>

        {{-- 2. Business details (Admin → Settings → Checkout form) --}}
        @if($extraFields)
        <fieldset class="gx-co-card">
            <legend class="sr-only">{{ t(setting('checkout.title')) ?: __('site.checkout.extra') }}</legend>
            <details class="group/extra" @if($extraOpen) open @endif>
                <summary class="gx-co-h cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                    <span class="gx-co-no">{{ ++$step }}</span>{{ t(setting('checkout.title')) ?: __('site.checkout.extra') }}
                    <span class="ml-auto text-sm font-medium text-muted group-open/extra:hidden">+ {{ __('site.checkout.add_details') }}</span>
                </summary>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach($extraFields as $f)
                        @php
                            $name = 'f_'.$f['key'];
                            $value = old($name, $f['key'] === 'company' ? $user?->company : null);
                            $label = t($f['label'] ?? null);
                            $hint = t($f['placeholder'] ?? null);
                            $req = ! empty($f['required']);
                        @endphp
                        <div class="{{ ! empty($f['wide']) || ($f['type'] ?? '') === 'textarea' ? 'sm:col-span-2' : '' }}">
                            <label class="label" for="cf-{{ $f['key'] }}">{{ $label }}@unless($req) <span class="font-normal text-muted">({{ __('site.form.optional') }})</span>@endunless</label>
                            @if(($f['type'] ?? 'text') === 'textarea')
                                <textarea id="cf-{{ $f['key'] }}" name="{{ $name }}" rows="3" class="field" placeholder="{{ $hint }}" @required($req)>{{ $value }}</textarea>
                            @elseif(($f['type'] ?? 'text') === 'select')
                                <select id="cf-{{ $f['key'] }}" name="{{ $name }}" class="field" @required($req)>
                                    <option value="">{{ __('site.form.choose') }}</option>
                                    @foreach(\App\Support\CheckoutFields::options($f) as $v => $text)<option value="{{ $v }}" @selected($value === $v)>{{ $text }}</option>@endforeach
                                </select>
                            @else
                                <input id="cf-{{ $f['key'] }}" name="{{ $name }}" type="{{ in_array($f['type'] ?? 'text', ['url', 'tel', 'email', 'number'], true) ? ($f['type'] === 'url' ? 'text' : $f['type']) : 'text' }}"
                                       @if(($f['type'] ?? '') === 'url') inputmode="url" autocapitalize="off" @endif @if(($f['type'] ?? '') === 'tel') inputmode="tel" @endif
                                       @if($f['key'] === 'company') autocomplete="organization" @endif
                                       class="field" value="{{ $value }}" placeholder="{{ $hint }}" @required($req)>
                            @endif
                            @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </details>
        </fieldset>
        @endif

        {{-- 3. Payment --}}
        <fieldset class="gx-co-card">
            <legend class="sr-only">{{ __('site.checkout.payment') }}</legend>
            <h2 class="gx-co-h"><span class="gx-co-no">{{ ++$step }}</span>{{ __('site.checkout.payment') }}
                <span class="ml-auto hidden items-center gap-1.5 text-xs font-medium text-muted sm:inline-flex"><x-site.icon name="lock-closed" class="h-4 w-4 text-primary" />{{ __('promo.checkout.secure_badge') }}</span></h2>
            <div class="mt-5 grid gap-3">
                @include('site.partials.payment-methods', ['methods' => $methods, 'manual' => $manual])
            </div>
        </fieldset>

        {{-- Why it is safe to buy here --}}
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="gx-co-trust"><x-site.icon name="bolt" class="h-5 w-5 text-primary" /><span><strong>{{ __('promo.checkout.instant') }}</strong>{{ $product->sellsLicense() ? __($subscription ? 'site.checkout.subscription' : 'promo.checkout.instant_text') : __('promo.checkout.instant_service') }}</span></div>
            <div class="gx-co-trust"><x-site.icon name="shield-check" class="h-5 w-5 text-primary" /><span><strong>{{ __('promo.checkout.licensed') }}</strong>{{ __('site.checkout.trust_encrypted') }} · {{ __('site.checkout.trust_receipt') }}</span></div>
            <div class="gx-co-trust"><x-site.icon name="lifebuoy" class="h-5 w-5 text-primary" /><span><strong>{{ __('promo.checkout.help') }}</strong>
                @if($wa)<a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $wa) }}" target="_blank" rel="noopener" class="font-medium text-primary hover:underline">{{ __('promo.checkout.whatsapp') }} →</a>
                @elseif($phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $phone) }}" class="font-medium text-primary hover:underline">{{ __('promo.checkout.call', ['phone' => bn_digits($phone)]) }}</a>
                @else{{ __('promo.checkout.help_text') }}@endif</span></div>
        </div>
    </div>

    {{-- Order summary: sticky on large screens --}}
    <aside class="gx-co-summary lg:sticky lg:top-24">
        <h2 class="text-xs font-semibold uppercase tracking-[.14em] text-muted">{{ __('site.checkout.summary') }}</h2>
        <div class="mt-4 flex items-start gap-3.5">
            @if($product->logo)<img src="{{ media($product->logo) }}" alt="" class="h-12 w-12 shrink-0 rounded-xl bg-white object-contain p-1.5 ring-1 ring-line">@else<span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-surface text-primary"><x-site.icon name="{{ $product->sellsLicense() ? 'key' : 'sparkles' }}" class="h-6 w-6" /></span>@endif
            <div class="min-w-0">
                <p class="font-semibold leading-snug text-ink">{{ $product->tr('name') }}</p>
                <p class="mt-0.5 text-sm text-muted">{{ $plan->tr('name') }} @unless($change)· {{ __('site.period_name.'.$plan->billing_period) }}@endunless @if($renewal) · {{ __('site.order.renew') }}@endif</p>
                @if($customPrice)<span class="mt-2 inline-block rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary" data-locked-rate>{{ __($customPrice->applies_to === 'all' ? 'site.checkout.locked_rate_all' : 'site.checkout.locked_rate') }}</span>@endif
            </div>
        </div>

        @if(!empty($plan->features))
            <ul class="mt-5 space-y-2 text-sm text-muted">
                @foreach(collect($plan->features)->where('included', '!==', false)->take(5) as $f)<li class="flex gap-2.5"><span class="gx-check"><svg viewBox="0 0 20 20" fill="currentColor"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg></span>{{ t($f['text'] ?? null) }}</li>@endforeach
            </ul>
        @endif

        <dl class="mt-6 space-y-2.5 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('site.checkout.billing') }}</dt><dd class="text-ink">{{ $change ? trans_choice('portal.change_days', $change['days'], ['n' => bn_digits((string) $change['days'])]) : __('site.period_name.'.$plan->billing_period) }}</dd></div>
            @if($plan->delivery_days)<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('site.checkout.delivery') }}</dt><dd class="text-ink">{{ __('site.checkout.delivery_days', ['days' => bn_digits((string) $plan->delivery_days)]) }}</dd></div>@endif
            @if($customPrice && $display['list'] > $display['subtotal'])
                <div class="flex justify-between gap-4 text-muted"><dt>{{ __('site.checkout.was') }}</dt><dd><s>{{ money($display['list'], $cur) }}</s></dd></div>
            @endif
            <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('site.checkout.subtotal') }}</dt><dd class="text-ink">{{ $display['subtotal'] > 0 ? money($display['subtotal'], $cur) : __('site.checkout.free') }}</dd></div>
            @if($discount > 0)
                <div class="flex justify-between gap-4 text-primary"><dt class="inline-flex items-center gap-1.5"><x-site.icon name="tag" class="h-4 w-4" />{{ __('site.checkout.discount') }} <span class="rounded-md bg-primary/10 px-1.5 py-px font-mono text-xs font-semibold">{{ $coupon->code }}</span></dt><dd class="font-medium">−{{ money($display['discount'], $cur) }}</dd></div>
            @endif
        </dl>

        @if((float) $plan->price_bdt > 0 && ! $change)
            <details class="gx-co-coupon mt-4" @if($couponOpen) open @endif>
                <summary class="cursor-pointer list-none text-sm font-medium text-primary hover:underline [&::-webkit-details-marker]:hidden">{{ $coupon ? __('promo.coupon.applied', ['code' => $coupon->code]) : __('promo.coupon.have_code') }}</summary>
                <div class="mt-2.5 flex gap-2">
                    <label for="coupon" class="sr-only">{{ __('site.checkout.coupon') }}</label>
                    <input id="coupon" name="coupon" value="{{ old('coupon', $coupon?->code) }}" class="field !py-2.5 font-mono uppercase" autocomplete="off" placeholder="{{ __('site.checkout.coupon') }}" data-coupon-input>
                    <button type="button" class="btn btn-ghost btn-sm shrink-0" data-coupon-apply>{{ __('site.checkout.apply') }}</button>
                </div>
                @if($couponError)<p class="mt-1.5 text-sm text-red-600">{{ $couponError }}</p>@endif
                @error('coupon')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </details>
        @endif

        <div class="mt-5 flex items-end justify-between gap-3 border-t border-line pt-5">
            <span class="text-sm font-semibold text-ink">{{ __('site.checkout.total') }}</span>
            <span class="text-right">
                <span class="block font-display text-[2rem] font-semibold leading-none text-ink" style="letter-spacing:-.03em">{{ $total > 0 ? money($display['total'], $cur) : __('site.checkout.free') }}</span>
                @if($discount > 0)<span class="mt-1.5 block text-xs font-medium text-primary">{{ __('promo.coupon.saved', ['amount' => money($display['discount'], $cur)]) }}</span>@endif
            </span>
        </div>
        @if($foreign)<p class="mt-2 text-right text-xs text-muted">{{ __('site.checkout.charged_as', ['shown' => money($display['total'], $cur), 'bdt' => money($total)]) }}</p>@endif

        @if($plan->deposit_percent && $total > 0 && ! $change)
            @php $now = round($total * $plan->deposit_percent / 100); @endphp
            <fieldset class="mt-5 space-y-2 text-sm">
                <legend class="mb-2 text-sm font-semibold">{{ __('site.checkout.how_pay') }}</legend>
                <label class="gx-co-option">
                    <span class="flex items-center gap-3"><input type="radio" name="pay_deposit" value="1" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('pay_deposit', '1') === '1')>{{ __('site.checkout.pay_deposit', ['percent' => bn_digits((string) $plan->deposit_percent)]) }}</span>
                    <strong>{{ money($now) }}</strong>
                </label>
                <label class="gx-co-option">
                    <span class="flex items-center gap-3"><input type="radio" name="pay_deposit" value="0" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('pay_deposit') === '0')>{{ __('site.checkout.pay_full') }}</span>
                    <strong>{{ money($total) }}</strong>
                </label>
                <p class="text-xs text-muted">{{ __('site.checkout.deposit_note', ['amount' => money($total - $now)]) }}</p>
            </fieldset>
        @endif

        <label class="mt-6 flex gap-3 text-sm">
            <input type="checkbox" name="agree" value="1" required class="mt-0.5 h-4 w-4 shrink-0 accent-[var(--gx-primary)]" @checked(old('agree'))>
            <span>{!! __('site.checkout.agree', ['terms' => '<a class="link-u font-medium" target="_blank" href="'.url('/terms').'">'.__('site.checkout.terms').'</a>', 'refund' => '<a class="link-u font-medium" target="_blank" href="'.url('/refund-policy').'">'.__('site.checkout.refund').'</a>']) !!}</span>
        </label>
        @if(setting('marketing.checkout_opt_in', true))
            <label class="mt-3 flex gap-3 text-sm text-muted">
                <input type="checkbox" name="marketing_opt_in" value="1" class="mt-0.5 h-4 w-4 shrink-0 accent-[var(--gx-primary)]" @checked(old('marketing_opt_in'))>
                <span>{{ __('site.marketing.opt_in') }}</span>
            </label>
        @endif
        <button type="submit" data-loading="{{ __('site.form.sending') }}" class="btn btn-primary mt-6 w-full justify-center gap-2 !py-4 text-base">
            <x-site.icon name="lock-closed" class="h-[18px] w-[18px]" />
            {{ $total <= 0 ? __('site.checkout.place') : ($plan->deposit_percent && ! $change ? __('site.checkout.continue_pay') : __('site.checkout.pay', ['amount' => money($total)])) }}
        </button>
        <p class="mt-4 text-center text-xs leading-relaxed text-muted">{{ __('site.checkout.secure') }} @if($product->sellsLicense()){{ __($subscription ? 'site.checkout.subscription' : 'site.checkout.license') }}@endif</p>
        <div class="mt-4 flex items-center justify-center gap-x-4 gap-y-1 text-xs font-medium text-ink/70">
            <span class="inline-flex items-center gap-1.5"><x-site.icon name="lock-closed" class="h-4 w-4 text-primary" />SSL</span>
            <span class="inline-flex items-center gap-1.5"><x-site.icon name="arrow-path" class="h-4 w-4 text-primary" />{{ __('promo.checkout.guarantee') }}</span>
            <span class="inline-flex items-center gap-1.5"><x-site.icon name="chat-bubble-left-right" class="h-4 w-4 text-primary" />{{ __('promo.checkout.support') }}</span>
        </div>
    </aside>
</form>
@auth<form id="logout-form" method="post" action="{{ route('logout') }}" class="hidden">@csrf</form>@endauth
@endif
