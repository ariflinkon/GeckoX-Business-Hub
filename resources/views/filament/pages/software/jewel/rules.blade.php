@php($page = \App\Filament\Resources\Software\Pages\GoldRules::class)
<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No rules to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::section heading="Rules of the trade" description="The newest rule that has started counts. A shop can set its own beside it. A rule from the press says “check this” to shops until you confirm it against the original notice.">
            <x-slot name="afterHeader">{{ $this->addRuleAction }}</x-slot>
            <div class="gx-tt"><table><thead><tr><th>Rule</th><th>Metal</th><th>Value</th><th>From</th><th>Source</th><th></th></tr></thead><tbody>
                @foreach($rules as $rule)@php($which = ['id' => $rule['id'], 'name' => $rule['name'].', '.$page::value($rule)])<tr wire:key="rule-{{ $rule['id'] }}">
                    <td>{{ $rule['name'] }}</td><td>{{ ucfirst($rule['metal']) }}</td><td>{{ $page::value($rule) }}</td><td>{{ $page::time($rule['from']) }}</td><td>{{ $rule['source'] }}</td>
                    <td class="b">@if($rule['confirmed'])<x-filament::badge color="success">Confirmed</x-filament::badge>@else{{ ($this->confirmRuleAction)($which) }}@endif {{ ($this->removeRuleAction)($which) }}</td></tr>@endforeach
            </tbody></table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
