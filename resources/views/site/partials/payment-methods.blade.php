@foreach($methods as $m)
    <label class="group block cursor-pointer rounded-2xl border border-line p-5 transition hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-surface">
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
