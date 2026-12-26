@if($one === null)
    <p>{{ $problem }}</p>
@else
    @php
        $page = \App\Filament\Resources\Software\Pages\ProjectPage::class;
        $labels = ['ai_logs' => 'AI logs', 'voice_minutes' => 'Voice minutes', 'storage_mb' => 'Storage, MB', 'users' => 'People', 'projects' => 'Open projects', 'mobile_devices' => 'Phones', 'desktop_devices' => 'Computers',
            'units' => 'Units', 'birds' => 'Birds in running batches', 'cattle' => 'Cattle and goats', 'farms' => 'Farms', 'vehicles' => 'Vehicles that are not sold', 'drivers' => 'Drivers and helpers', 'orders' => 'New orders this month', 'items' => 'Tagged pieces in stock', 'staff' => isset($one['usage']['items']) || isset($one['usage']['orders']) ? 'Staff' : 'Caretakers and managers', 'branches' => 'Branches', 'devices' => 'Devices', 'messages' => 'Messages through GeckoX this month', 'assist' => 'Assistant readings this month'];
        $day = fn (?string $time) => $time === null ? 'none' : \Illuminate\Support\Carbon::parse($time)->timezone('Asia/Dhaka')->format('d M Y, H:i');
    @endphp
    <dl style="display:grid;grid-template-columns:minmax(9rem,auto) 1fr;gap:.45rem 1.25rem;font-size:.9rem">
        @foreach([
            'Owner' => $one['owner']['name'].', '.$one['owner']['email'],
            'Plan' => ($one['plan_name'] ?? 'None').', '.strtolower($page::STATES[$one['state']] ?? $one['state']),
            'Ends' => $day($one['ends_at']), 'Plan last read' => $day($one['checked_at']), 'Joined' => $day($one['created_at']), 'Last active' => $day($one['last_active_at']),
        ] + array_filter(['Suspended' => $one['suspended_reason'], 'Support may look until' => $one['support_until'] ? $day($one['support_until']) : null, 'Asked to be deleted' => $one['delete_requested_at'] ? $day($one['delete_requested_at']) : null]) as $label => $value)
            <dt style="opacity:.7">{{ $label }}</dt><dd>{{ $value }}</dd>
        @endforeach
        @foreach(array_intersect_key($labels, $one['usage']) as $key => $label)<dt style="opacity:.7">{{ $label }}</dt><dd>{{ $page::usage($one['usage'][$key]) }}</dd>@endforeach
        @isset($one['devices'])
        <dt style="opacity:.7">Devices</dt>
        <dd>@forelse($one['devices'] as $device)<div>{{ $device['name'] }} ({{ $device['platform'] }} {{ $device['app_version'] }}), {{ $device['user']['name'] }}, seen {{ $day($device['last_seen_at']) }}</div>@empty None @endforelse</dd>
        @endisset
    </dl>
@endif
