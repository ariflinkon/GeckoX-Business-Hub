@php($page = \App\Filament\Resources\Software\Pages\CountryRules::class)
<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No rules to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::section heading="In force today">
            <x-slot name="afterHeader">{{ $this->addRuleAction }}</x-slot>
            <div class="gx-tt"><table><tbody>
                @foreach($now as $key => $value)<tr><td>{{ $page::NAMES[$key] ?? $key }}</td><td>{{ $page::say($key, $value) }}</td><td>{{ $value['version'] ? 'Rule '.$value['version'] : 'The start value, no rule written yet' }}</td></tr>@endforeach
            </tbody></table></div>
        </x-filament::section>
        <x-filament::section heading="All rules" description="Newest first. None can be changed or removed.">
            <div class="gx-tt"><table><thead><tr><th>About</th><th>Rule</th><th>From</th><th>What centres read</th><th>Source</th></tr></thead><tbody>
                @forelse($rules as $rule)<tr wire:key="rule-{{ $rule['id'] }}"><td>{{ $page::NAMES[$rule['key']] ?? $rule['key'] }}</td><td>{{ $page::say($rule['key'], $rule['value']) }}</td>
                    <td>{{ $rule['starts_on'] }} @if($rule['starts_on'] > today('Asia/Dhaka')->format('Y-m-d'))<x-filament::badge color="warning" style="display:inline-flex">Announced</x-filament::badge>@endif</td><td>{{ $rule['note'] }}</td><td>{{ $rule['source'] }}</td></tr>
                @empty<tr><td colspan="5">No rule written yet.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
