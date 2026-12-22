@php($page = \App\Filament\Resources\CloudProjects\Pages\TenderRules::class)
<x-filament-panels::page>
    @include('filament.pages.cloud-project.tender.style')
    @include('filament.pages.cloud-project.card-style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No rules to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::section heading="Score weights" :description="'How much each part counts, out of 100. Version '.$active['id'].' is in use.'">
            <x-slot name="afterHeader">{{ $this->weightsAction }}</x-slot>
            @include('filament.pages.cloud-project.cards', ['facts' => collect($active['weights'])->map(fn ($n, $key) => [$factors[$key] ?? $key, (string) $n, 'of 100', null, null])->values()->all()])
        </x-filament::section>
        <x-filament::section heading="Work type phrases" description="These words in a title tell the work type. A red phrase rules the type out.">
            <x-slot name="afterHeader">{{ $this->tryTitleAction }} {{ $this->addPhraseAction }}</x-slot>
            @foreach($types as $type)
                <details wire:key="type-{{ $type['code'] }}"><summary style="cursor:pointer;padding:.45rem 0">{{ $type['name_en'] }} ({{ count($type['phrases']) }})</summary>
                    <div class="gx-chips">@foreach($type['phrases'] as $phrase)<span wire:key="phrase-{{ $phrase['id'] }}" @class(['no' => $phrase['negative']])>{{ $phrase['negative'] ? '− ' : '' }}{{ $phrase['phrase'] }}<button type="button" aria-label="Remove {{ $phrase['phrase'] }}" wire:click="mountAction('removePhrase', @js(['id' => $phrase['id'], 'phrase' => $phrase['phrase']]))">×</button></span>@endforeach</div>
                </details>
            @endforeach
        </x-filament::section>
        <x-filament::section heading="District spellings" :description="$unknown === [] ? count($aliases).' spellings are known. Every district was recognised.' : 'Not recognised: '.implode(', ', $unknown)">
            <x-slot name="afterHeader">{{ $this->addAliasAction }}</x-slot>
            <details><summary style="cursor:pointer">Known spellings ({{ count($aliases) }})</summary><div class="gx-chips">@foreach($aliases as $alias)<span style="padding:.35rem .6rem">{{ $alias['alias'] }}</span>@endforeach</div></details>
        </x-filament::section>
        <x-filament::section heading="Tender document templates" description="Which clause holds which requirement.">
            <div class="gx-tt"><table><thead><tr><th>Template</th><th>Version in use</th><th></th></tr></thead><tbody>
                @foreach($templates as $t)@php($which = ['id' => $t['id'], 'code' => $t['code']])<tr><td>{{ $t['code'] }}@isset($names[$t['code']]), {{ $names[$t['code']] }}@endisset</td><td>{{ $t['active_version'] }} of {{ count($t['versions']) }}</td><td class="b">{{ ($this->testTemplateAction)($which) }} {{ ($this->editTemplateAction)($which) }} @if(count($t['versions']) > 1){{ ($this->useTemplateAction)($which) }}@endif</td></tr>@endforeach
            </tbody></table></div>
        </x-filament::section>
        <x-filament::section heading="Versions of the weights and phrases" collapsible>
            <div class="gx-tt"><table><thead><tr><th>#</th><th>When</th><th>Note</th><th></th></tr></thead><tbody>
                @foreach($versions as $v)<tr><td>{{ $v['id'] }}</td><td>{{ $page::time($v['created_at']) }}</td><td>{{ $v['note'] }}</td><td class="b">@if($v['active'])<x-filament::badge color="success">In use</x-filament::badge>@else{{ ($this->restoreAction)(['id' => $v['id']]) }}@endif</td></tr>@endforeach
            </tbody></table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
