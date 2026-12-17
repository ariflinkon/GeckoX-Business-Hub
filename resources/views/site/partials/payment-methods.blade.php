@foreach($methods as $m)
    <label class="gx-pay group block cursor-pointer rounded-xl p-4 sm:p-5">
        <span class="flex items-center gap-3">
            <input type="radio" name="payment_method" value="{{ $m }}" class="h-4 w-4 accent-[var(--gx-primary)]" @checked(old('payment_method', $methods[0]) === $m) required>
            <span class="font-semibold">{{ $m === 'eps' ? __('site.checkout.eps') : ($m === 'manual' ? __('site.checkout.manual') : __('site.checkout.free')) }}</span>
            @if($m === 'eps')<x-site.icon name="credit-card" class="ml-auto h-5 w-5 text-muted" />@elseif($m === 'manual')<x-site.icon name="device-phone-mobile" class="ml-auto h-5 w-5 text-muted" />@endif
        </span>
        @if($m === 'eps')
            <span class="mt-1.5 block pl-7 text-sm text-muted">{{ __('site.checkout.eps_note') }}</span>
            <img src="{{ asset('images/payments/eps-checkout.webp') }}" alt="EPS · bKash · Nagad · Rocket · VISA · Mastercard · AMEX · banks" width="900" height="155" loading="lazy" decoding="async" class="mt-3 ml-7 h-auto w-[calc(100%-1.75rem)] max-w-[26rem] rounded-lg bg-white">
            {{-- Why it is safe to pay here: the admin's note (Settings → Checkout form), shown once this method is chosen --}}
            @if($note = t(setting('checkout.eps_trust')))
                <span class="gx-trust mt-3 ml-7 hidden rounded-lg px-3.5 py-3 text-xs leading-relaxed group-has-[[name=payment_method]:checked]:flex group-has-[[name=payment_method]:checked]:items-start group-has-[[name=payment_method]:checked]:gap-2.5"><x-site.icon name="shield-check" class="mt-0.5 h-4 w-4 shrink-0 text-primary" /><span>{{ $note }}</span></span>
            @endif
        @endif
        @if($m === 'manual')
            <span class="mt-3 hidden pl-7 group-has-[[name=payment_method]:checked]:block">
                <span class="block text-sm text-muted">{{ __('site.checkout.manual_note') }}</span>
                <span class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach($manual as $mm)
                        <span class="block rounded-lg bg-surface p-3 text-sm">
                            <span class="flex items-center justify-between"><strong>{{ $mm['name'] }}</strong><span class="text-xs text-muted">{{ $mm['account_type'] ?? '' }}</span></span>
                            <span class="mt-1 flex items-center justify-between font-mono text-base">{{ $mm['number'] }} <button type="button" class="text-xs font-sans font-semibold text-primary" data-copy="{{ $mm['number'] }}" data-copied="{{ __('site.order.copied') }}">{{ __('site.order.copy') }}</button></span>
                            @if($i = t($mm['instructions'] ?? null))<span class="mt-1 block text-xs text-muted">{{ $i }}</span>@endif
                        </span>
                    @endforeach
                </span>
                <span class="mt-3 grid gap-3 sm:grid-cols-3">
                    <select name="manual_method" class="field" aria-label="{{ __('site.checkout.pay_with') }}">@foreach($manual as $mm)<option @selected(old('manual_method') === $mm['name'])>{{ $mm['name'] }}</option>@endforeach</select>
                    <input name="manual_sender" class="field" placeholder="{{ __('site.checkout.sender') }}" aria-label="{{ __('site.checkout.sender') }}" value="{{ old('manual_sender') }}">
                    <input name="manual_trx" class="field font-mono uppercase" placeholder="{{ __('site.checkout.trx') }}" aria-label="{{ __('site.checkout.trx') }}" value="{{ old('manual_trx') }}">
                </span>
            </span>
        @endif
    </label>
@endforeach
