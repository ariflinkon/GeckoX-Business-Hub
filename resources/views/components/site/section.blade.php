@props(['d' => [], 'pad' => 'py-16 md:py-24'])
@php
    $bg = $d['background'] ?? 'paper';
    $classes = match ($bg) {
        'dark' => 'band-pine',
        'deep' => 'band-leaf',
        'surface' => 'bg-surface',
        'primary' => 'bg-primary text-primary-ink',
        'accent' => 'bg-accent text-ink',
        default => '',
    };
    $pad = match ($d['spacing'] ?? null) { 'tight' => 'py-12 md:py-16', 'none' => '', 'loose' => 'py-24 md:py-36', default => $pad };
@endphp
<section @if(!empty($d['anchor'])) id="{{ $d['anchor'] }}" @endif data-bg="{{ $bg }}" {{ $attributes->merge(['class' => "$classes $pad"]) }}>
    {{ $slot }}
</section>
