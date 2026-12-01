{{-- Section header in two columns: what it is (left), why it matters + where to go next (right). Keeps sections short and scannable. --}}
@props(['d' => [], 'href' => null, 'link' => null])
@php
    $eyebrow = t($d['eyebrow'] ?? null);
    $heading = t($d['heading'] ?? null);
    $sub = t($d['subheading'] ?? null);
    // Text colours come from the section's tokens, so the same markup reads on light and deep-green bands.
    $dark = ($d['background'] ?? '') === 'primary';
@endphp
@if($eyebrow || $heading || $sub || $href)
<div {{ $attributes->merge(['class' => 'reveal grid gap-6 lg:grid-cols-[1.15fr_1fr] lg:items-end lg:gap-16']) }}>
    <div>
        @if($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        @if($heading)<h2 class="mt-3 font-display text-3xl font-semibold leading-[1.06] tracking-tight sm:text-4xl lg:text-[2.75rem]" style="letter-spacing:-.025em">{!! nl2br(e($heading)) !!}</h2>@endif
    </div>
    @if($sub || $href)
        <div class="lg:pb-1.5">
            @if($sub)<p class="max-w-xl text-[16.5px] leading-relaxed {{ $dark ? 'text-paper/65' : 'text-muted' }}">{{ $sub }}</p>@endif
            @if($href)<a href="{{ $href }}" class="group mt-4 inline-flex items-center gap-1.5 text-[15px] font-semibold {{ $dark ? 'text-paper' : 'text-ink' }}">{{ $link ?: __('site.common.view_all') }} <span class="transition group-hover:translate-x-0.5" aria-hidden="true">→</span></a>@endif
        </div>
    @endif
</div>
@endif
