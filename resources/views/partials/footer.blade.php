@php
    $cols = [
        'footer_studio' => ['name' => division_name('studio'), 'dot' => 'bg-studio'],
        'footer_technology' => ['name' => division_name('technology'), 'dot' => 'bg-technology'],
        'footer_company' => ['name' => __('site.footer.company'), 'dot' => null],
    ];
    $socials = collect(setting('general.socials', []))->filter(fn ($s) => !empty($s['url']));
    // Business details from Admin → Settings → General (public trade-license fields only).
    $email = setting('general.email');
    $phone = setting('general.phone');
    $tel = $phone ? 'tel:'.preg_replace('/[^\d+]/', '', (string) $phone) : null;
    $wa = setting('general.whatsapp');
    $tl = setting('general.trade_license_no');
    $address = t(setting('general.address'));
    $mapUrl = setting('general.map_url') ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(t(setting('general.address'), 'en'));
    $facts = array_values(array_filter([
        $address ? ['icon' => 'map-pin', 'label' => __('site.footer.visit'), 'value' => $address, 'href' => $mapUrl, 'external' => true] : null,
        $phone ? ['icon' => 'phone', 'label' => __('site.footer.call'), 'value' => bn_digits($phone), 'href' => $tel, 'sub' => t(setting('general.office_hours'))] : null,
        $email ? ['icon' => 'envelope', 'label' => __('site.footer.write'), 'value' => $email, 'href' => 'mailto:'.$email] : null,
        $tl ? ['icon' => 'shield-check', 'label' => __('site.footer.trade_license'), 'value' => bn_digits($tl), 'sub' => t(setting('general.trade_license_authority'))] : null,
    ]));
@endphp
<footer>
    {{-- Call to action: a flat band in the brand's lime --}}
    <div class="keep-light bg-lime text-dark">
        <div class="container-x flex flex-col gap-7 py-14 lg:flex-row lg:items-end lg:justify-between lg:py-20">
            <div>
                <p class="text-[15px] font-semibold text-dark/70">{{ __('site.footer.talk') }}</p>
                <a href="{{ url('/contact') }}" class="group mt-3 inline-flex items-baseline gap-3 font-display text-[2.2rem] font-semibold leading-[1.05] sm:text-5xl lg:text-[3.6rem]" style="letter-spacing:-.035em">
                    {{ __('site.footer.talk_cta') }}
                    <span class="transition group-hover:translate-x-1.5" aria-hidden="true">→</span>
                </a>
            </div>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap">
                <a href="{{ url('/get-a-quote') }}" class="btn bg-dark text-white hover:bg-dark/85">{{ __('site.nav.cta') }}</a>
                @if($wa)
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $wa) }}" target="_blank" rel="noopener" class="btn border border-dark/30 text-dark hover:border-dark"><x-site.icon name="chat-bubble-left-right" class="h-4 w-4" /> WhatsApp</a>
                @elseif($tel)
                    <a href="{{ $tel }}" class="btn border border-dark/30 text-dark hover:border-dark"><x-site.icon name="phone" class="h-4 w-4" /> {{ __('site.footer.call') }}</a>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-surface text-ink">
        <div class="container-x">
            {{-- Brand + menus --}}
            <div class="grid gap-8 py-12 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:py-16">
                <div class="max-w-sm">
                    <x-site.logo />
                    <p class="mt-4 text-[15px] leading-relaxed text-muted">{{ t(setting('general.tagline')) }}</p>

                    <form action="{{ route('subscribe') }}" method="post" class="mt-7">
                        @csrf
                        <label for="nl-email" class="text-[13px] font-semibold text-ink">{{ __('site.footer.newsletter') }}</label>
                        <div class="mt-2 flex rounded-full border border-line bg-paper p-1 transition focus-within:border-primary">
                            <input id="nl-email" type="email" name="email" required placeholder="you@company.com" autocomplete="email" class="min-w-0 flex-1 bg-transparent px-4 text-sm text-ink placeholder:text-muted focus:outline-none">
                            <button class="btn btn-primary btn-sm !rounded-full">{{ __('site.form.subscribe') }}</button>
                        </div>
                        <p class="mt-1.5 text-xs text-muted">{{ __('site.form.newsletter') }}</p>
                        @if(session('subscribed'))<p class="mt-2 text-sm text-primary">{{ __('site.form.subscribed') }}</p>@endif
                    </form>

                    @if($socials->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-x-4 gap-y-2">
                            @foreach($socials as $s)
                                <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="text-[13.5px] font-medium text-muted transition hover:text-primary">{{ $s['network'] ?? 'Link' }} ↗</a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- On phones each menu folds into one row (CSS only, no layout shift); from tablet up they are columns. --}}
                <nav class="grid border-t border-line sm:grid-cols-3 sm:gap-8 sm:border-0" aria-label="{{ __('site.footer.company') }}">
                    @foreach($cols as $location => $col)
                        @php($links = \App\Support\Menu::get($location))
                        @if($links->isNotEmpty())
                            <div class="border-b border-line sm:border-0">
                                <input type="checkbox" id="ft-{{ $location }}" class="peer sr-only">
                                <label for="ft-{{ $location }}" class="flex cursor-pointer select-none items-center justify-between gap-2 py-3.5 text-[15px] font-semibold text-ink peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-primary peer-checked:[&_svg]:rotate-180 sm:pointer-events-none sm:cursor-default sm:py-0">
                                    <span class="flex items-center gap-2">
                                        @if($col['dot'])<span class="h-2 w-2 rounded-full {{ $col['dot'] }}"></span>@endif
                                        {{ $col['name'] }}
                                    </span>
                                    <x-site.icon name="chevron-down" class="h-4 w-4 text-muted transition sm:hidden" />
                                </label>
                                <ul class="hidden grid-cols-2 gap-x-4 gap-y-2.5 pb-4 text-[14px] text-muted peer-checked:grid sm:mt-4 sm:grid sm:grid-cols-1 sm:pb-0">
                                    @foreach($links as $l)
                                        <li><a href="{{ $l->href() }}" class="transition hover:text-primary" @if($l->new_tab) target="_blank" rel="noopener" @endif>{{ $l->tr('label') }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </nav>
            </div>

            {{-- Business details: an open row, no boxes --}}
            @if($facts)
                <address class="grid gap-x-8 gap-y-6 border-t border-line py-10 not-italic sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($facts as $f)
                        @php($tag = !empty($f['href']) ? 'a' : 'div')
                        <{{ $tag }} @if(!empty($f['href'])) href="{{ $f['href'] }}" @if(!empty($f['external'])) target="_blank" rel="noopener" @endif @endif class="group flex min-w-0 items-start gap-3">
                            <x-site.icon :name="$f['icon']" class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
                            <span class="min-w-0">
                                <span class="block text-[12.5px] font-medium text-muted">{{ $f['label'] }}</span>
                                <span class="mt-0.5 block break-words text-[14.5px] leading-snug text-ink {{ !empty($f['href']) ? 'group-hover:text-primary' : '' }}">{{ $f['value'] }}</span>
                                @if(!empty($f['sub']))<span class="mt-0.5 block text-xs text-muted">{{ $f['sub'] }}</span>@endif
                            </span>
                        </{{ $tag }}>
                    @endforeach
                </address>
            @endif

            @if(setting('payment.footer_badge', true))
                {{-- Payment methods banner (EPS asks merchants to show it). --}}
                @php($style = setting('payment.footer_badge_style', 'light') === 'dark' ? 'dark' : 'light')
                <div class="{{ $style === 'light' ? 'rounded-2xl border border-line bg-white px-3 py-2 sm:px-4' : '' }}">
                    <picture>
                        <source media="(max-width: 640px)" srcset="{{ asset('images/payments/eps-footer-mobile-'.$style.'.webp') }}" width="720" height="126">
                        <img src="{{ asset('images/payments/eps-footer-'.$style.'.webp') }}" width="2400" height="123" alt="{{ __('site.footer.pay_with') }}: VISA, Mastercard, American Express, DBBL Nexus, Cellfin, Rocket, bKash, Nagad, Tap, Meghna Pay, Islami Bank mCash, Upay, OK Wallet · EPS" loading="lazy" decoding="async" class="h-auto w-full">
                    </picture>
                </div>
            @endif

            {{-- Legal line --}}
            <div class="mt-8 flex flex-col gap-4 border-t border-line py-6 text-[13px] text-muted md:flex-row md:items-center md:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                        <span>© {{ bn_digits(date('Y')) }} {{ t(setting('general.site_name')) }}. {{ __('site.footer.rights') }}</span>
                        @foreach(\App\Support\Menu::get('footer_legal') as $l)
                            <a href="{{ $l->href() }}" class="transition hover:text-ink">{{ $l->tr('label') }}</a>
                        @endforeach
                    </div>
                    @php($note = array_filter([t(setting('general.footer_note')), setting('general.company_reg'), ($b = setting('general.basis_member')) ? 'BASIS '.__('site.invoice.basis_short').' '.$b : null]))
                    @if($note)<p class="text-muted/80">{{ implode(' · ', $note) }}</p>@endif
                </div>
                <div class="flex items-center gap-2 self-start md:self-auto">
                    <button type="button" data-theme-toggle aria-pressed="false" class="inline-flex h-8 items-center gap-2 rounded-full border border-line px-3 text-[12.5px] font-medium text-ink/75 transition hover:border-ink" aria-label="{{ __('site.nav.theme') }}"><x-site.icon name="moon" class="theme-icon-light h-4 w-4" /><x-site.icon name="sun" class="theme-icon-dark h-4 w-4" />{{ __('site.nav.theme') }}</button>
                    @include('partials.lang-switch')
                </div>
            </div>
        </div>
    </div>
</footer>
