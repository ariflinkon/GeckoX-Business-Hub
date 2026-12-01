<x-filament-panels::page>
    <style>
        .gx-r-bar{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
        .gx-r-bar button{padding:.35rem .85rem;border-radius:999px;font-size:.85rem;font-weight:500;color:var(--gray-600);background:var(--gray-100)}
        .gx-r-bar button.on{background:var(--primary-600);color:#fff}
        .gx-r-bar small{margin-left:auto;color:var(--gray-500);font-size:.8rem}
        .gx-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem} @media(min-width:900px){.gx-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
        .gx-kpi{background:#fff;border-radius:14px;padding:1rem 1.1rem;box-shadow:0 1px 2px rgb(0 0 0/.05);border-top:3px solid var(--c)}
        .gx-kpi span{display:block;font-size:.8rem;color:var(--gray-500)} .gx-kpi b{display:block;font-size:1.55rem;font-weight:700;color:var(--gray-950);margin-top:.2rem;letter-spacing:-.02em}
        .gx-kpi em{display:block;font-style:normal;font-size:.78rem;margin-top:.15rem;color:var(--gray-500)} .gx-kpi em.up{color:var(--success-600)} .gx-kpi em.down{color:var(--danger-600)}
        .gx-grid2{display:grid;gap:1rem;grid-template-columns:1fr} @media(min-width:1100px){.gx-grid2{grid-template-columns:1fr 1fr}}
        .gx-box{background:#fff;border-radius:14px;padding:1.1rem 1.2rem;box-shadow:0 1px 2px rgb(0 0 0/.05)}
        .gx-box h3{font-weight:600;font-size:.98rem;color:var(--gray-950);margin-bottom:.8rem;display:flex;justify-content:space-between;gap:1rem}
        .gx-box h3 small{font-weight:400;color:var(--gray-500);font-size:.8rem}
        .gx-cols{display:flex;align-items:flex-end;gap:.45rem;height:190px;padding-top:1.2rem}
        .gx-cols div{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;min-width:0}
        .gx-cols i{display:block;width:100%;max-width:42px;border-radius:6px 6px 2px 2px;background:var(--primary-500);position:relative;min-height:2px}
        .gx-cols i.now{background:var(--primary-600)}
        .gx-cols i::after{content:attr(data-v);position:absolute;bottom:100%;left:50%;transform:translateX(-50%);font-style:normal;font-size:.66rem;color:var(--gray-500);white-space:nowrap;padding-bottom:2px}
        .gx-cols span{font-size:.7rem;color:var(--gray-500);margin-top:.35rem;white-space:nowrap}
        .gx-rows{width:100%;font-size:.88rem;border-collapse:collapse} .gx-rows td{padding:.45rem 0;border-top:1px solid var(--gray-100);vertical-align:middle}
        .gx-rows td.n{text-align:right;white-space:nowrap;padding-left:.8rem;font-variant-numeric:tabular-nums} .gx-rows tr:first-child td{border-top:0}
        .gx-share{height:6px;border-radius:9px;background:var(--gray-100);margin-top:.3rem;overflow:hidden} .gx-share i{display:block;height:100%;background:var(--c,var(--primary-500));border-radius:9px}
        .gx-funnel{display:grid;gap:.5rem} .gx-funnel div{display:grid;grid-template-columns:8.5rem 1fr 3rem;gap:.7rem;align-items:center;font-size:.86rem}
        .gx-funnel i{display:block;height:22px;border-radius:6px;background:var(--c)} .gx-funnel b{text-align:right;font-variant-numeric:tabular-nums}
        .gx-empty{color:var(--gray-400);font-size:.86rem;padding:.6rem 0}
        .dark .gx-kpi,.dark .gx-box{background:var(--gray-900);box-shadow:none} .dark .gx-kpi b,.dark .gx-box h3{color:#fff}
        .dark .gx-r-bar button{background:var(--gray-800);color:var(--gray-300)} .dark .gx-r-bar button.on{background:var(--primary-500);color:#fff}
        .dark .gx-rows td{border-color:rgb(255 255 255/.06)} .dark .gx-share{background:rgb(255 255 255/.08)}
    </style>

    <div class="gx-r-bar">
        @foreach($ranges as $k => $label)
            <button type="button" wire:click="$set('range', '{{ $k }}')" @class(['on' => $range === $k])>{{ $label }}</button>
        @endforeach
        <small>{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</small>
    </div>

    <div class="gx-kpis">
        <div class="gx-kpi" style="--c:var(--success-500)"><span>Net revenue</span><b>{{ money($sum['net']) }}</b>
            <em @class(['up' => ($sum['change'] ?? 0) > 0, 'down' => ($sum['change'] ?? 0) < 0])>{{ $sum['change'] === null ? 'Sales minus refunds' : (($sum['change'] > 0 ? '+' : '').$sum['change'].'% sales vs the period before') }}</em></div>
        <div class="gx-kpi" style="--c:var(--info-500)"><span>Paid orders</span><b>{{ number_format($sum['orders']) }}</b><em>Average {{ money(round($sum['average'])) }}</em></div>
        <div class="gx-kpi" style="--c:var(--violet-500)"><span>Customers</span><b>{{ number_format($sum['customers']) }}</b><em>{{ $sum['new_customers'] }} new, {{ $sum['customers'] - $sum['new_customers'] }} returning</em></div>
        <div class="gx-kpi" style="--c:var(--danger-500)"><span>Refunds</span><b>{{ money($sum['refunds']) }}</b><em>{{ $sum['gross'] > 0 ? round($sum['refunds'] / $sum['gross'] * 100, 1) : 0 }}% of sales</em></div>
        <div class="gx-kpi" style="--c:var(--primary-500)"><span>Monthly recurring (now)</span><b>{{ money($recurring['mrr']) }}</b><em>{{ money($recurring['arr']) }} a year · {{ $recurring['licenses'] }} licenses</em></div>
        <div class="gx-kpi" style="--c:var(--warning-500)"><span>Renewals due in 30 days</span><b>{{ $recurring['due'] }}</b><em>about {{ money($recurring['due_value']) }} to collect</em></div>
    </div>

    <div class="gx-box">
        <h3>Net revenue by month <small>last 12 months · sales minus refunds</small></h3>
        @php($max = max(1, max(array_column($months, 'net'))))
        <div class="gx-cols">
            @foreach($months as $i => $m)
                <div><i @class(['now' => $loop->last]) style="height: {{ max(0, $m['net']) / $max * 100 }}%" data-v="{{ $m['net'] >= 1000 ? round($m['net'] / 1000).'k' : ($m['net'] > 0 ? round($m['net']) : '') }}" title="{{ $m['label'] }}: {{ money($m['net']) }}"></i><span>{{ $m['label'] }}</span></div>
            @endforeach
        </div>
    </div>

    <div class="gx-grid2">
        @foreach(['Sales by product' => [$products, 'var(--success-500)'], 'Where buyers came from' => [$sources, 'var(--info-500)']] as $title => [$rows, $c])
            <div class="gx-box" style="--c: {{ $c }}">
                <h3>{{ $title }} <small>{{ count($rows) }} {{ \Illuminate\Support\Str::plural('row', count($rows)) }}</small></h3>
                @if(empty($rows))<p class="gx-empty">No paid orders in this period.</p>@else
                @php($top = max(1, max(array_column($rows, 'revenue'))))
                <table class="gx-rows">
                    @foreach(array_slice($rows, 0, 10) as $row)
                        <tr><td>{{ $row['name'] }}<div class="gx-share"><i style="width: {{ $row['revenue'] / $top * 100 }}%"></i></div></td><td class="n">{{ $row['orders'] }} {{ $row['orders'] === 1 ? 'order' : 'orders' }}</td><td class="n"><b>{{ money($row['revenue']) }}</b></td></tr>
                    @endforeach
                </table>
                @endif
            </div>
        @endforeach
    </div>

    <div class="gx-grid2">
        <div class="gx-box">
            <h3>Leads and deals <small>leads that came in this period</small></h3>
            @php($steps = [['Came in', $pipe['new'], 'var(--warning-500)'], ['Contacted', $pipe['reached'], 'var(--info-500)'], ['Got a proposal', $pipe['proposal'], 'var(--violet-500)'], ['Won', $pipe['won'], 'var(--success-500)']])
            @php($top = max(1, $pipe['new']))
            <div class="gx-funnel">
                @foreach($steps as [$label, $n, $c])
                    <div style="--c: {{ $c }}"><span>{{ $label }}</span><i style="width: {{ max(2, $n / $top * 100) }}%"></i><b>{{ $n }}</b></div>
                @endforeach
            </div>
            <table class="gx-rows" style="margin-top:1rem">
                <tr><td>Win rate (deals closed in this period)</td><td class="n"><b>{{ $pipe['win_rate'] === null ? '—' : $pipe['win_rate'].'%' }}</b></td></tr>
                <tr><td>Value of deals won</td><td class="n"><b>{{ money($pipe['won_value']) }}</b></td></tr>
                <tr><td>Value of open deals now</td><td class="n"><b>{{ money($pipe['open_value']) }}</b></td></tr>
                <tr><td>Quotations sent / accepted</td><td class="n"><b>{{ $pipe['quotes_sent'] }} / {{ $pipe['quotes_accepted'] }}</b> · {{ money($pipe['quotes_value']) }}</td></tr>
            </table>
        </div>
        <div class="gx-box">
            <h3>Marketing messages <small>campaigns and automations sent in this period</small></h3>
            @php($pc = fn ($n, $of) => $of ? round($n * 100 / $of).'%' : '—')
            <table class="gx-rows">
                <tr><td><small>Channel</small></td><td class="n"><small>Sent</small></td><td class="n"><small>Opened / delivered</small></td><td class="n"><small>Clicked</small></td><td class="n"><small>Unsubscribed</small></td></tr>
                @foreach($marketing['channels'] as $ch)
                    <tr><td>{{ $ch['name'] }}</td><td class="n">{{ number_format($ch['sent']) }}</td>
                        <td class="n"><b>{{ $ch['key'] === 'email' ? $pc($ch['opened'], $ch['sent']) : $pc($ch['delivered'], $ch['sent']) }}</b> {{ number_format($ch['key'] === 'email' ? $ch['opened'] : $ch['delivered']) }}</td>
                        <td class="n"><b>{{ $pc($ch['clicked'], $ch['sent']) }}</b> {{ number_format($ch['clicked']) }}</td>
                        <td class="n">{{ $ch['key'] === 'email' ? number_format($ch['unsubscribed']) : '—' }}</td></tr>
                @endforeach
            </table>
            @if($marketing['top'])
                <h3 style="margin-top:1.4rem">Campaigns with the most clicks</h3>
                <table class="gx-rows">
                    @foreach($marketing['top'] as $b)
                        <tr><td><a href="{{ $b['url'] }}" style="text-decoration:underline">{{ $b['name'] }}</a> <small>{{ $b['channel'] }}</small></td><td class="n">{{ number_format($b['sent']) }} sent</td><td class="n">{{ $b['channel'] === 'email' ? $pc($b['opened'], $b['sent']).' opened' : '' }}</td><td class="n"><b>{{ $pc($b['clicked'], $b['sent']) }} clicked</b></td></tr>
                    @endforeach
                </table>
            @endif
        </div>
        <div class="gx-box">
            <h3>Payment methods <small>paid orders</small></h3>
            @if(empty($methods))<p class="gx-empty">No paid orders in this period.</p>@else
            <table class="gx-rows">
                @foreach($methods as $row)<tr><td>{{ $row['name'] }}</td><td class="n">{{ $row['orders'] }}</td><td class="n"><b>{{ money($row['revenue']) }}</b></td></tr>@endforeach
            </table>
            @endif
            <h3 style="margin-top:1.4rem">Other numbers</h3>
            <table class="gx-rows">
                <tr><td>Renewal payments</td><td class="n"><b>{{ money($sum['renewals']) }}</b></td></tr>
                <tr><td>Enquiries by form</td><td class="n">{{ collect($pipe['sources'])->map(fn ($n, $s) => $s.' '.$n)->implode(' · ') ?: '—' }}</td></tr>
                <tr><td>Support requests opened · waiting now</td><td class="n"><b>{{ $pipe['tickets'] }} · {{ $pipe['tickets_open'] }}</b></td></tr>
            </table>
        </div>
    </div>
</x-filament-panels::page>
