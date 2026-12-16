{{-- The order form: account, payment and summary. Used by the checkout page and by a product's sales page ("Order form" section). --}}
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
    $upgradeLicense ??= null;
    $extraFields = \App\Support\CheckoutFields::for($plan);
    $extraOpen = ! setting('checkout.collapsed', false) || collect($extraFields)->contains(fn ($f) => ! empty($f['required']) || old('f_'.$f['key']));
@endphp
@if(empty($methods))
    <div class="mt-10 border-t-2 border-ink pt-7"><p class="text-lg text-ink">{{ __('site.checkout.unavailable') }}</p><a href="{{ url('/contact') }}" class="btn btn-dark mt-6">{{ __('site.common.contact_us') }}</a></div>
@else
<form method="post" action="{{ route('checkout.store', $plan) }}" class="mt-10 grid gap-8 lg:grid-cols-[1.4fr_1fr] lg:items-start" data-track
      data-capture="{{ route('checkout.capture', $plan) }}" data-event="AddPaymentInfo" data-event-data="{{ json_encode(\App\Support\TrackEvents::plan($plan, [], (float) $total)) }}">
    @csrf
    <input type="hidden" name="cart_token" value="" data-cart-token>
    <input type="hidden" name="renew" value="{{ $renewal ? 1 : 0 }}">
    @if($renewLicense)<input type="hidden" name="renew_license" value="{{ $renewLicense->license_id }}">@endif
    @if($upgradeLicense)<input type="hidden" name="upgrade_license" value="{{ $upgradeLicense->license_id }}">@endif
    <div class="space-y-6">
        @if($errors->any())
            <div class="rounded-[var(--gx-radius)] border border-red-300 bg-red-50 p-4 text-sm text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        @if($renewLicense)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-[10px] bg-surface px-5 py-4 text-sm">
                <strong>{{ __('site.checkout.renewing', ['id' => $renewLicense->license_id]) }}</strong>
                @if($renewLicense->expires_at)<span class="text-muted">{{ __('site.checkout.renew_expires', ['date' => $renewLicense->expires_at->format('d M Y')]) }}</span>@endif
            </div>
        @endif
        @if($autoRenew)
            {{-- Same package bought again: added onto the license they already have, unless they want a separate one. --}}
            <div class="rounded-[10px] bg-surface px-5 py-4 text-sm">
                <p>{{ __($autoRenew->expires_at ? 'site.checkout.extends' : 'site.checkout.extends_no_date', ['id' => $autoRenew->license_id, 'date' => $autoRenew->expires_at?->format('d M Y'), 'months' => trans_choice('portal.months', (int) $plan->termMonths(), ['n' => bn_digits((string) $plan->termMonths())])]) }}</p>
                <a href="{{ request()->fullUrlWithQuery(['new_license' => 1]) }}" class="mt-2 inline-block text-xs font-semibold text-primary underline-offset-4 hover:underline">{{ __('site.checkout.new_license') }}</a>
            </div>
        @elseif(request()->boolean('new_license'))
            <input type="hidden" name="new_license" value="1">
        @endif
        @if($upgradeLicense)
            <div class="rounded-[10px] bg-surface px-5 py-4 text-sm"><strong>{{ __('site.checkout.upgrading', ['id' => $upgradeLicense->license_id]) }}</strong></div>
        @endif

        <fieldset class="gx-step" data-account>
            <legend class="sr-only">{{ __('site.checkout.account_step') }}</legend>
            <h2 class="flex items-center gap-3 font-display text-xl font-semibold"><span class="gx-step-no">01</span>{{ __('site.checkout.account_step') }}</h2>
            @auth
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-[10px] bg-surface px-4 py-3 text-sm">
                    <span><strong>{{ __('site.checkout.signed_in_as', ['name' => $user->name]) }}</strong> <span class="text-muted">· {{ $user->email }}</span></span>
                    <button type="submit" form="logout-form" class="text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline">{{ __('site.checkout.not_you') }}</button>
                </div>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div><label class="label" for="c-name">{{ __('site.form.name') }}</label><input id="c-name" name="customer_name" required class="field" value="{{ old('customer_name', $user->name) }}" autocomplete="name"></div>
                    <div><label class="label" for="c-phone">{{ __('site.form.phone') }}</label><input id="c-phone" name="phone" required class="field" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX"></div>
                </div>
            @else
                @php $mode = old('account_mode', request('account') === 'login' ? 'login' : 'register'); @endphp
                <p class="mt-2 text-sm text-muted">{{ __('site.checkout.account_why') }}</p>
                @include('partials.social-buttons', ['return' => '/'.ltrim(request()->getRequestUri(), '/'), 'class' => 'mt-5'])
                <div class="mt-5 grid grid-cols-2 gap-1 rounded-lg border border-line bg-paper p-1 text-sm font-semibold" role="radiogroup">
                    <label class="cursor-pointer rounded-md px-3 py-2.5 text-center text-muted transition has-checked:bg-primary has-checked:text-primary-ink">
                        <input type="radio" name="account_mode" value="register" class="sr-only" data-account-mode @checked($mode === 'register')>{{ __('site.checkout.tab_new') }}
                    </label>
                    <label class="cursor-pointer rounded-md px-3 py-2.5 text-center text-muted transition has-checked:bg-primary has-checked:text-primary-ink">
                        <input type="radio" name="account_mode" value="login" class="sr-only" data-account-mode @checked($mode === 'login')>{{ __('site.checkout.tab_login') }}
                    </label>
                </div>
                <div data-account-panel="register" @if($mode !== 'register') hidden @endif class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div><label class="label" for="c-name">{{ __('site.form.name') }}</label><input id="c-name" name="customer_name" class="field" value="{{ old('customer_name') }}" autocomplete="name" data-required></div>
                    <div><label class="label" for="c-phone">{{ __('site.form.phone') }}</label><input id="c-phone" name="phone" class="field" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" data-required></div>
                    <div><label class="label" for="c-email">{{ __('site.form.email') }}</label><input id="c-email" type="email" name="email" class="field" value="{{ old('email') }}" autocomplete="email" data-required></div>
                    <div><label class="label" for="c-password">{{ __('site.checkout.choose_password') }}</label><input id="c-password" type="password" name="password" minlength="8" class="field" autocomplete="new-password" data-required><p class="mt-1 text-xs text-muted">{{ __('site.checkout.password_hint') }}</p></div>
                </div>
                <div data-account-panel="login" @if($mode !== 'login') hidden @endif class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div><label class="label" for="l-email">{{ __('site.form.email') }}</label><input id="l-email" type="email" name="login_email" class="field" value="{{ old('login_email') }}" autocomplete="username" data-required></div>
                    <div><label class="label" for="l-password">{{ __('site.form.password') }}</label><input id="l-password" type="password" name="login_password" class="field" autocomplete="current-password" data-required>
                        <a href="{{ route('password.request') }}" class="mt-1 inline-block text-xs text-muted hover:text-ink" target="_blank">{{ __('site.account.forgot') }}</a></div>
                </div>
            @endauth
        </fieldset>

        @if($extraFields)
        <fieldset class="gx-step">
            <legend class="sr-only">{{ t(setting('checkout.title')) ?: __('site.checkout.extra') }}</legend>
            <h2 class="flex items-center gap-3 font-display text-xl font-semibold"><span class="gx-step-no">02</span>{{ t(setting('checkout.title')) ?: __('site.checkout.extra') }}</h2>
            <details class="group/extra mt-1" @if($extraOpen) open @endif>
                <summary class="mt-2 cursor-pointer list-none text-sm font-medium text-muted hover:text-ink [&::-webkit-details-marker]:hidden group-open/extra:hidden">+ {{ __('site.checkout.add_details') }}</summary>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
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

        <fieldset class="gx-step">
            <legend class="sr-only">{{ __('site.checkout.payment') }}</legend>
            <h2 class="flex items-center gap-3 font-display text-xl font-semibold"><span class="gx-step-no">{{ $extraFields ? '03' : '02' }}</span>{{ __('site.checkout.payment') }}</h2>
            <div class="mt-6 grid gap-3">
                @include('site.partials.payment-methods', ['methods' => $methods, 'manual' => $manual])
            </div>
        </fieldset>
    </div>

    <aside class="overflow-hidden rounded-[12px] bg-surface shadow-[0_0_0_1px_var(--gx-line)] lg:sticky lg:top-28">
        <div class="band-pine relative isolate overflow-hidden p-6 md:px-8 md:pt-7">
            <svg aria-hidden="true" class="pointer-events-none absolute -right-16 -top-16 -z-10 h-56 w-56 opacity-60" viewBox="0 0 200 200" fill="none" stroke="currentColor"><circle cx="100" cy="100" r="40" class="text-spark/25"/><circle cx="100" cy="100" r="70" class="text-spark/15"/><circle cx="100" cy="100" r="98" class="text-spark/10"/></svg>
            <h2 class="text-xs font-semibold text-spark">{{ __('site.checkout.summary') }}</h2>
            <div class="mt-4 flex items-start gap-4">
                @if($product->logo)<img src="{{ media($product->logo) }}" alt="" class="h-12 w-12 rounded-md bg-white object-contain p-1">@endif
                <div><p class="text-lg font-semibold">{{ $product->tr('name') }}</p><p class="text-sm text-muted">{{ $plan->tr('name') }} · {{ __('site.period_name.'.$plan->billing_period) }}@if($renewal) · {{ __('site.order.renew') }}@endif</p></div>
            </div>
            <div class="mt-6 flex items-end justify-between gap-3 border-t border-line pt-5">
                <span class="text-sm text-muted">{{ __('site.checkout.total') }}</span>
                <span class="text-right">
                    <span class="block font-display text-[2rem] font-semibold leading-none text-spark" style="letter-spacing:-.03em">{{ $total > 0 ? money($display['total'], $cur) : __('site.checkout.free') }}</span>
                    @if($foreign)<span class="mt-1.5 block text-xs text-muted">= {{ money($total) }}</span>@endif
                    @if($customPrice)<span class="mt-2 inline-block rounded-full bg-spark/15 px-2.5 py-0.5 text-xs font-semibold text-spark" data-locked-rate>{{ __($customPrice->applies_to === 'all' ? 'site.checkout.locked_rate_all' : 'site.checkout.locked_rate') }}</span>@endif
                </span>
            </div>
        </div>
        <div class="p-6 md:px-8">
        @if(!empty($plan->features))
            <ul class="space-y-2 pb-5 text-sm text-muted">
                @foreach(collect($plan->features)->where('included', '!==', false)->take(5) as $f)<li class="flex gap-2"><span class="text-primary">✓</span>{{ t($f['text'] ?? null) }}</li>@endforeach
            </ul>
        @endif
        <dl class="space-y-2 border-t border-line pt-5 text-sm first:border-0 first:pt-0">
            <div class="flex justify-between"><dt class="text-muted">{{ __('site.checkout.billing') }}</dt><dd>{{ __('site.period_name.'.$plan->billing_period) }}</dd></div>
            @if($plan->delivery_days)<div class="flex justify-between"><dt class="text-muted">{{ __('site.checkout.delivery') }}</dt><dd>{{ __('site.checkout.delivery_days', ['days' => bn_digits((string) $plan->delivery_days)]) }}</dd></div>@endif
            @if($customPrice && $display['list'] > $display['subtotal'])
                <div class="flex justify-between text-muted"><dt>{{ __('site.checkout.was') }}</dt><dd><s>{{ money($display['list'], $cur) }}</s></dd></div>
            @endif
            @if($discount > 0)
                <div class="flex justify-between"><dt class="text-muted">{{ __('site.checkout.subtotal') }}</dt><dd>{{ money($display['subtotal'], $cur) }}</dd></div>
                <div class="flex justify-between text-primary"><dt>{{ __('site.checkout.discount') }} ({{ $coupon->code }})</dt><dd>−{{ money($display['discount'], $cur) }}</dd></div>
            @endif
            <div class="flex items-baseline justify-between"><dt class="font-semibold">{{ __('site.checkout.total') }}</dt><dd class="font-display text-2xl font-semibold">{{ $total > 0 ? money($display['total'], $cur) : __('site.checkout.free') }}</dd></div>
            @if($foreign)<div class="text-right text-xs text-muted">{{ __('site.checkout.charged_as', ['shown' => money($display['total'], $cur), 'bdt' => money($total)]) }}</div>@endif
        </dl>
        @if((float) $plan->price_bdt > 0)
            <div class="mt-5 border-t border-line pt-5">
                <label class="label" for="coupon">{{ __('site.checkout.coupon') }}</label>
                <div class="flex gap-2">
                    <input id="coupon" name="coupon" value="{{ old('coupon', $coupon?->code) }}" class="field !py-2.5 uppercase" autocomplete="off" data-coupon-input>
                    <button type="button" class="btn btn-ghost btn-sm" data-coupon-apply>{{ __('site.checkout.apply') }}</button>
                </div>
                @if($couponError)<p class="mt-1.5 text-sm text-red-600">{{ $couponError }}</p>@endif
                @error('coupon')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endif
        @if($plan->deposit_percent && $total > 0)
            @php $now = round($total * $plan->deposit_percent / 100); @endphp
            <fieldset class="mt-5 space-y-2 border-t border-line pt-5 text-sm">
                <legend class="label">{{ __('site.checkout.how_pay') }}</legend>
                <label class="flex items-center justify-between gap-3 rounded-xl border border-line px-3.5 py-3 has-checked:border-primary has-checked:bg-paper">
                    <span class="flex items-center gap-3"><input type="radio" name="pay_deposit" value="1" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('pay_deposit', '1') === '1')>{{ __('site.checkout.pay_deposit', ['percent' => bn_digits((string) $plan->deposit_percent)]) }}</span>
                    <strong>{{ money($now) }}</strong>
                </label>
                <label class="flex items-center justify-between gap-3 rounded-xl border border-line px-3.5 py-3 has-checked:border-primary has-checked:bg-paper">
                    <span class="flex items-center gap-3"><input type="radio" name="pay_deposit" value="0" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('pay_deposit') === '0')>{{ __('site.checkout.pay_full') }}</span>
                    <strong>{{ money($total) }}</strong>
                </label>
                <p class="text-xs text-muted">{{ __('site.checkout.deposit_note', ['amount' => money($total - $now)]) }}</p>
            </fieldset>
        @endif
        <label class="mt-6 flex gap-3 text-sm">
            <input type="checkbox" name="agree" value="1" required class="mt-0.5 h-4 w-4 accent-[var(--gx-primary)]" @checked(old('agree'))>
            <span>{!! __('site.checkout.agree', ['terms' => '<a class="link-u font-medium" target="_blank" href="'.url('/terms').'">'.__('site.checkout.terms').'</a>', 'refund' => '<a class="link-u font-medium" target="_blank" href="'.url('/refund-policy').'">'.__('site.checkout.refund').'</a>']) !!}</span>
        </label>
        @if(setting('marketing.checkout_opt_in', true))
            <label class="mt-3 flex gap-3 text-sm text-muted">
                <input type="checkbox" name="marketing_opt_in" value="1" class="mt-0.5 h-4 w-4 accent-[var(--gx-primary)]" @checked(old('marketing_opt_in'))>
                <span>{{ __('site.marketing.opt_in') }}</span>
            </label>
        @endif
        <button type="submit" data-loading="{{ __('site.form.sending') }}" class="btn btn-primary mt-6 w-full !py-4 text-base">{{ $total <= 0 ? __('site.checkout.place') : ($plan->deposit_percent ? __('site.checkout.continue_pay') : __('site.checkout.pay', ['amount' => money($total)])) }}</button>
        <p class="mt-4 flex items-start gap-2 text-xs text-muted"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>{{ __('site.checkout.secure') }} @if($product->sellsLicense()){{ __('site.checkout.license') }}@endif</p>
        </div>
    </aside>
</form>
@auth<form id="logout-form" method="post" action="{{ route('logout') }}" class="hidden">@csrf</form>@endauth
@endif
