<div style="display:grid;gap:1rem;justify-items:center;text-align:center">
    <div style="width:240px;height:240px;background:#fff;padding:8px;border-radius:12px">{!! $svg !!}</div>
    <div>
        @if($device->channel === 'whatsapp')
            <p style="font-size:.85rem;opacity:.7">Give this code to your WhatsApp server. It calls <span style="font-family:ui-monospace,monospace">POST /api/sms/v1/pair</span> with it once:</p>
        @else
            <p style="font-size:.85rem;opacity:.7">Open the GeckoX SMS app → <strong>Pair</strong> → scan this code. Or type:</p>
        @endif
        <p style="margin-top:.5rem;font-family:ui-monospace,monospace;font-size:1.6rem;font-weight:700;letter-spacing:.12em">{{ $code }}</p>
        <p style="margin-top:.25rem;font-size:.8rem;opacity:.7">Server: <span style="font-family:ui-monospace,monospace">{{ $server }}</span></p>
        <p style="margin-top:.75rem;font-size:.8rem;opacity:.7">The code works once and expires in {{ $minutes }} minutes.@if($device->isPaired()) Pairing replaces the {{ $device->channel === 'whatsapp' ? 'server' : 'phone' }} that is paired now.@endif</p>
    </div>
</div>
