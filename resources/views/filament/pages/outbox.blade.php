<x-filament-panels::page>
    <style>
        .gx-r-bar{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
        .gx-r-bar button{padding:.4rem .95rem;border-radius:999px;font-size:.875rem;font-weight:500;color:var(--gray-600);background:var(--gray-100)}
        .gx-r-bar button.on{background:var(--primary-600);color:#fff}
        .gx-r-bar button span{opacity:.75;margin-left:.3rem}
        .dark .gx-r-bar button{background:var(--gray-800);color:var(--gray-300)} .dark .gx-r-bar button.on{background:var(--primary-500);color:#fff}
    </style>
    <div class="gx-r-bar" role="tablist" aria-label="Channel">
        @foreach($channels as $k => $label)
            <button type="button" role="tab" aria-selected="{{ $channel === $k ? 'true' : 'false' }}" wire:click="$set('channel', '{{ $k }}')" @class(['on' => $channel === $k])>{{ $label }}@if($waiting[$k] ?? 0)<span>{{ number_format($waiting[$k]) }} waiting</span>@endif</button>
        @endforeach
    </div>
    {{ $this->table }}
</x-filament-panels::page>
