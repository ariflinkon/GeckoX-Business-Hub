<x-filament-panels::page>
    @include('filament.pages.software.card-style')
    @php($cards = fn (array $facts) => view('filament.pages.software.cards', ['facts' => $facts]))
    {{ $cards($basics) }}
    @if(($more ?? []) !== []){{ $cards($more) }}@endif
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No numbers">{{ $problem }}</x-filament::section>
    @elseif($live)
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
                <a href="{{ $this->getResourceUrl('customers', ['filters' => ['state' => ['value' => $state]]]) }}" wire:navigate><span class="l">{{ \App\Filament\Resources\Software\Pages\ProjectPage::STATES[$state] ?? $state }}</span><span class="v" style="display:block">{{ number_format($count) }}</span><span class="s">customers</span></a>
            @endforeach
        </div>
        {{ $cards($facts) }}
        @if(isset($daily))
        <x-filament::section heading="Per day" collapsible>
            <table class="gx-sl-t"><thead><tr><th>Day</th>@foreach($daily['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>
                @foreach($daily['rows'] as $row)<tr><td>{{ \Illuminate\Support\Carbon::parse($row[0])->format('D, d M') }}</td>@foreach(array_slice($row, 1) as $value)<td>{{ number_format($value) }}</td>@endforeach</tr>@endforeach
            </tbody></table>
        </x-filament::section>
        @else
        <x-filament::section heading="Per day" collapsible>
            <table class="gx-sl-t"><thead><tr><th>Day</th><th>Logs started</th><th>Official PDFs</th><th>AI cost</th></tr></thead><tbody>
                @foreach($days as $day)<tr><td>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M') }}</td><td>{{ number_format($day['logs']) }}</td><td>{{ number_format($day['reports']) }}</td><td>${{ number_format($day['cost_usd'], 2) }}</td></tr>@endforeach
            </tbody></table>
        </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
