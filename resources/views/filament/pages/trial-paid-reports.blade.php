<x-filament-panels::page>
    <style>
        .gx-tabs{display:inline-flex;gap:.25rem;padding:.25rem;border-radius:12px;background:var(--gray-100)}
        .gx-tabs button{padding:.45rem 1.1rem;border-radius:9px;font-size:.9rem;font-weight:600;color:var(--gray-600)}
        .gx-tabs button.on{background:#fff;color:var(--gray-950);box-shadow:0 1px 2px rgb(0 0 0/.08)}
        .gx-r-bar{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
        .gx-r-bar button{padding:.35rem .85rem;border-radius:999px;font-size:.85rem;font-weight:500;color:var(--gray-600);background:var(--gray-100)}
        .gx-r-bar button.on{background:var(--primary-600);color:#fff}
        .gx-r-bar input,.gx-r-bar select{border-radius:9px;border:1px solid var(--gray-200);padding:.3rem .6rem;font-size:.85rem;background:#fff}
        .gx-r-bar small{margin-left:auto;color:var(--gray-500);font-size:.8rem}
        .gx-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem} @media(min-width:900px){.gx-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}} @media(min-width:1300px){.gx-kpis.six{grid-template-columns:repeat(6,minmax(0,1fr))}}
        .gx-kpi{background:#fff;border-radius:14px;padding:1rem 1.1rem;box-shadow:0 1px 2px rgb(0 0 0/.05);border-top:3px solid var(--c)}
        .gx-kpi span{display:block;font-size:.8rem;color:var(--gray-500)} .gx-kpi b{display:block;font-size:1.45rem;font-weight:700;color:var(--gray-950);margin-top:.2rem;letter-spacing:-.02em}
        .gx-kpi em{display:block;font-style:normal;font-size:.78rem;margin-top:.15rem;color:var(--gray-500)}
        .gx-grid2{display:grid;gap:1rem;grid-template-columns:1fr} @media(min-width:1100px){.gx-grid2{grid-template-columns:1fr 1fr}}
        .gx-box{background:#fff;border-radius:14px;padding:1.1rem 1.2rem;box-shadow:0 1px 2px rgb(0 0 0/.05);overflow-x:auto}
        .gx-box h3{font-weight:600;font-size:.98rem;color:var(--gray-950);margin-bottom:.8rem;display:flex;justify-content:space-between;gap:1rem}
        .gx-box h3 small{font-weight:400;color:var(--gray-500);font-size:.8rem}
        .gx-tbl{width:100%;font-size:.86rem;border-collapse:collapse} .gx-tbl th{text-align:left;font-weight:500;color:var(--gray-500);font-size:.78rem;padding:0 0 .45rem}
        .gx-tbl td{padding:.5rem 0;border-top:1px solid var(--gray-100);vertical-align:middle} .gx-tbl .n{text-align:right;white-space:nowrap;padding-left:.9rem;font-variant-numeric:tabular-nums}
        .gx-pill{display:inline-block;padding:.1rem .5rem;border-radius:999px;font-size:.74rem;font-weight:600}
        .gx-pill.active{background:var(--info-50);color:var(--info-700)} .gx-pill.expired{background:var(--gray-100);color:var(--gray-600)} .gx-pill.converted{background:var(--success-50);color:var(--success-700)}
        .gx-pill.new{background:var(--primary-50);color:var(--primary-700)} .gx-pill.renewal{background:var(--warning-50);color:var(--warning-700)}
        .gx-split{display:flex;height:10px;border-radius:9px;overflow:hidden;background:var(--gray-100);margin:.4rem 0 .6rem} .gx-split i{display:block;height:100%}
        .gx-empty{color:var(--gray-400);font-size:.86rem;padding:.6rem 0}
        .dark .gx-kpi,.dark .gx-box,.dark .gx-tabs button.on{background:var(--gray-900);box-shadow:none} .dark .gx-kpi b,.dark .gx-box h3,.dark .gx-tabs button.on{color:#fff}
        .dark .gx-tabs,.dark .gx-r-bar button{background:var(--gray-800);color:var(--gray-300)} .dark .gx-r-bar button.on{background:var(--primary-500);color:#fff}
        .dark .gx-r-bar input,.dark .gx-r-bar select{background:var(--gray-900);border-color:var(--gray-700);color:#fff} .dark .gx-tbl td{border-color:rgb(255 255 255/.06)}
    </style>
    @php
        $multi = fn (array $byCur) => $byCur ? collect($byCur)->map(fn ($v, $c) => money($v, $c))->implode(' · ') : money(0);
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="gx-tabs" role="tablist">
            <button type="button" role="tab" wire:click="$set('tab', 'trials')" @class(['on' => $tab === 'trials']) aria-selected="{{ $tab === 'trials' ? 'true' : 'false' }}">Trial report</button>
            <button type="button" role="tab" wire:click="$set('tab', 'paid')" @class(['on' => $tab === 'paid']) aria-selected="{{ $tab === 'paid' ? 'true' : 'false' }}">Paid report</button>
        </div>
        <div class="gx-r-bar">
            <select wire:model.live="product" aria-label="Product">
                <option value="">All products</option>
                @foreach($productOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="gx-r-bar">
        @foreach($ranges as $k => $label)
            <button type="button" wire:click="$set('range', '{{ $k }}')" @class(['on' => $range === $k])>{{ $label }}</button>
        @endforeach
        <button type="button" wire:click="$set('range', 'custom')" @class(['on' => $range === 'custom'])>Custom</button>
        @if($range === 'custom')
            <input type="date" wire:model.live="from" aria-label="From"> – <input type="date" wire:model.live="to" aria-label="To">
        @endif
        <small>{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}</small>
    </div>

    @if($tab === 'trials')
        <div class="gx-kpis six">
            <div class="gx-kpi" style="--c:var(--info-500)"><span>Trials taken</span><b>{{ number_format($trial['total']) }}</b><em>{{ $trial['website'] }} on the website · {{ $trial['app'] }} in the apps</em></div>
            <div class="gx-kpi" style="--c:var(--primary-500)"><span>Active trials</span><b>{{ number_format($trial['active']) }}</b><em>still running</em></div>
            <div class="gx-kpi" style="--c:var(--gray-400)"><span>Expired trials</span><b>{{ number_format($trial['expired']) }}</b><em>ended without paying</em></div>
            <div class="gx-kpi" style="--c:var(--success-500)"><span>Trial → paid</span><b>{{ number_format($trial['converted']) }}</b><em>bought the same product</em></div>
            <div class="gx-kpi" style="--c:var(--violet-500)"><span>Conversion rate</span><b>{{ $trial['rate'] }}%</b><em>of trials taken</em></div>
            <div class="gx-kpi" style="--c:var(--warning-500)"><span>Time to convert</span><b>{{ $trial['avg_days'] === null ? '—' : $trial['avg_days'].' d' }}</b><em>average, trial start → payment</em></div>
        </div>

        <div class="gx-box">
            <h3>Trials by product <small>{{ count($trial['products']) }} products</small></h3>
            @if(empty($trial['products']))<p class="gx-empty">No trials in this period.</p>@else
            <table class="gx-tbl">
                <tr><th>Product</th><th class="n">Trials</th><th class="n">Active</th><th class="n">Expired</th><th class="n">Converted</th><th class="n">Rate</th></tr>
                @foreach($trial['products'] as $row)
                    <tr><td>{{ $row['name'] }}
                            <div class="gx-split" title="active / expired / converted"><i style="width:{{ $row['trials'] ? $row['active'] / $row['trials'] * 100 : 0 }}%;background:var(--info-400)"></i><i style="width:{{ $row['trials'] ? $row['expired'] / $row['trials'] * 100 : 0 }}%;background:var(--gray-300)"></i><i style="width:{{ $row['trials'] ? $row['converted'] / $row['trials'] * 100 : 0 }}%;background:var(--success-500)"></i></div></td>
                        <td class="n">{{ $row['trials'] }}</td><td class="n">{{ $row['active'] }}</td><td class="n">{{ $row['expired'] }}</td><td class="n">{{ $row['converted'] }}</td><td class="n"><b>{{ $row['rate'] }}%</b></td></tr>
                @endforeach
            </table>
            @endif
        </div>

        <div class="gx-box">
            <h3>Latest trials <small>export for the full list</small></h3>
            @if($recent->isEmpty())<p class="gx-empty">No trials in this period.</p>@else
            <table class="gx-tbl">
                <tr><th>Started</th><th>Customer</th><th>Product</th><th>Source</th><th class="n">Ends</th><th class="n">State</th></tr>
                @foreach($recent as $t)
                    <tr><td>{{ $t['started_at']->format('d M Y') }}</td><td>{{ $t['customer'] ?: '—' }}<br><small class="text-gray-500">{{ $t['email'] }}</small></td><td>{{ $t['product'] }}</td><td>{{ $t['source'] === 'app' ? 'App' : 'Website' }}</td>
                        <td class="n">{{ $t['expires_at']?->format('d M Y') ?? '—' }}</td><td class="n"><span class="gx-pill {{ $t['state'] }}">{{ ucfirst($t['state']) }}@if($t['days_to_convert'] !== null) · {{ $t['days_to_convert'] }} d @endif</span></td></tr>
                @endforeach
            </table>
            @endif
        </div>
    @else
        @php($totalOrders = max(1, $paid['orders']))
        <div class="gx-kpis">
            <div class="gx-kpi" style="--c:var(--success-500)"><span>Revenue</span><b>{{ $multi($paid['revenue']) }}</b><em>{{ number_format($paid['orders']) }} paid orders · {{ number_format($paid['customers']) }} customers</em></div>
            <div class="gx-kpi" style="--c:var(--primary-500)"><span>New sales</span><b>{{ number_format($paid['new']['orders']) }}</b><em>{{ $multi($paid['new']['revenue']) }}</em></div>
            <div class="gx-kpi" style="--c:var(--warning-500)"><span>Renewals &amp; extensions</span><b>{{ number_format($paid['renewals']['orders']) }}</b><em>{{ $multi($paid['renewals']['revenue']) }}</em></div>
            @foreach($paid['kinds'] as $kind => $k)
                <div class="gx-kpi" style="--c:{{ ['licenses' => 'var(--info-500)', 'products' => 'var(--violet-500)', 'services' => 'var(--gray-500)'][$kind] }}"><span>{{ $k['label'] }}</span><b>{{ number_format($k['orders']) }}</b><em>{{ $multi($k['revenue']) }}</em></div>
            @endforeach
        </div>

        <div class="gx-grid2">
            <div class="gx-box">
                <h3>Revenue by currency <small>as charged</small></h3>
                @if(empty($paid['revenue']))<p class="gx-empty">No paid orders in this period.</p>@else
                <table class="gx-tbl">
                    <tr><th>Currency</th><th class="n">Revenue</th><th class="n">Discounts given</th><th class="n">Refunded</th></tr>
                    @foreach($paid['revenue'] as $cur => $sum)
                        <tr><td><b>{{ $cur }}</b></td><td class="n">{{ money($sum, $cur) }}</td><td class="n">{{ money($paid['discounts'][$cur] ?? 0, $cur) }}</td><td class="n">{{ money($paid['refunds'][$cur] ?? 0, $cur) }}</td></tr>
                    @endforeach
                </table>
                @endif
            </div>
            <div class="gx-box">
                <h3>New vs renewals <small>share of paid orders</small></h3>
                <div class="gx-split" style="height:14px"><i style="width:{{ $paid['new']['orders'] / $totalOrders * 100 }}%;background:var(--primary-500)"></i><i style="width:{{ $paid['renewals']['orders'] / $totalOrders * 100 }}%;background:var(--warning-500)"></i></div>
                <table class="gx-tbl">
                    <tr><td><span class="gx-pill new">New</span></td><td class="n">{{ $paid['new']['orders'] }} orders</td><td class="n">{{ $multi($paid['new']['revenue']) }}</td></tr>
                    <tr><td><span class="gx-pill renewal">Renewal</span></td><td class="n">{{ $paid['renewals']['orders'] }} orders</td><td class="n">{{ $multi($paid['renewals']['revenue']) }}</td></tr>
                </table>
            </div>
        </div>

        <div class="gx-box">
            <h3>Paid sales by product <small>{{ count($paid['products']) }} rows</small></h3>
            @if(empty($paid['products']))<p class="gx-empty">No paid orders in this period.</p>@else
            <table class="gx-tbl">
                <tr><th>Product</th><th class="n">Orders</th><th class="n">New</th><th class="n">Renewals</th><th class="n">Revenue</th></tr>
                @foreach($paid['products'] as $row)
                    <tr><td>{{ $row['name'] }}</td><td class="n">{{ $row['orders'] }}</td><td class="n">{{ $row['new'] }}</td><td class="n">{{ $row['renewals'] }}</td><td class="n"><b>{{ $multi($row['revenue']) }}</b></td></tr>
                @endforeach
            </table>
            @endif
        </div>

        <div class="gx-box">
            <h3>Latest paid orders <small>export for the full list</small></h3>
            @if($recent->isEmpty())<p class="gx-empty">No paid orders in this period.</p>@else
            <table class="gx-tbl">
                <tr><th>Paid</th><th>Order</th><th>Customer</th><th>Item</th><th class="n">Sale</th><th class="n">Amount</th></tr>
                @foreach($recent as $o)
                    <tr><td>{{ $o->paid_at?->format('d M Y') }}</td><td>{{ $o->number }}</td><td>{{ $o->customer_name }}</td><td>{{ $o->item_name }}</td>
                        <td class="n"><span class="gx-pill {{ $o->is_renewal ? 'renewal' : 'new' }}">{{ $o->is_renewal ? 'Renewal' : 'New' }}</span></td><td class="n"><b>{{ money($o->amount, $o->currency ?: 'BDT') }}</b>@if($o->coupon_code)<br><small class="text-gray-500">{{ $o->coupon_code }}</small>@endif</td></tr>
                @endforeach
            </table>
            @endif
        </div>
    @endif
</x-filament-panels::page>
