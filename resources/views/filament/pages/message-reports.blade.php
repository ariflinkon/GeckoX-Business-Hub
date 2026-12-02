<x-filament-panels::page>
    <style>
        .gx-r-bar{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
        .gx-r-bar button{padding:.4rem .95rem;border-radius:999px;font-size:.875rem;font-weight:500;color:var(--gray-600);background:var(--gray-100)}
        .gx-r-bar button.on{background:var(--primary-600);color:#fff}
        .gx-r-in{padding:.4rem .8rem;border-radius:10px;font-size:.875rem;color:var(--gray-700);background:var(--gray-100);border:0}
        .dark .gx-r-in{background:var(--gray-800);color:var(--gray-200);color-scheme:dark}
        .gx-r-bar .sep{width:1px;height:1.4rem;background:var(--gray-200);margin:0 .4rem}
        .gx-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem} @media(min-width:900px){.gx-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}} @media(min-width:1280px){.gx-kpis{grid-template-columns:repeat(5,minmax(0,1fr))}}
        .gx-kpi{background:#fff;border-radius:14px;padding:1rem 1.1rem;box-shadow:0 1px 2px rgb(0 0 0/.05)}
        .gx-kpi span{display:block;font-size:.85rem;color:var(--gray-500)} .gx-kpi b{display:block;font-size:1.6rem;font-weight:700;color:var(--gray-950);margin-top:.2rem;letter-spacing:-.02em}
        .gx-kpi em{display:block;font-style:normal;font-size:.8rem;margin-top:.15rem;color:var(--gray-500)}
        .gx-note{font-size:.85rem;color:var(--gray-500)}
        .dark .gx-kpi{background:var(--gray-900);box-shadow:none} .dark .gx-kpi b{color:#fff}
        .dark .gx-r-bar button{background:var(--gray-800);color:var(--gray-300)} .dark .gx-r-bar button.on{background:var(--primary-500);color:#fff}
    </style>
    @php($pct = fn ($n, $of) => $of ? round($n * 100 / $of).'%' : '—')
    <div class="gx-r-bar">
        @foreach($channels as $k => $label)
            <button type="button" wire:click="$set('channel', '{{ $k }}')" @class(['on' => $channel === $k])>{{ $label }}</button>
        @endforeach
        <span class="sep"></span>
        <select wire:model.live="range" class="gx-r-in" aria-label="Period">
            @foreach($ranges as $k => $label)
                <option value="{{ $k }}">{{ $label }}</option>
            @endforeach
        </select>
        @if($range === 'custom')
            <input type="date" wire:model.live="from" class="gx-r-in" aria-label="From">
            <span class="gx-note">to</span>
            <input type="date" wire:model.live="to" class="gx-r-in" aria-label="To">
        @endif
    </div>
    @if($email)
        <div class="gx-kpis">
            <div class="gx-kpi"><span>Sent to</span><b>{{ number_format($stats['people']) }}</b><em>people · {{ number_format($stats['sent']) }} sent, {{ number_format($stats['waiting']) }} waiting</em></div>
            <div class="gx-kpi"><span>Opened</span><b>{{ number_format($stats['opened']) }}</b><em>{{ $pct($stats['opened'], $stats['sent']) }} of sent</em></div>
            <div class="gx-kpi"><span>Clicked a link</span><b>{{ number_format($stats['clicked']) }}</b><em>{{ $pct($stats['clicked'], $stats['sent']) }} of sent</em></div>
            <div class="gx-kpi"><span>Bought</span><b>{{ number_format($stats['bought']) }}</b><em>orders within {{ \App\Services\SmsGateway::PURCHASE_WINDOW_DAYS }} days of an e-mail</em></div>
            <div class="gx-kpi"><span>Unsubscribed</span><b>{{ number_format($stats['unsubscribed']) }}</b><em>{{ number_format($stats['failed']) }} failed</em></div>
        </div>
        <p class="gx-note">Opens are counted when the e-mail's images load, so some mail apps hide them. Clicks and purchases are exact.</p>
    @else
        <div class="gx-kpis">
            <div class="gx-kpi"><span>Sent to</span><b>{{ number_format($stats['numbers']) }}</b><em>different numbers · {{ number_format($stats['total']) }} messages</em></div>
            <div class="gx-kpi"><span>Delivered</span><b>{{ number_format($stats['delivered']) }}</b><em>{{ $pct($stats['delivered'], $stats['sent']) }} of sent · {{ number_format($stats['waiting']) }} waiting</em></div>
            @if(! $sms)
                <div class="gx-kpi"><span>Seen</span><b>{{ number_format($stats['seen']) }}</b><em>{{ $pct($stats['seen'], $stats['delivered']) }} of delivered (blue ticks)</em></div>
            @else
                <div class="gx-kpi"><span>Failed</span><b>{{ number_format($stats['failed']) }}</b><em>{{ $pct($stats['failed'], $stats['total']) }} of all</em></div>
            @endif
            <div class="gx-kpi"><span>Clicked a link</span><b>{{ number_format($stats['clicked']) }}</b><em>{{ $pct($stats['clicked'], $stats['delivered']) }} of delivered</em></div>
            <div class="gx-kpi"><span>Bought</span><b>{{ number_format($stats['bought']) }}</b><em>orders within {{ \App\Services\SmsGateway::PURCHASE_WINDOW_DAYS }} days of a message</em></div>
        </div>
        <p class="gx-note">
            @if(! $sms)
                "Seen" comes from WhatsApp's blue ticks, reported by your WhatsApp server. People who turned read receipts off never show as seen.
            @else
                SMS has no read receipts, so "seen" is not available for SMS. Clicks are counted when a campaign or automation text contains a link.
            @endif
        </p>
    @endif
    {{ $this->table }}
</x-filament-panels::page>
