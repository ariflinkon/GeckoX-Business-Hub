<x-filament-panels::page>
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No numbers">{{ $problem }}</x-filament::section>
    @else
        <style>
            .gx-sl{display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr))}
            .gx-sl a,.gx-sl div.c{display:block;padding:1rem 1.15rem;border-radius:.85rem;background:#fff;box-shadow:0 0 0 1px var(--gray-200)}
            .gx-sl a:hover{box-shadow:0 0 0 1px var(--primary-500)}
            .gx-sl .l,.gx-sl .s{font-size:.8125rem;color:var(--gray-600)} .gx-sl .v{font-size:1.4rem;font-weight:600;line-height:1.5;overflow-wrap:anywhere}
            .gx-sl .warning .v{color:var(--warning-700)} .gx-sl .danger .v{color:var(--danger-700)}
            .gx-sl-t{width:100%;font-size:.875rem} .gx-sl-t th{text-align:right;font-weight:500;color:var(--gray-600);padding:.4rem .5rem} .gx-sl-t td{text-align:right;padding:.4rem .5rem;border-top:1px solid var(--gray-200);font-variant-numeric:tabular-nums} .gx-sl-t th:first-child,.gx-sl-t td:first-child{text-align:left}
            .dark .gx-sl a,.dark .gx-sl div.c{background:var(--gray-900);box-shadow:0 0 0 1px var(--gray-700)} .dark .gx-sl .l,.dark .gx-sl .s,.dark .gx-sl-t th{color:var(--gray-400)} .dark .gx-sl-t td{border-color:var(--gray-700)}
            .dark .gx-sl .warning .v{color:var(--warning-400)} .dark .gx-sl .danger .v{color:var(--danger-400)}
        </style>
        @if(! in_array($ai, ['on', 'text', 'off'], true) || $missing !== [] || $alarms !== [])
            <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" heading="Needs attention">
                <ul style="list-style:disc;padding-left:1.2rem">
                    @if(! in_array($ai, ['on', 'text', 'off'], true))<li>AI does not run: {{ ['key' => 'the Gemini key is missing in the tool\'s .env file', 'price' => 'a chosen model has no price in Settings'][$ai] ?? $ai }}.</li>@endif
                    @if($missing !== [])<li>Empty in the tool's .env file: {{ implode(', ', $missing) }}.</li>@endif
                    @foreach($alarms as $alarm)<li>{{ is_string($alarm) ? $alarm : json_encode($alarm, JSON_UNESCAPED_UNICODE) }}</li>@endforeach
                </ul>
            </x-filament::section>
        @endif
        <div class="gx-sl" aria-label="Customers by state">
            @foreach($states as $state => $count)
                <a href="{{ \App\Filament\Pages\SiteLog\Customers::getUrl(['filters' => ['state' => ['value' => $state]]]) }}" wire:navigate><span class="l">{{ \App\Filament\Pages\SiteLog\SiteLogPage::STATES[$state] ?? $state }}</span><span class="v" style="display:block">{{ number_format($count) }}</span><span class="s">customers</span></a>
            @endforeach
        </div>
        <div class="gx-sl">
            @foreach($facts as [$label, $value, $more, $tone, $url])
                @if($url)<a href="{{ $url }}" class="{{ $tone }}" wire:navigate>@else<div class="c {{ $tone }}">@endif
                    <span class="l">{{ $label }}</span><span class="v" style="display:block">{{ $value }}</span><span class="s">{{ $more }}</span>
                @if($url)</a>@else</div>@endif
            @endforeach
        </div>
        <x-filament::section heading="Per day" collapsible>
            <table class="gx-sl-t"><thead><tr><th>Day</th><th>Logs started</th><th>Official PDFs</th><th>AI cost</th></tr></thead><tbody>
                @foreach($days as $day)<tr><td>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M') }}</td><td>{{ number_format($day['logs']) }}</td><td>{{ number_format($day['reports']) }}</td><td>${{ number_format($day['cost_usd'], 2) }}</td></tr>@endforeach
            </tbody></table>
        </x-filament::section>
    @endif
    {{ $this->table }}
</x-filament-panels::page>
