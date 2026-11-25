@props(['label' => null, 'url' => null, 'variant' => 'primary'])
@if(t($label) && $url)
    <a href="{{ str_starts_with($url, 'http') || str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') ? $url : url($url) }}" {{ $attributes->merge(['class' => 'btn btn-'.$variant]) }}>
        {{ t($label) }}
        @if($variant === 'primary' || $variant === 'dark' || $variant === 'accent')<span aria-hidden="true">→</span>@endif
    </a>
@endif
