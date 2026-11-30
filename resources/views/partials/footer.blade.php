@php
    $cols = [
        'footer_studio' => division_name('studio'),
        'footer_technology' => division_name('technology'),
        'footer_company' => __('site.footer.company'),
    ];
    $socials = collect(setting('general.socials', []))->filter(fn ($s) => !empty($s['url']));
    // Business details from Admin → Settings → General (public trade-license fields only).
        $tl = setting('general.trade_license_no');
        $phone = setting('general.phone');
        $mapUrl = setting('general.map_url') ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(t(setting('general.address'), 'en'));
        $facts = array_values(array_filter([
            t(setting('general.address')) ? ['icon' => 'map-pin', 'label' => __('site.footer.visit'), 'value' => t(setting('general.address')), 'href' => $mapUrl, 'external' => true] : null,
            $phone ? ['icon' => 'phone', 'label' => __('site.footer.call'), 'value' => bn_digits($phone), 'href' => 'tel:'.preg_replace('/[^\d+]/', '', (string) $phone)] : null,
            setting('general.email') ? ['icon' => 'envelope', 'label' => __('site.footer.write'), 'value' => setting('general.email'), 'href' => 'mailto:'.setting('general.email')] : null,
            $tl ? ['icon' => 'shield-check', 'label' => __('site.footer.trade_license'), 'value' => bn_digits($tl), 'sub' => t(setting('general.trade_license_authority'))] : null,
        ]));
@endphp
<footer class="bg-dark text-paper mt-24">
    <div class="container-x">
        <div class="grid gap-8 border-b border-white/10 py-16 md:grid-cols-[1.4fr_1fr] md:items-end">
            <div>
                <p class="eyebrow !text-paper/60">{{ __('site.footer.talk') }}</p>
                <a href="{{ url('/contact') }}" class="group mt-4 block font-display text-4xl sm:text-5xl lg:text-6xl font-semibold tracking-tight leading-[1.02]">
                    {{ __('site.footer.talk_cta') }}
                    <span class="inline-block text-accent transition group-hover:translate-x-2">→</span>
                </a>
            </div>
            <div class="md:text-right space-y-1.5 text-paper/80">
                <a href="mailto:{{ setting('general.email') }}" class="block text-xl font-medium text-paper link-u w-fit md:ml-auto">{{ setting('general.email') }}</a>
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) setting('general.phone')) }}" class="block link-u w-fit md:ml-auto">{{ bn_digits(setting('general.phone')) }}</a>
                <p class="text-sm text-paper/55">{{ t(setting('general.office_hours')) }}</p>
            </div>
        </div>

        <div class="grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_1fr]">
            <div class="max-w-sm">
                <x-site.logo :dark="true" />
                <p class="mt-5 text-paper/65 text-[15px] leading-relaxed">{{ t(setting('general.tagline')) }}</p>

                <form action="{{ route('subscribe') }}" method="post" class="mt-7">
                    @csrf
                    <label for="nl-email" class="text-sm font-semibold">{{ __('site.footer.newsletter') }}</label>
                    <p class="text-[13px] text-paper/50 mt-0.5">{{ __('site.form.newsletter') }}</p>
                    <div class="mt-3 flex rounded-[calc(var(--gx-radius)*.75)] border border-white/15 bg-white/5 p-1 focus-within:border-accent">
                        <input id="nl-email" type="email" name="email" required placeholder="you@company.com" class="min-w-0 flex-1 bg-transparent px-4 text-sm text-paper placeholder:text-paper/35 focus:outline-none">
                        <button class="btn btn-accent btn-sm">{{ __('site.form.subscribe') }}</button>
                    </div>
                    @if(session('subscribed'))<p class="mt-2 text-sm text-accent">{{ __('site.form.subscribed') }}</p>@endif
                </form>
            </div>

            @foreach($cols as $location => $heading)
                @php($links = \App\Support\Menu::get($location))
                @if($links->isNotEmpty())
                    <div>
                        <p class="text-sm font-semibold text-paper flex items-center gap-2">
                            @if($location === 'footer_studio')<span class="h-2 w-2 rounded-full bg-studio"></span>@elseif($location === 'footer_technology')<span class="h-2 w-2 rounded-full bg-technology"></span>@endif
                            {{ $heading }}
                        </p>
                        <ul class="mt-4 space-y-2.5 text-[15px] text-paper/65">
                            @foreach($links as $l)
                                <li><a href="{{ $l->href() }}" class="hover:text-paper transition" @if($l->new_tab) target="_blank" rel="noopener" @endif>{{ $l->tr('label') }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </div>

        @if($facts)
            <address class="not-italic grid gap-px overflow-hidden rounded-[calc(var(--gx-radius)*2)] border border-white/10 bg-white/10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($facts as $f)
                    @php($tag = !empty($f['href']) ? 'a' : 'div')
                    <{{ $tag }} @if(!empty($f['href'])) href="{{ $f['href'] }}" @if(!empty($f['external'])) target="_blank" rel="noopener" @endif @endif class="group flex items-start gap-3.5 bg-dark p-5 transition hover:bg-white/[0.03]">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-accent/15 text-accent"><x-site.icon :name="$f['icon']" class="h-5 w-5" /></span>
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-paper/45">{{ $f['label'] }}</span>
                            <span class="mt-1 block text-[15px] leading-snug text-paper {{ !empty($f['href']) ? 'group-hover:text-accent' : '' }}">{{ $f['value'] }}</span>
                            @if(!empty($f['sub']))<span class="mt-0.5 block text-xs text-paper/50">{{ $f['sub'] }}</span>@endif
                        </span>
                    </{{ $tag }}>
                @endforeach
            </address>
        @endif

        @if(setting('payment.footer_badge', true))
            {{-- Payment methods banner (EPS asks merchants to show it). --}}
            @php($style = setting('payment.footer_badge_style', 'light') === 'dark' ? 'dark' : 'light')
            <div class="mt-6 {{ $style === 'light' ? 'rounded-[calc(var(--gx-radius)*2)] bg-white px-3 py-2.5 sm:px-4' : '' }}">
                <picture>
                    <source media="(max-width: 640px)" srcset="{{ asset('images/payments/eps-footer-mobile-'.$style.'.webp') }}" width="720" height="126">
                    <img src="{{ asset('images/payments/eps-footer-'.$style.'.webp') }}" width="2400" height="123" alt="{{ __('site.footer.pay_with') }}: VISA, Mastercard, American Express, DBBL Nexus, Cellfin, Rocket, bKash, Nagad, Tap, Meghna Pay, Islami Bank mCash, Upay, OK Wallet · EPS" loading="lazy" decoding="async" class="h-auto w-full">
                </picture>
            </div>
        @endif

        <div class="mt-8 flex flex-col gap-4 border-t border-white/10 py-7 text-[13px] text-paper/50 md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <span>© {{ bn_digits(date('Y')) }} {{ t(setting('general.site_name')) }}. {{ __('site.footer.rights') }}</span>
                @if($reg = setting('general.company_reg'))<span>{{ $reg }}</span>@endif
                @if($basis = setting('general.basis_member'))<span>BASIS {{ __('site.invoice.basis_short') }} {{ $basis }}</span>@endif
                @foreach(\App\Support\Menu::get('footer_legal') as $l)
                    <a href="{{ $l->href() }}" class="hover:text-paper">{{ $l->tr('label') }}</a>
                @endforeach
            </div>
            <div class="flex items-center gap-4">
                @foreach($socials as $s)
                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="hover:text-paper">{{ $s['network'] ?? 'Link' }}</a>
                @endforeach
                @include('partials.lang-switch', ['class' => '!border-white/15 [&_a]:!text-paper/60 [&_a[aria-current]]:!bg-paper [&_a[aria-current]]:!text-ink'])
            </div>
        </div>
        <p class="pb-8 text-[12px] text-paper/35">{{ t(setting('general.footer_note')) }}</p>
    </div>
</footer>
