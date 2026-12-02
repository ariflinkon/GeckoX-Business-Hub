@props(['d' => [], 'align' => 'left', 'size' => 'lg', 'dark' => false, 'tag' => 'h2'])
@php
    $eyebrow = t($d['eyebrow'] ?? null);
    $heading = t($d['heading'] ?? null);
    $sub = t($d['subheading'] ?? null);
    $dark = $dark || in_array($d['background'] ?? '', ['dark', 'primary']);
@endphp
@if($eyebrow || $heading || $sub)
<div {{ $attributes->merge(['class' => ($align === 'center' ? 'mx-auto text-center max-w-3xl' : 'max-w-3xl').' reveal']) }}>
    @if($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
    @if($heading)
        <{{ $tag === 'h1' ? 'h1' : 'h2' }} class="mt-4 font-display font-semibold tracking-tight text-ink {{ $size === 'xl' ? 'text-4xl sm:text-5xl lg:text-[4rem] leading-[1.02]' : 'text-3xl sm:text-4xl lg:text-[3.1rem] leading-[1.05]' }}" style="letter-spacing:-.035em">{!! heading_html($heading) !!}</{{ $tag === 'h1' ? 'h1' : 'h2' }}>
    @endif
    @if($sub)<p class="mt-5 text-lg leading-relaxed text-muted {{ $align === 'center' ? 'mx-auto' : '' }} max-w-2xl">{{ $sub }}</p>@endif
</div>
@endif
