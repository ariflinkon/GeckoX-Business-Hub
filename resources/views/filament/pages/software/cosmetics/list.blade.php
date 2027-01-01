@php($page = \App\Filament\Resources\Software\Pages\CosmeticsList::class)
<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="Nothing to show">{{ $problem }}</x-filament::section>
    @else
        @if($proposals !== [])
            <x-filament::section heading="Names that shops added" description="They come without a price, a stock or the name of the shop. A yes puts the name into the list of everybody.">
                <div class="gx-tt"><table><thead><tr><th>Name</th><th>Brand</th><th>Kind</th><th>Shops</th><th></th></tr></thead><tbody>
                    @foreach($proposals as $p)
                        @php($args = ['id' => $p['id'], 'name_bn' => $p['name_bn'], 'name_en' => $p['name_en'] ?? $p['name_bn'], 'grp' => $p['grp']])
                        <tr wire:key="proposal-{{ $p['id'] }}"><td>{{ $p['name_bn'] }}@if($p['name_en'] && $p['name_en'] !== $p['name_bn'])<br><span style="opacity:.65">{{ $p['name_en'] }}</span>@endif</td><td>{{ $p['brand'] ?? '—' }}</td><td>{{ $page::GROUPS[$p['grp']] ?? $p['grp'] ?? '—' }}</td><td>{{ $p['times'] }}</td>
                            <td><div class="b">{{ ($this->acceptAction)($args) }}{{ ($this->declineAction)($args) }}</div></td></tr>
                    @endforeach
                </tbody></table></div>
            </x-filament::section>
        @endif

        <x-filament::tabs label="Lists">
            @foreach($page::TYPES as $key => $label)<x-filament::tabs.item :active="$key === $type" wire:click="choose('{{ $key }}')">{{ $label }}</x-filament::tabs.item>@endforeach
        </x-filament::tabs>
        <x-filament::section :description="$type === 'warn' ? 'Only published notices. Compare the name, the maker and the lot with the notice itself.' : 'Kind, brand, name and size. No price, no barcode and no picture: each shop writes its own.'">
            <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem">
                <x-filament::input.wrapper style="flex:1 1 16rem"><x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="Bangla, English, brand or another name" aria-label="Search" /></x-filament::input.wrapper>
                @if($type === 'product')<x-filament::input.wrapper><x-filament::input.select wire:model.live="group" aria-label="Kind"><option value="">All kinds</option>@foreach($page::GROUPS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper>@endif
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="show" aria-label="Show"><option value="all">All</option><option value="hidden">Hidden</option></x-filament::input.select></x-filament::input.wrapper>
            </div>
            <div class="gx-tt"><table><thead><tr><th>Name</th>@if($type === 'warn')<th>Notice</th><th>Lots</th>@else<th>Brand</th><th>Kind</th><th>Sizes</th>@endif<th>State</th><th></th></tr></thead><tbody>
                @forelse($items as $i)
                    <tr wire:key="item-{{ md5($i['key']) }}"><td>{{ $i['name_bn'] }}<br><span style="opacity:.65">{{ $i['name_en'] }}@if($i['aka']), {{ $i['aka'] }}@endif</span></td>
                        @if($type === 'warn')<td>{{ $i['level'] === 'banned' ? 'Banned' : 'Warned' }}, {{ $i['agency'] }}, <a href="{{ $i['link'] }}" target="_blank" rel="noopener noreferrer" style="text-decoration:underline">{{ $i['on'] }}</a></td><td>{{ $i['lots'] ?: 'All' }}</td>
                        @else<td>{{ $i['brand'] ?? '—' }}</td><td>{{ $page::GROUPS[$i['grp']] ?? $i['grp'] }}</td><td>{{ $i['sizes'] ?: '—' }}</td>@endif
                        <td>{{ $i['merged_into'] ? 'Merged' : ($i['hidden'] ? 'Hidden' : 'Shown') }}@if($i['edited'])<br><span style="opacity:.65">Changed here</span>@endif</td>
                        <td><div class="b"><x-filament::button color="gray" size="sm" wire:click="mountAction('write', {{ \Illuminate\Support\Js::from(['item' => array_diff_key($i, ['edited' => 1, 'merged_into' => 1])]) }})">Change</x-filament::button>@if(! $i['hidden']){{ ($this->mergeAction)(['key' => $i['key'], 'name' => $i['name_en']]) }}@endif</div></td></tr>
                @empty<tr><td colspan="6">Nothing found.</td></tr>@endforelse
            </tbody></table></div>
            <div style="display:flex;gap:.6rem;align-items:center;justify-content:flex-end;margin-top:1rem">
                <span>{{ number_format($total) }} items, page {{ $sheet }} of {{ $sheets }}</span>
                <x-filament::button color="gray" size="sm" wire:click="turn(-1)" :disabled="$sheet <= 1">Back</x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="turn(1)" :disabled="$sheet >= $sheets">Next</x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
