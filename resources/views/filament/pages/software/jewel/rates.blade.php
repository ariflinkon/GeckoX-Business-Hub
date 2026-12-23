@php($page = \App\Filament\Resources\Software\Pages\GoldRates::class)
@php($states = ['counting' => ['Counts now', 'success'], 'coming' => ['Waits for its time', 'info'], 'past' => ['Past', 'gray'], 'cancelled' => ['Cancelled', 'danger']])
<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    @include('filament.pages.software.card-style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No rates to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::section heading="The rate that counts now" :description="$desk['current'] === null ? 'No notice was entered yet. Shops cannot sell before the first one, unless they type a rate of their own.' : 'Since '.$page::time($desk['current']['starts_at']).', '.$desk['age_hours'].' hours. Source: '.$desk['current']['source'].'. Enter a new notice each time BAJUS changes the price.'">
            <x-slot name="afterHeader">{{ $this->noticeAction }}</x-slot>
            @if($desk['current'] !== null)
                @include('filament.pages.software.cards', ['facts' => collect($desk['karats'])->filter(fn ($k) => isset($desk['current']['lines'][$k['key']]))->map(fn ($k) => [$k['name'], '৳'.$page::money($desk['current']['bhori'][$k['key']] / 100), 'a bhori. ৳'.$page::money($desk['current']['lines'][$k['key']] / 100).' a gram', null, null])->values()->all()])
            @endif
        </x-filament::section>
        <x-filament::section heading="Notices" description="The last 30. A notice is never changed. Cancel a wrong one and enter it again.">
            <div class="gx-tt"><table><thead><tr><th>In force from</th>@foreach($desk['karats'] as $k)<th>{{ $k['name'] }}</th>@endforeach<th>Source</th><th></th><th></th></tr></thead><tbody>
                @forelse($desk['sets'] as $set)<tr wire:key="set-{{ $set['id'] }}"><td>{{ $page::time($set['starts_at']) }}</td>
                    @foreach($desk['karats'] as $k)<td>{{ isset($set['bhori'][$k['key']]) ? $page::money($set['bhori'][$k['key']] / 100) : '—' }}</td>@endforeach
                    <td>{{ $set['source'] }}</td><td><x-filament::badge :color="$states[$set['state']][1]">{{ $states[$set['state']][0] }}</x-filament::badge></td>
                    <td class="b">@if($set['state'] !== 'cancelled'){{ ($this->cancelRateAction)(['id' => $set['id'], 'source' => $set['source']]) }}@endif</td></tr>
                @empty<tr><td colspan="{{ count($desk['karats']) + 4 }}">No notices yet.</td></tr>@endforelse
            </tbody></table></div>
            <p style="font-size:.85rem;opacity:.7;margin-top:.5rem">Prices are taka a bhori.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
