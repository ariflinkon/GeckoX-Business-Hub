@extends('layouts.site', ['title' => __('site.checkout.title'), 'noindex' => true])
@section('content')
@php
    $product = $plan->product;
    $manual = collect(setting('payment.manual_methods', []));
    $user = auth()->user();
    $usd = $plan->priceFor()['currency'] === 'USD';
@endphp
<section class="py-12 md:py-16">
    <div class="container-x">
        <a href="{{ $product->url() }}#pricing" class="text-sm text-muted hover:text-ink">← {{ $product->tr('name') }}</a>
        <h1 class="mt-3 font-display text-4xl md:text-5xl font-semibold tracking-tight">{{ __('site.checkout.title') }}</h1>

        @if(empty($methods))
            <div class="mt-10 card p-8"><p>{{ __('site.checkout.unavailable') }}</p><a href="{{ url('/contact') }}" class="btn btn-primary mt-5">{{ __('site.common.contact_us') }}</a></div>
        @else
        <form method="post" action="{{ route('checkout.store', $plan) }}" class="mt-10 grid gap-8 lg:grid-cols-[1.4fr_1fr] lg:items-start" data-track>
            @csrf
            <input type="hidden" name="renew" value="{{ $renewal ? 1 : 0 }}">
            @if($renewLicense)<input type="hidden" name="renew_license" value="{{ $renewLicense->license_id }}">@endif
            <div class="space-y-6">
                @if($errors->any())
                    <div class="rounded-[var(--gx-radius)] border border-red-300 bg-red-50 p-4 text-sm text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif

                @if($renewLicense)
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-[var(--gx-radius)] border border-primary/30 bg-primary/5 px-5 py-4 text-[15px]">
                        <strong>{{ __('site.checkout.renewing', ['id' => $renewLicense->license_id]) }}</strong>
                        @if($renewLicense->expires_at)<span class="text-muted">{{ __('site.checkout.renew_expires', ['date' => $renewLicense->expires_at->format('d M Y')]) }}</span>@endif
                    </div>
                @endif

                <fieldset class="card p-6 md:p-8" data-account>
                    <legend class="sr-only">{{ __('site.checkout.account_step') }}</legend>
                    <h2 class="font-display text-xl font-semibold"><span class="font-mono text-sm text-muted mr-2">01</span>{{ __('site.checkout.account_step') }}</h2>
                    @auth
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-[var(--gx-radius)] border border-line bg-paper px-4 py-3 text-[15px]">
                            <span><strong>{{ __('site.checkout.signed_in_as', ['name' => $user->name]) }}</strong> <span class="text-muted">· {{ $user->email }}</span></span>
                            <button type="submit" form="logout-form" class="text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline">{{ __('site.checkout.not_you') }}</button>
                        </div>
                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <div><label class="label" for="c-name">{{ __('site.form.name') }}</label><input id="c-name" name="customer_name" required class="field" value="{{ old('customer_name', $user->name) }}" autocomplete="name"></div>
                            <div><label class="label" for="c-phone">{{ __('site.form.phone') }}</label><input id="c-phone" name="phone" required class="field" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX"></div>
                        </div>
                    @else
                        @php($mode = old('account_mode', request('account') === 'login' ? 'login' : 'register'))
                        <p class="mt-2 text-sm text-muted">{{ __('site.checkout.account_why') }}</p>
                        @include('partials.social-buttons', ['return' => '/'.ltrim(request()->getRequestUri(), '/'), 'class' => 'mt-5'])
                        <div class="mt-5 grid grid-cols-2 gap-1 rounded-[var(--gx-radius)] border border-line bg-paper p-1 text-[15px] font-semibold" role="radiogroup">
                            <label class="cursor-pointer rounded-[calc(var(--gx-radius)*.7)] px-3 py-2.5 text-center text-muted has-checked:bg-surface has-checked:text-ink has-checked:shadow-sm">
                                <input type="radio" name="account_mode" value="register" class="sr-only" data-account-mode @checked($mode === 'register')>{{ __('site.checkout.tab_new') }}
                            </label>
                            <label class="cursor-pointer rounded-[calc(var(--gx-radius)*.7)] px-3 py-2.5 text-center text-muted has-checked:bg-surface has-checked:text-ink has-checked:shadow-sm">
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
                    <details class="mt-6 group/extra" @if(old('company') || old('domain')) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-muted hover:text-ink">{{ __('site.checkout.extra') }}</summary>
                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                            <div><label class="label" for="c-company">{{ __('site.form.company') }}</label><input id="c-company" name="company" class="field" value="{{ old('company', $user?->company) }}" autocomplete="organization"></div>
                            <div><label class="label" for="c-domain">{{ __('site.checkout.domain') }}</label><input id="c-domain" name="domain" class="field" value="{{ old('domain') }}" placeholder="example.com"></div>
                        </div>
                    </details>
                </fieldset>

                <fieldset class="card p-6 md:p-8">
                    <legend class="sr-only">{{ __('site.checkout.payment') }}</legend>
                    <h2 class="font-display text-xl font-semibold"><span class="font-mono text-sm text-muted mr-2">02</span>{{ __('site.checkout.payment') }}</h2>
                    <div class="mt-6 grid gap-3">
                        @foreach($methods as $m)
                            <label class="group block cursor-pointer rounded-[var(--gx-radius)] border border-line p-4 has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                                <span class="flex items-center gap-3">
                                    <input type="radio" name="payment_method" value="{{ $m }}" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('payment_method', $methods[0]) === $m) required>
                                    <span class="font-semibold">{{ $m === 'eps' ? __('site.checkout.eps') : ($m === 'manual' ? __('site.checkout.manual') : __('site.checkout.free')) }}</span>
                                </span>
                                @if($m === 'eps')
                                    <span class="mt-2 block pl-7 text-sm text-muted">{{ __('site.checkout.eps_note') }}</span>
                                    <img src="{{ asset('images/payments/eps-checkout.webp') }}" alt="EPS · bKash · Nagad · Rocket · VISA · Mastercard · AMEX · banks" width="900" height="155" loading="lazy" decoding="async" class="mt-3 ml-7 h-auto w-[calc(100%-1.75rem)] max-w-[30rem] rounded-md bg-white">
                                @endif
                                @if($m === 'manual')
                                    <span class="mt-3 hidden pl-7 group-has-[:checked]:block">
                                        <span class="block text-sm text-muted">{{ __('site.checkout.manual_note') }}</span>
                                        <span class="mt-3 grid gap-2 sm:grid-cols-2">
                                            @foreach($manual as $mm)
                                                <span class="block rounded-lg border border-line bg-surface p-3 text-sm">
                                                    <span class="flex items-center justify-between"><strong>{{ $mm['name'] }}</strong><span class="text-xs text-muted">{{ $mm['account_type'] ?? '' }}</span></span>
                                                    <span class="mt-1 flex items-center justify-between font-mono text-base">{{ $mm['number'] }} <button type="button" class="text-xs font-sans font-semibold text-primary" data-copy="{{ $mm['number'] }}" data-copied="{{ __('site.order.copied') }}">{{ __('site.order.copy') }}</button></span>
                                                    @if($i = t($mm['instructions'] ?? null))<span class="mt-1 block text-xs text-muted">{{ $i }}</span>@endif
                                                </span>
                                            @endforeach
                                        </span>
                                        <span class="mt-4 grid gap-3 sm:grid-cols-3">
                                            <select name="manual_method" class="field">@foreach($manual as $mm)<option @selected(old('manual_method') === $mm['name'])>{{ $mm['name'] }}</option>@endforeach</select>
                                            <input name="manual_sender" class="field" placeholder="{{ __('site.checkout.sender') }}" value="{{ old('manual_sender') }}">
                                            <input name="manual_trx" class="field font-mono uppercase" placeholder="{{ __('site.checkout.trx') }}" value="{{ old('manual_trx') }}">
                                        </span>
                                    </span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>

            <aside class="card p-6 md:p-8 lg:sticky lg:top-28">
                <h2 class="font-display text-xl font-semibold">{{ __('site.checkout.summary') }}</h2>
                <div class="mt-6 flex items-start gap-4">
                    @if($product->logo)<img src="{{ media($product->logo) }}" alt="" class="h-12 w-12 rounded-[var(--gx-radius)] border border-line object-contain p-1">@endif
                    <div><p class="font-semibold">{{ $product->tr('name') }}</p><p class="text-sm text-muted">{{ $plan->tr('name') }} · {{ __('site.period_name.'.$plan->billing_period) }}@if($renewal) · {{ __('site.order.renew') }}@endif</p></div>
                </div>
                @if(!empty($plan->features))
                    <ul class="mt-6 space-y-2 border-t border-line pt-5 text-sm text-muted">
                        @foreach(collect($plan->features)->where('included', '!==', false)->take(5) as $f)<li class="flex gap-2"><span class="text-primary">✓</span>{{ t($f['text'] ?? null) }}</li>@endforeach
                    </ul>
                @endif
                <dl class="mt-6 space-y-2 border-t border-line pt-5 text-[15px]">
                    <div class="flex justify-between"><dt class="text-muted">{{ __('site.checkout.billing') }}</dt><dd>{{ __('site.period_name.'.$plan->billing_period) }}</dd></div>
                    @if($plan->delivery_days)<div class="flex justify-between"><dt class="text-muted">{{ __('site.checkout.delivery') }}</dt><dd>{{ __('site.checkout.delivery_days', ['days' => bn_digits((string) $plan->delivery_days)]) }}</dd></div>@endif
                    @if($discount > 0)
                        <div class="flex justify-between"><dt class="text-muted">{{ __('site.checkout.subtotal') }}</dt><dd>{{ money($plan->price_bdt) }}</dd></div>
                        <div class="flex justify-between text-primary"><dt>{{ __('site.checkout.discount') }} ({{ $coupon->code }})</dt><dd>−{{ money($discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between items-baseline"><dt class="font-semibold">{{ __('site.checkout.total') }}</dt><dd class="font-display text-3xl font-semibold">{{ $total > 0 ? money($total) : __('site.checkout.free') }}</dd></div>
                    @if($usd && $plan->price_usd)<div class="text-right text-xs text-muted">≈ {{ money($plan->price_usd, 'USD') }} · {{ __('site.checkout.currency_note', ['currency' => 'BDT']) }}</div>@endif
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
                    @php($now = round($total * $plan->deposit_percent / 100))
                    <fieldset class="mt-5 space-y-2 border-t border-line pt-5 text-[15px]">
                        <legend class="label">{{ __('site.checkout.how_pay') }}</legend>
                        <label class="flex items-center justify-between gap-3 rounded-[calc(var(--gx-radius)*.75)] border border-line px-3.5 py-3 has-checked:border-ink">
                            <span class="flex items-center gap-3"><input type="radio" name="pay_deposit" value="1" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('pay_deposit', '1') === '1')>{{ __('site.checkout.pay_deposit', ['percent' => bn_digits((string) $plan->deposit_percent)]) }}</span>
                            <strong>{{ money($now) }}</strong>
                        </label>
                        <label class="flex items-center justify-between gap-3 rounded-[calc(var(--gx-radius)*.75)] border border-line px-3.5 py-3 has-checked:border-ink">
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
                <button type="submit" data-loading="{{ __('site.form.sending') }}" class="btn btn-primary mt-6 w-full !py-4 text-base">{{ $total <= 0 ? __('site.checkout.place') : ($plan->deposit_percent ? __('site.checkout.continue_pay') : __('site.checkout.pay', ['amount' => money($total)])) }}</button>
                <p class="mt-4 flex items-start gap-2 text-xs text-muted"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>{{ __('site.checkout.secure') }} {{ __('site.checkout.license') }}</p>
            </aside>
        </form>
        @auth<form id="logout-form" method="post" action="{{ route('logout') }}" class="hidden">@csrf</form>@endauth
        @endif
    </div>
</section>
@endsection
