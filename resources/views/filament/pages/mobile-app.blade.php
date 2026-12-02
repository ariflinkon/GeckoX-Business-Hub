<x-filament-panels::page>
    <style>
        .gx-app{display:grid;gap:1.25rem} @media(min-width:1000px){.gx-app{grid-template-columns:minmax(0,1fr) minmax(0,1.2fr)}}
        .gx-app-box{background:#fff;border-radius:14px;padding:1.2rem 1.3rem;box-shadow:0 1px 2px rgb(0 0 0/.05)}
        .gx-app-box h3{font-weight:600;font-size:1rem;color:var(--gray-950);margin-bottom:.6rem}
        .gx-app-box p,.gx-app-box li{font-size:.9rem;color:var(--gray-600);line-height:1.55}
        .gx-app-code{font-family:ui-monospace,monospace;font-size:1.5rem;font-weight:700;letter-spacing:.1em;color:var(--gray-950)}
        .gx-app-row{display:flex;justify-content:space-between;gap:1rem;align-items:center;padding:.7rem 0;border-top:1px solid var(--gray-100)}
        .gx-app-row:first-of-type{border-top:0} .gx-app-row b{font-weight:600;color:var(--gray-950);font-size:.92rem} .gx-app-row small{display:block;color:var(--gray-500);font-size:.8rem}
        .gx-app-row button{color:var(--danger-600);font-size:.85rem;font-weight:500}
        .dark .gx-app-box{background:var(--gray-900);box-shadow:none} .dark .gx-app-box h3,.dark .gx-app-code,.dark .gx-app-row b{color:#fff}
        .dark .gx-app-box p,.dark .gx-app-box li{color:var(--gray-300)} .dark .gx-app-row{border-color:rgb(255 255 255/.06)}
    </style>
    <div class="gx-app">
        <div class="gx-app-box" style="text-align:center">
            @if($qrSvg)
                <div style="width:250px;height:250px;background:#fff;padding:8px;border-radius:12px;margin:0 auto">{!! $qrSvg !!}</div>
                <p style="margin-top:.8rem">Open the <strong>GeckoX app</strong> → <strong>Add website</strong> → scan this QR. Or type:</p>
                <p class="gx-app-code" style="margin-top:.4rem">{{ $code }}</p>
                @if($smsCode)<p style="margin-top:.2rem">SMS code: <span class="gx-app-code" style="font-size:1.05rem">{{ $smsCode }}</span></p>@endif
                <p style="margin-top:.3rem;font-size:.8rem">Server: <span style="font-family:ui-monospace,monospace">{{ $server }}</span> · works once, for {{ $minutes }} minutes.</p>
            @else
                <h3>Connect your phone</h3>
                <p>Press <strong>Connect a phone</strong> above to show a QR code. Scan it with the GeckoX app.</p>
                <ul style="text-align:left;margin-top:.8rem;list-style:disc;padding-left:1.2rem">
                    <li>See product and service orders, customers, sales reports and campaign reports (WhatsApp, SMS, e-mail).</li>
                    <li>Approve pending orders and create new ones.</li>
                    <li>Optionally send the site's SMS through the phone's SIM.</li>
                    <li>One app can connect to several websites.</li>
                </ul>
            @endif
        </div>
        <div class="gx-app-box">
            <h3>Connected phones</h3>
            @forelse($phones as $p)
                <div class="gx-app-row" wire:key="ph-{{ $p->id }}">
                    <div>
                        <b>{{ $p->name ?: 'Phone' }}</b>
                        <small>{{ $p->user?->name }} · app {{ $p->app_version ?: '—' }} · used {{ $p->last_used_at?->diffForHumans() ?? 'never' }}</small>
                    </div>
                    <button type="button" wire:click="disconnect({{ $p->id }})" wire:confirm="Disconnect this phone? It loses access at once.">Disconnect</button>
                </div>
            @empty
                <p>No phone connected yet.</p>
            @endforelse
            <p style="margin-top:.9rem;font-size:.8rem">Lost a phone? Disconnect it here, and unpair it in Outreach Hub → SMS & WhatsApp senders.</p>
        </div>
    </div>
</x-filament-panels::page>
