@php($page = \App\Filament\Resources\Software\Pages\PhoneReports::class)
<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="Nothing to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::section heading="Reports" description="Other shops see only the IMEI, the day and that it was reported, and only after a yes here.">
            <div class="gx-tt"><table><thead><tr><th>IMEI</th><th>GD</th><th>Shop</th><th>What they wrote</th><th>State</th><th></th></tr></thead><tbody>
                @forelse($reports as $r)
                    <tr wire:key="report-{{ $r['id'] }}"><td>{{ $r['number'] }}</td><td>{{ $r['gd_no'] }}, {{ $r['gd_on'] }}</td><td>{{ $r['shop'] }}</td><td>{{ $r['note'] ?: '—' }}</td>
                        <td>{{ $page::NAMES[$r['state']] ?? $r['state'] }}@if($r['decided_by'])<br>{{ $r['decided_by'] }}@endif</td>
                        <td><div style="display:flex;gap:.5rem;flex-wrap:wrap">
                            @if($r['copy']){{ ($this->copyAction)(['id' => $r['id']]) }}@else No copy @endif
                            @if($r['state'] === 'waiting' && $r['copy']){{ ($this->approveAction)(['id' => $r['id'], 'number' => $r['number']]) }}@endif
                            @if(in_array($r['state'], ['waiting', 'approved'], true)){{ ($this->refuseAction)(['id' => $r['id'], 'number' => $r['number']]) }}@endif
                        </div></td></tr>
                @empty<tr><td colspan="6">No shop has reported a phone.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
        <x-filament::section heading="Objections" description="Somebody says that a report is wrong.">
            <div class="gx-tt"><table><thead><tr><th>IMEI</th><th>Shop</th><th>What they wrote</th><th>State</th><th></th></tr></thead><tbody>
                @forelse($objections as $o)
                    <tr wire:key="objection-{{ $o['id'] }}"><td>{{ $o['number'] }}</td><td>{{ $o['shop'] }}</td><td>{{ $o['text'] }}</td><td>{{ $page::NAMES[$o['state']] ?? $o['state'] }}</td>
                        <td>@if($o['state'] === 'waiting')<div style="display:flex;gap:.5rem;flex-wrap:wrap">{{ ($this->acceptAction)(['id' => $o['id'], 'number' => $o['number']]) }}{{ ($this->dismissAction)(['id' => $o['id'], 'number' => $o['number']]) }}</div>@endif</td></tr>
                @empty<tr><td colspan="5">No objection.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
