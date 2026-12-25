<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No lists to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::tabs label="Lists">
            @foreach($kinds as $key => $k)<x-filament::tabs.item :active="$key === $now" wire:click="$set('kind', '{{ $key }}')" :badge="$waiting[$key] ?? null" badge-color="warning">{{ $k['name'] }}</x-filament::tabs.item>@endforeach
        </x-filament::tabs>
        <x-filament::section :description="$kinds[$now]['help']">
            <div class="gx-tt"><table><thead><tr><th>List</th><th>Source</th><th>Lines</th><th>Counts from</th><th>Approved by</th><th></th></tr></thead><tbody>
                @forelse($items as $l)
                    @php($args = ['id' => $l['id'], 'name' => $l['name'], 'expert' => $kinds[$now]['expert']])
                    <tr wire:key="list-{{ $l['id'] }}"><td>{{ $l['name'] }}<br><span style="opacity:.65">Version {{ $l['version'] }}@if($l['batches'] > 0), {{ $l['batches'] }} running {{ $l['batches'] === 1 ? 'batch' : 'batches' }}@endif</span>
                            @foreach($l['about'] as $what => $about)<br><span style="opacity:.65">{{ $what === 'words' ? '' : ucfirst($what).': ' }}{{ is_array($about) ? implode(', ', $about) : $about }}</span>@endforeach</td>
                        <td style="overflow-wrap:anywhere;max-width:22rem">{{ $l['source'] }}</td><td>{{ $l['lines'] ?: '' }}</td><td>{{ \Illuminate\Support\Carbon::parse($l['starts_on'])->format('d M Y') }}</td>
                        <td>@if($l['approved_at'] !== null){{ $l['approved_by'] }}@elseif($l['withdrawn'])<x-filament::badge color="gray">Withdrawn</x-filament::badge>@else<x-filament::badge color="warning">Waits</x-filament::badge>@endif</td>
                        <td><div style="display:flex;gap:.4rem;flex-wrap:wrap;justify-content:flex-end">
                            @if($l['lines'] > 0){{ ($this->lookAction)($args) }}@endif
                            @if($l['approved_at'] === null && ! $l['withdrawn']){{ ($this->approveAction)($args) }}@endif
                            @if($l['approved_at'] !== null){{ ($this->withdrawAction)($args) }}@endif
                            <x-filament::button color="gray" size="sm" wire:click="mountAction('write', {{ \Illuminate\Support\Js::from(['kind' => $now, 'code' => $l['code'], 'name' => $l['name']]) }})">New version</x-filament::button>
                        </div></td></tr>
                @empty<tr><td colspan="6">Nothing here yet. {{ $readers }} write these numbers themselves until there is a list.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
