{{-- The logo of an online tool with a look of its own. Without an uploaded one: the mark and the name as text. --}}
@props(['face', 'dark' => false])
@php
    use App\Services\ToolFace;
    $name = ToolFace::name($face);
    $logo = $dark ? ($face['pictures']['dark'] ?? $face['pictures']['light']) : $face['pictures']['light'];
@endphp
<a href="{{ ToolFace::home($face) }}" {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-2.5']) }} aria-label="{{ $name }}">
    @if($logo)
        <img src="{{ $logo }}" alt="{{ $name }}" class="h-9 w-auto max-w-[220px] object-contain object-left">
    @else
        <img src="{{ $face['pictures']['icon'] ?? asset("images/tools/{$face['code']}.svg") }}" alt="" class="h-8 w-8 shrink-0 object-contain">
        <span class="truncate text-lg font-semibold leading-none text-ink">{{ $name }}</span>
    @endif
</a>
