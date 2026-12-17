<x-filament-panels::page>
    <style>
        .gx-o{--wa:#257de0;--sms:#f47230;--em:#00b894;display:grid;gap:1.25rem}
        .dark .gx-o{--wa:#338ced;--sms:#e76624;--em:#00a888}
        .gx-o .bar{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
        .gx-o .bar button{padding:.4rem .95rem;border-radius:999px;font-size:.875rem;font-weight:500;color:var(--gray-600);background:var(--gray-100);display:inline-flex;align-items:center;gap:.4rem}
        .gx-o .bar button.on{background:var(--primary-600);color:#fff}
        .gx-o .bar .sep{width:1px;height:1.4rem;background:var(--gray-200);margin:0 .4rem}
        .gx-o .in{padding:.4rem .8rem;border-radius:10px;font-size:.875rem;color:var(--gray-700);background:var(--gray-100);border:0}
        .gx-o .bar small{margin-left:auto;color:var(--gray-500);font-size:.8rem}
        .gx-o .dot{display:inline-block;width:.6rem;height:.6rem;border-radius:2px;background:var(--c);flex:none}
        .gx-o .kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem} @media(min-width:900px){.gx-o .kpis{grid-template-columns:repeat(3,minmax(0,1fr))}} @media(min-width:1280px){.gx-o .kpis{grid-template-columns:repeat(6,minmax(0,1fr))}}
        .gx-o .kpi,.gx-o .box{background:#fff;border-radius:8px;box-shadow:0 1px 2px rgb(0 0 0/.05)}
        .gx-o .kpi{padding:1rem 1.1rem}
        .gx-o .kpi span{display:block;font-size:.82rem;color:var(--gray-500)} .gx-o .kpi b{display:block;font-size:1.55rem;font-weight:700;color:var(--gray-950);margin-top:.2rem;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
        .gx-o .kpi em{display:block;font-style:normal;font-size:.78rem;margin-top:.15rem;color:var(--gray-500)}
        .gx-o .grid2{display:grid;gap:1rem;grid-template-columns:1fr} @media(min-width:1100px){.gx-o .grid2{grid-template-columns:3fr 2fr}}
        .gx-o .box{padding:1.1rem 1.2rem;min-width:0}
        .gx-o .box h3{font-weight:600;font-size:.98rem;color:var(--gray-950);margin-bottom:.8rem;display:flex;justify-content:space-between;align-items:baseline;gap:1rem;flex-wrap:wrap}
        .gx-o .box h3 small{font-weight:400;color:var(--gray-500);font-size:.8rem}
        .gx-o .legend{display:flex;gap:.9rem;flex-wrap:wrap;font-size:.8rem;color:var(--gray-600)} .gx-o .legend span{display:inline-flex;align-items:center;gap:.35rem}
        .gx-o .cols{display:flex;align-items:flex-end;gap:3px;height:180px;padding-top:.6rem;border-bottom:1px solid var(--gray-200)}
        .gx-o .cols > div{flex:1;height:100%;display:flex;flex-direction:column-reverse;gap:2px;min-width:0;cursor:default}
        .gx-o .cols > div:hover{background:var(--gray-50)}
        .gx-o .cols i{display:block;width:100%;max-width:34px;margin:0 auto;background:var(--c)} .gx-o .cols i:last-child{border-radius:4px 4px 0 0}
        .gx-o .ticks{display:flex;gap:3px;margin-top:.35rem} .gx-o .ticks span{flex:1;min-width:0;font-size:.68rem;color:var(--gray-500);text-align:center;white-space:nowrap;overflow:visible}
        .gx-o .rows{width:100%;font-size:.875rem;border-collapse:collapse}
        .gx-o .rows th{font-weight:500;font-size:.78rem;color:var(--gray-500);text-align:right;padding:.35rem 0 .45rem .8rem;white-space:nowrap} .gx-o .rows th:first-child{text-align:left;padding-left:0}
        .gx-o .rows td{padding:.55rem 0 .55rem .8rem;border-top:1px solid var(--gray-100);vertical-align:middle;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .gx-o .rows td:first-child{text-align:left;padding-left:0;white-space:normal}
        .gx-o .rows td small{display:block;color:var(--gray-500);font-size:.75rem}
        .gx-o .rows a{color:var(--primary-600);font-weight:500} .gx-o .rows a:hover{text-decoration:underline}
        .gx-o .share{height:6px;border-radius:2px;background:var(--gray-100);margin-top:.3rem;overflow:hidden} .gx-o .share i{display:block;height:100%;background:var(--c);border-radius:0 2px 2px 0}
        .gx-o .funnel{display:grid;gap:.55rem} .gx-o .funnel div{display:grid;grid-template-columns:7.5rem 1fr 5.5rem;gap:.7rem;align-items:center;font-size:.86rem}
        .gx-o .funnel i{display:block;height:20px;border-radius:0 4px 4px 0;background:var(--c);min-width:2px} .gx-o .funnel b{text-align:right;font-variant-numeric:tabular-nums;font-weight:600}
        .gx-o .funnel b small{font-weight:400;color:var(--gray-500);margin-left:.3rem}
        .gx-o .tag{display:inline-block;font-size:.7rem;font-weight:500;padding:.05rem .45rem;border-radius:4px;background:var(--gray-100);color:var(--gray-600);margin-right:.35rem}
        .gx-o .empty{color:var(--gray-400);font-size:.86rem;padding:.6rem 0}
        .gx-o .note{font-size:.8rem;color:var(--gray-500)}
        .gx-o details summary{cursor:pointer;font-size:.8rem;color:var(--gray-500);margin-top:.7rem}
        .gx-o .scroll{overflow-x:auto}
        .dark .gx-o .kpi,.dark .gx-o .box{background:var(--gray-900);box-shadow:none} .dark .gx-o .kpi b,.dark .gx-o .box h3{color:#fff}
        .dark .gx-o .bar button{background:var(--gray-800);color:var(--gray-300)} .dark .gx-o .bar button.on{background:var(--primary-500);color:#fff}
        .dark .gx-o .in{background:var(--gray-800);color:var(--gray-200);color-scheme:dark}
        .dark .gx-o .rows td{border-color:rgb(255 255 255/.06)} .dark .gx-o .share,.dark .gx-o .tag{background:rgb(255 255 255/.08)} .dark .gx-o .tag{color:var(--gray-300)}
        .dark .gx-o .cols{border-color:rgb(255 255 255/.1)} .dark .gx-o .cols > div:hover{background:rgb(255 255 255/.04)}
    </style>
    @php
        $color = ['whatsapp' => 'var(--wa)', 'sms' => 'var(--sms)', 'email' => 'var(--em)'];
        $pct = fn ($n, $of) => $of > 0 ? round($n * 100 / $of, 1).'%' : '—';
        $n = fn ($v) => number_format((float) $v);
        $engaged = fn (array $t, ?string $ch) => match ($ch) { 'email' => $t['opened'], 'sms' => null, 'whatsapp' => $t['seen'], default => $t['opened'] + $t['seen'] };
        $shown = $only ? [$only => $channels[$only]] : array_diff_key($channels, ['all' => 1]);
        $peak = max(1, ...array_map(fn ($b) => array_sum(array_intersect_key($b['values'], $shown)), $trend['buckets'] ?: [['values' => []]]));
    @endphp

    <div class="gx-o">
        <div class="bar" role="group" aria-label="Channel">
            @foreach($channels as $k => $label)
                <button type="button" wire:click="$set('channel', '{{ $k }}')" @class(['on' => $channel === $k]) aria-pressed="{{ $channel === $k ? 'true' : 'false' }}">
                    @if($k !== 'all')<span class="dot" style="--c:{{ $color[$k] }}"></span>@endif{{ $label }}
                </button>
            @endforeach
            <span class="sep"></span>
            <select wire:model.live="range" class="in" aria-label="Period">
                @foreach($ranges as $k => $label)
                    <option value="{{ $k }}">{{ $label }}</option>
                @endforeach
            </select>
            @if($range === 'custom')
                <input type="date" wire:model.live="from" class="in" aria-label="From">
                <span class="note">to</span>
                <input type="date" wire:model.live="to" class="in" aria-label="To">
            @endif
            <select wire:model.live="kind" class="in" aria-label="Show">
                @foreach($kinds as $k => $label)
                    <option value="{{ $k }}">{{ $label }}</option>
                @endforeach
            </select>
            <small>{{ $start ? $start->format('d M Y') : 'Start' }} – {{ ($end ?? now())->format('d M Y') }}</small>
        </div>

        {{-- Headline numbers: they follow the channel, period and type above. --}}
        <div class="kpis">
            <div class="kpi"><span>Sent</span><b>{{ $n($sum['sent']) }}</b><em>of {{ $n($sum['messages']) }} messages · {{ $n($sum['waiting']) }} waiting</em></div>
            <div class="kpi"><span>Delivered</span><b>{{ $n($sum['delivered']) }}</b><em>{{ $pct($sum['delivered'], $sum['sent']) }} of sent</em></div>
            <div class="kpi"><span>Failed</span><b>{{ $n($sum['failed']) }}</b><em>{{ $pct($sum['failed'], $sum['messages']) }} of all · {{ $n($sum['skipped']) }} skipped</em></div>
            @if($only === 'sms')
                <div class="kpi"><span>Opened</span><b>—</b><em>SMS has no read receipts</em></div>
            @else
                <div class="kpi"><span>{{ $only === 'email' ? 'Opened' : ($only === 'whatsapp' ? 'Seen' : 'Opened or seen') }}</span><b>{{ $n($engaged($sum, $only)) }}</b><em>{{ $pct($engaged($sum, $only), $sum['delivered']) }} of delivered</em></div>
            @endif
            <div class="kpi"><span>Clicked a link</span><b>{{ $n($sum['clicked']) }}</b><em>{{ $pct($sum['clicked'], $sum['delivered']) }} of delivered</em></div>
            <div class="kpi"><span>Orders</span><b>{{ $n($sum['orders']) }}</b><em>{{ money($sum['revenue']) }} · {{ $pct($sum['orders'], $sum['delivered']) }} converted</em></div>
        </div>

        <div class="grid2">
            {{-- Messages sent over time, stacked by channel. --}}
            <div class="box">
                <h3>Messages sent <small>per {{ $trend['unit'] }}</small></h3>
                @if(count($shown) > 1)
                    <div class="legend" style="margin:-.3rem 0 .4rem">
                        @foreach($shown as $k => $label)<span><span class="dot" style="--c:{{ $color[$k] }}"></span>{{ $label }}</span>@endforeach
                    </div>
                @endif
                @if(array_sum(array_map(fn ($b) => array_sum($b['values']), $trend['buckets'])) === 0)
                    <p class="empty">Nothing was sent in this period.</p>
                @else
                    <div class="cols" role="img" aria-label="Messages sent per {{ $trend['unit'] }}">
                        @foreach($trend['buckets'] as $b)
                            @php
                                $tip = $b['label'].': '.collect($shown)->map(fn ($label, $k) => $label.' '.number_format($b['values'][$k] ?? 0))->implode(', ');
                            @endphp
                            <div title="{{ $tip }}">
                                @foreach($shown as $k => $label)
                                    @if(($b['values'][$k] ?? 0) > 0)
                                        <i style="--c:{{ $color[$k] }};height:{{ max(1, round($b['values'][$k] * 100 / $peak, 2)) }}%"></i>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    @php
                        $step = max(1, (int) ceil(count($trend['buckets']) / 10));
                    @endphp
                    <div class="ticks" aria-hidden="true">
                        @foreach($trend['buckets'] as $i => $b)<span>{{ $i % $step === 0 ? $b['label'] : '' }}</span>@endforeach
                    </div>
                    <details>
                        <summary>Show as a table</summary>
                        <div class="scroll"><table class="rows">
                            <tr><th>{{ ucfirst($trend['unit']) }}</th>@foreach($shown as $label)<th>{{ $label }}</th>@endforeach</tr>
                            @foreach($trend['buckets'] as $b)
                                <tr><td>{{ $b['label'] }}</td>@foreach($shown as $k => $label)<td>{{ $n($b['values'][$k] ?? 0) }}</td>@endforeach</tr>
                            @endforeach
                        </table></div>
                    </details>
                @endif
            </div>

            @if(! $only)
                {{-- All channels: side by side. --}}
                <div class="box">
                    <h3>Channels compared <small>share of messages sent</small></h3>
                    <table class="rows">
                        <tr><th>Channel</th><th>Sent</th><th>Delivered</th><th>Opened / seen</th><th>Clicked</th><th>Orders</th></tr>
                        @foreach(array_diff_key($channels, ['all' => 1]) as $k => $label)
                            @php
                                $t = $totals[$k];
                            @endphp
                            <tr>
                                <td>
                                    <span style="display:inline-flex;align-items:center;gap:.4rem"><span class="dot" style="--c:{{ $color[$k] }}"></span>{{ $label }}</span>
                                    <div class="share" style="--c:{{ $color[$k] }}"><i style="width:{{ $totals['all']['sent'] ? round($t['sent'] * 100 / $totals['all']['sent'], 2) : 0 }}%"></i></div>
                                </td>
                                <td>{{ $n($t['sent']) }}</td>
                                <td>{{ $pct($t['delivered'], $t['sent']) }}</td>
                                <td>{{ $k === 'sms' ? '—' : $pct($engaged($t, $k), $t['delivered']) }}</td>
                                <td>{{ $pct($t['clicked'], $t['delivered']) }}</td>
                                <td>{{ $n($t['orders']) }}<small>{{ money($t['revenue']) }}</small></td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @else
                {{-- One channel: where people drop off. --}}
                @php
                    $steps = array_filter([
                        'Sent' => $sum['sent'],
                        'Delivered' => $sum['delivered'],
                        $only === 'email' ? 'Opened' : 'Seen' => $only === 'sms' ? null : $engaged($sum, $only),
                        'Clicked a link' => $sum['clicked'],
                        'Bought' => $sum['orders'],
                    ], fn ($v) => $v !== null);
                @endphp
                <div class="box">
                    <h3>{{ $channels[$only] }} funnel <small>share of sent</small></h3>
                    <div class="funnel">
                        @foreach($steps as $label => $v)
                            <div title="{{ $label }}: {{ $n($v) }} ({{ $pct($v, $sum['sent']) }} of sent)">
                                <span>{{ $label }}</span>
                                <i style="--c:{{ $color[$only] }};width:{{ $sum['sent'] ? max(0.5, round($v * 100 / $sum['sent'], 2)) : 0.5 }}%"></i>
                                <b>{{ $n($v) }}<small>{{ $pct($v, $sum['sent']) }}</small></b>
                            </div>
                        @endforeach
                    </div>
                    @if($only === 'sms')
                        <p class="note" style="margin-top:.8rem">SMS has no read receipts, so there is no "seen" step.</p>
                    @elseif($only === 'email')
                        <p class="note" style="margin-top:.8rem">Opens are counted when the e-mail's images load; some mail apps hide them. Clicks and orders are exact.</p>
                    @else
                        <p class="note" style="margin-top:.8rem">"Seen" comes from WhatsApp's blue ticks. People who turned read receipts off never show as seen.</p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Cart recovery reminders. --}}
        <div class="kpis">
            <div class="kpi"><span>Unfinished checkouts</span><b>{{ $n($carts['started']) }}</b><em>{{ $only && $only !== 'email' ? 'that got a '.$channels[$only].' reminder' : 'in this period' }}</em></div>
            <div class="kpi"><span>Reminded</span><b>{{ $n($carts['reminded']) }}</b><em>{{ $pct($carts['reminded'], $carts['started']) }} of checkouts</em></div>
            <div class="kpi"><span>Recovered</span><b>{{ $n($carts['recovered']) }}</b><em>{{ $pct($carts['recovered'], $carts['reminded']) }} of reminded</em></div>
            <div class="kpi"><span>Recovered sales</span><b>{{ money($carts['revenue']) }}</b><em>
                <a href="{{ \App\Filament\Resources\CheckoutCarts\CheckoutCartResource::getUrl() }}" style="color:var(--primary-600)">Cart recovery</a>
            </em></div>
        </div>

        {{-- Every campaign and automation. --}}
        <div class="box">
            <h3>
                <span>{{ $kinds[$kind] }} <small>{{ $only ? $channels[$only] : 'every channel' }} · orders within {{ $window }} days of a message</small></span>
                <a href="{{ $this->logUrl() }}" class="note" style="color:var(--primary-600);font-weight:500">Open the message log →</a>
            </h3>
            @if($sources->isEmpty())
                <p class="empty">No campaign or automation messages in this period.</p>
            @else
                <div class="scroll">
                    <table class="rows">
                        <tr>
                            <th>Name</th>@if(! $only)<th>Channel</th>@endif<th>Sent</th><th>Delivered</th><th>Failed</th>
                            @if($only !== 'sms')<th>{{ $only === 'email' ? 'Opened' : ($only === 'whatsapp' ? 'Seen' : 'Opened / seen') }}</th>@endif
                            <th>Clicked</th><th>Unsubscribed</th><th>Orders</th><th>Revenue</th>
                        </tr>
                        @foreach($sources as $r)
                            @php
                                $url = $this::editUrl($r);
                            @endphp
                            <tr>
                                <td>
                                    <span class="tag">{{ $r['kind'] === 'campaign' ? 'Campaign' : 'Automation' }}</span>
                                    @if($url)<a href="{{ $url }}">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif
                                    @if($r['detail'])<small>{{ $r['detail'] }}</small>@endif
                                </td>
                                @if(! $only)
                                    <td><a href="{{ $this->logUrl($r['channel']) }}" style="display:inline-flex;align-items:center;gap:.35rem;color:inherit;font-weight:400"><span class="dot" style="--c:{{ $color[$r['channel']] ?? 'var(--gray-400)' }}"></span>{{ $channels[$r['channel']] ?? $r['channel'] }}</a></td>
                                @endif
                                <td>{{ $n($r['sent']) }}@if($r['waiting'])<small>{{ $n($r['waiting']) }} waiting</small>@endif</td>
                                <td>{{ $n($r['delivered']) }}<small>{{ $pct($r['delivered'], $r['sent']) }}</small></td>
                                <td>{{ $n($r['failed']) }}@if($r['skipped'])<small>{{ $n($r['skipped']) }} skipped</small>@endif</td>
                                @if($only !== 'sms')
                                    <td>{{ $r['channel'] === 'sms' ? '—' : $n($r['opened'] + $r['seen']) }}@if($r['channel'] !== 'sms')<small>{{ $pct($r['opened'] + $r['seen'], $r['delivered']) }}</small>@endif</td>
                                @endif
                                <td>{{ $n($r['clicked']) }}<small>{{ $pct($r['clicked'], $r['delivered']) }}</small></td>
                                <td>{{ $n($r['unsubscribed']) }}</td>
                                <td>{{ $n($r['orders']) }}</td>
                                <td>{{ money($r['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
