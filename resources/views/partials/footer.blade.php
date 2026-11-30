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
<footer class="relative isolate mt-24 overflow-hidden bg-dark text-paper">
    {{-- soft brand glow + hairline: depth without images --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[420px] bg-[radial-gradient(60%_100%_at_15%_0%,color-mix(in_oklab,var(--gx-accent)_16%,transparent),transparent_70%)]"></div>
    <div aria-hidden="true" class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-accent/50 to-transparent"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 opacity-[.35] [background-image:radial-gradient(color-mix(in_oklab,var(--gx-paper)_14%,transparent)_1px,transparent_1px)] [background-size:22px_22px] [mask-image:linear-gradient(to_bottom,black,transparent_55%)]"></div>

    <div class="container-x">
        {{-- Call to action --}}
        <div class="flex flex-col gap-6 border-b border-white/10 py-10 lg:flex-row lg:items-end lg:justify-between lg:py-14">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[.14em] text-accent">{{ __('site.footer.talk') }}</p>
                <a href="{{ url('/contact') }}" class="group mt-3 inline-flex items-baseline gap-3 font-display text-3xl font-semibold leading-[1.05] tracking-tight sm:text-4xl lg:text-5xl">
                    {{ __('site.footer.talk_cta') }}
                    <span class="text-accent transition group-hover:translate-x-1.5" aria-hidden="true">→</span>
                </a>
            </div>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap">
                <a href="{{ url('/get-a-quote') }}" class="btn btn-accent">{{ __('site.nav.cta') }}</a>
                @if($wa)
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $wa) }}" target="_blank" rel="noopener" class="btn btn-ghost-light"><x-site.icon name="chat-bubble-left-right" class="h-4 w-4" /> WhatsApp</a>
                @elseif($tel)
                    <a href="{{ $tel }}" class="btn btn-ghost-light"><x-site.icon name="phone" class="h-4 w-4" /> {{ __('site.footer.call') }}</a>
                @endif
            </div>
        </div>

        {{-- Brand + menus --}}
        <div class="grid gap-8 py-10 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:py-12">
            <div class="max-w-sm">
                <x-site.logo :dark="true" />
                <p class="mt-4 text-sm leading-relaxed text-paper/60">{{ t(setting('general.tagline')) }}</p>

                <form action="{{ route('subscribe') }}" method="post" class="mt-6">
                    @csrf
                    <label for="nl-email" class="text-xs font-semibold uppercase tracking-[.12em] text-paper/45">{{ __('site.footer.newsletter') }}</label>
                    <div class="mt-2 flex rounded-full border border-white/15 bg-white/[0.04] p-1 transition focus-within:border-accent">
                        <input id="nl-email" type="email" name="email" required placeholder="you@company.com" autocomplete="email" class="min-w-0 flex-1 bg-transparent px-4 text-sm text-paper placeholder:text-paper/35 focus:outline-none">
                        <button class="btn btn-accent btn-sm !rounded-full">{{ __('site.form.subscribe') }}</button>
                    </div>
                    <p class="mt-1.5 text-xs text-paper/40">{{ __('site.form.newsletter') }}</p>
                    @if(session('subscribed'))<p class="mt-2 text-sm text-accent">{{ __('site.form.subscribed') }}</p>@endif
                </form>

                @if($socials->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach($socials as $s)
                            <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="rounded-full border border-white/12 px-3 py-1 text-xs font-medium text-paper/70 transition hover:border-accent hover:text-paper">{{ $s['network'] ?? 'Link' }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- On phones each menu folds into one row (CSS only, no layout shift); from tablet up they are columns. --}}
            <nav class="grid border-t border-white/10 sm:grid-cols-3 sm:gap-8 sm:border-0" aria-label="{{ __('site.footer.company') }}">
                @foreach($cols as $location => $col)
                    @php($links = \App\Support\Menu::get($location))
                    @if($links->isNotEmpty())
                        <div class="border-b border-white/10 sm:border-0">
                            <input type="checkbox" id="ft-{{ $location }}" class="peer sr-only">
                            <label for="ft-{{ $location }}" class="flex cursor-pointer select-none items-center justify-between gap-2 py-3.5 text-sm font-semibold text-paper peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-accent peer-checked:[&_svg]:rotate-180 sm:pointer-events-none sm:cursor-default sm:py-0">
                                <span class="flex items-center gap-2">
                                    @if($col['dot'])<span class="h-1.5 w-1.5 rounded-full {{ $col['dot'] }}"></span>@endif
                                    {{ $col['name'] }}
                                </span>
                                <x-site.icon name="chevron-down" class="h-4 w-4 text-paper/50 transition sm:hidden" />
                            </label>
                            <ul class="hidden grid-cols-2 gap-x-4 gap-y-2.5 pb-4 text-[13.5px] text-paper/60 peer-checked:grid sm:mt-4 sm:grid sm:grid-cols-1 sm:pb-0">
                                @foreach($links as $l)
                                    <li><a href="{{ $l->href() }}" class="transition hover:text-accent" @if($l->new_tab) target="_blank" rel="noopener" @endif>{{ $l->tr('label') }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>
        </div>

        {{-- Business details --}}
        @if($facts)
            <address class="not-italic grid gap-px sm:grid-cols-2 overflow-hidden rounded-2xl border border-white/10 bg-white/10 lg:grid-cols-4">
                @foreach($facts as $f)
                    @php($tag = !empty($f['href']) ? 'a' : 'div')
                    <{{ $tag }} @if(!empty($f['href'])) href="{{ $f['href'] }}" @if(!empty($f['external'])) target="_blank" rel="noopener" @endif @endif
                        class="group flex min-w-0 items-start gap-3 bg-dark/95 p-4 transition hover:bg-white/[0.04] lg:p-5">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-accent/12 text-accent ring-1 ring-accent/20"><x-site.icon :name="$f['icon']" class="h-4 w-4" /></span>
                        <span class="min-w-0">
                            <span class="block text-[11px] font-semibold uppercase tracking-[.1em] text-paper/40">{{ $f['label'] }}</span>
                            <span class="mt-0.5 block break-words text-sm leading-snug text-paper {{ !empty($f['href']) ? 'group-hover:text-accent' : '' }}">{{ $f['value'] }}</span>
                            @if(!empty($f['sub']))<span class="mt-0.5 block text-xs text-paper/45">{{ $f['sub'] }}</span>@endif
                        </span>
                    </{{ $tag }}>
                @endforeach
            </address>
        @endif

        @if(setting('payment.footer_badge', true))
            {{-- Payment methods banner (EPS asks merchants to show it). --}}
            @php($style = setting('payment.footer_badge_style', 'light') === 'dark' ? 'dark' : 'light')
            <div class="mt-3 {{ $style === 'light' ? 'rounded-2xl bg-white px-3 py-2 sm:px-4' : '' }}">
                <picture>
                    <source media="(max-width: 640px)" srcset="{{ asset('images/payments/eps-footer-mobile-'.$style.'.webp') }}" width="720" height="126">
                    <img src="{{ asset('images/payments/eps-footer-'.$style.'.webp') }}" width="2400" height="123" alt="{{ __('site.footer.pay_with') }}: VISA, Mastercard, American Express, DBBL Nexus, Cellfin, Rocket, bKash, Nagad, Tap, Meghna Pay, Islami Bank mCash, Upay, OK Wallet · EPS" loading="lazy" decoding="async" class="h-auto w-full">
                </picture>
            </div>
        @endif

        {{-- Legal line --}}
        <div class="mt-8 flex flex-col gap-4 border-t border-white/10 py-6 text-[12.5px] text-paper/45 md:flex-row md:items-center md:justify-between">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                    <span>© {{ bn_digits(date('Y')) }} {{ t(setting('general.site_name')) }}. {{ __('site.footer.rights') }}</span>
                    @foreach(\App\Support\Menu::get('footer_legal') as $l)
                        <a href="{{ $l->href() }}" class="transition hover:text-paper">{{ $l->tr('label') }}</a>
                    @endforeach
                </div>
                @php($note = array_filter([t(setting('general.footer_note')), setting('general.company_reg'), ($b = setting('general.basis_member')) ? 'BASIS '.__('site.invoice.basis_short').' '.$b : null]))
                @if($note)<p class="text-paper/30">{{ implode(' · ', $note) }}</p>@endif
            </div>
            @include('partials.lang-switch', ['class' => 'self-start md:self-auto !border-white/15 [&_a]:!text-paper/60 [&_a[aria-current]]:!bg-paper [&_a[aria-current]]:!text-ink'])
        </div>
    </div>
    {{-- Oversized wordmark, cut by the page edge (desktop only, purely decorative) --}}
    <div aria-hidden="true" class="pointer-events-none hidden h-[7.5vw] select-none overflow-hidden md:block">
        <p class="text-center font-display text-[17vw] font-bold leading-[.8] tracking-tighter text-transparent [background-image:linear-gradient(to_bottom,color-mix(in_oklab,var(--gx-paper)_10%,transparent),transparent_80%)] [background-clip:text]">{{ t(setting('general.site_name'), 'en') }}</p>
    </div>
</footer>
