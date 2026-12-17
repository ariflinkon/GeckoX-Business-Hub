@php
    $statusText = ['active' => __('Active'), 'limit' => __('Limit reached'), 'paused' => __('Paused (quota error)'), 'off' => __('Off'), 'no_key' => __('No API key')];
    $statusColor = ['active' => 'success', 'limit' => 'warning', 'paused' => 'danger', 'off' => 'gray', 'no_key' => 'gray'];
    $bar = fn (int $used, int $limit) => $limit ? min(100, (int) round($used / $limit * 100)) : 0;
@endphp
<div class="gx-mpu">
    <style>
        .gx-mpu{overflow-x:auto}
        .gx-mpu table{width:100%;border-collapse:collapse;font-size:.875rem}
        .gx-mpu th{font-weight:600;text-align:start;color:var(--gray-500);font-size:.75rem;padding:.35rem .5rem;border-bottom:1px solid var(--gray-200)}
        .dark .gx-mpu th{border-color:rgb(255 255 255/.08)}
        .gx-mpu td{padding:.55rem .5rem;border-bottom:1px solid var(--gray-100);vertical-align:middle;white-space:nowrap}
        .dark .gx-mpu td{border-color:rgb(255 255 255/.05)}
        .gx-mpu .slot{color:var(--gray-500);font-size:.75rem}
        .gx-mpu .name{font-weight:600}
        .gx-mpu .use{min-width:7.5rem}
        .gx-mpu .use span{font-variant-numeric:tabular-nums}
        .gx-mpu .track{height:4px;border-radius:2px;background:var(--gray-100);margin-top:.25rem;overflow:hidden}
        .dark .gx-mpu .track{background:rgb(255 255 255/.08)}
        .gx-mpu .fill{display:block;height:100%;background:var(--primary-600)}
        .gx-mpu .fill.hot{background:var(--danger-600)}
        .gx-mpu .note{color:var(--gray-500);font-size:.8rem;margin-top:.5rem}
    </style>
    <table>
        <thead>
            <tr>
                <th>{{ __('Slot') }}</th>
                <th>{{ __('Provider') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ __('Today') }}</th>
                <th>{{ __('This month') }}</th>
                <th>{{ __('Contacts') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($providers as $p)
                <tr>
                    <td class="slot">{{ \App\Services\Mail\EmailProviders::slotLabel($p['priority']) }}</td>
                    <td class="name">{{ $p['label'] }}</td>
                    <td><x-filament::badge :color="$statusColor[$p['status']] ?? 'gray'">{{ $statusText[$p['status']] ?? $p['status'] }}</x-filament::badge></td>
                    @foreach (['daily' => 'daily', 'monthly' => 'monthly', 'contacts' => 'contacts'] as $use => $limit)
                        @php($pct = $bar($p['usage'][$use], $p[$limit]))
                        <td class="use">
                            <span>{{ number_format($p['usage'][$use]) }} / {{ $p[$limit] ? number_format($p[$limit]) : '∞' }}</span>
                            @if ($p[$limit])
                                <div class="track"><span @class(['fill', 'hot' => $pct >= 90]) style="width:{{ $pct }}%"></span></div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="note">{{ __('E-mail goes through the first active provider. At a limit or a quota error it moves to the next one automatically.') }}</p>
</div>
