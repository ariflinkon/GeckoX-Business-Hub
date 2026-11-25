@props(['name' => null])
@php
    try {
        $svg = svg('heroicon-o-'.($name ?: 'sparkles'), $attributes->get('class', 'h-6 w-6'))->toHtml();
    } catch (\Throwable) {
        $svg = svg('heroicon-o-sparkles', $attributes->get('class', 'h-6 w-6'))->toHtml();
    }
@endphp
{!! $svg !!}
