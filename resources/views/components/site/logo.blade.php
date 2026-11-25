@props(['dark' => false])
@php($logo = $dark ? (setting('general.logo_dark') ?: setting('general.logo')) : setting('general.logo'))
<a href="{{ url('/') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 shrink-0']) }} aria-label="{{ t(setting('general.site_name')) }}">
    @if($logo)
        <img src="{{ media($logo) }}" alt="{{ t(setting('general.site_name')) }}" class="h-8 w-auto">
    @else
        <svg viewBox="0 0 40 40" class="h-9 w-9" aria-hidden="true">
            <rect width="40" height="40" rx="11" fill="var(--gx-primary)"/>
            <path d="M12 11 L28 29" stroke="var(--gx-primary-ink)" stroke-width="4.2" stroke-linecap="round"/>
            <path d="M28 11 C 22 17, 19 20, 15.5 24.5 C 13.6 27, 14.6 30.2, 17.6 29.6" fill="none" stroke="var(--gx-accent)" stroke-width="4.2" stroke-linecap="round"/>
        </svg>
        <span class="font-display text-[1.32rem] font-bold tracking-tight leading-none {{ $dark ? 'text-paper' : 'text-ink' }}" style="letter-spacing:-.02em">Gecko<span class="text-primary {{ $dark ? '!text-accent' : '' }}">X</span></span>
    @endif
</a>
