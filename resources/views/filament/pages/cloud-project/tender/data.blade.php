@php($page = \App\Filament\Resources\CloudProjects\Pages\TenderData::class)
<x-filament-panels::page>
    @include('filament.pages.cloud-project.tender.style')
    @include('filament.pages.cloud-project.card-style')
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="Nothing to show">{{ $problem }}</x-filament::section>
    @else
        @include('filament.pages.cloud-project.cards', ['facts' => $facts])
        <x-filament::section heading="Pages that could not be read" description="Reading again uses the stored page. It sends nothing to the portal.">
            <div class="gx-tt"><table><thead><tr><th>When</th><th>Page</th><th>Reason</th><th></th></tr></thead><tbody>
                @forelse($failures as $f)<tr><td>{{ $page::time($f['created_at']) }}</td><td>{{ $f['kind'] }} {{ $f['ref'] }}</td><td>{{ $f['reason'] }}</td><td class="b">{{ ($this->retryAction)(['id' => $f['id'], 'ref' => $f['ref']]) }} {{ ($this->dismissAction)(['id' => $f['id'], 'ref' => $f['ref']]) }}</td></tr>
                @empty<tr><td colspan="4">None.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
        <x-filament::section heading="Work type not recognised" description="Add a phrase in Matching rules, and these are matched again." collapsible>
            <div class="gx-tt"><table><thead><tr><th>Tender ID</th><th>Title</th></tr></thead><tbody>
                @forelse($unclassified as $t)<tr><td>{{ $t['external_id'] }}</td><td>{{ $t['title'] }}</td></tr>@empty<tr><td colspan="2">None.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
        <x-filament::section heading="Uncertain estimates" :description="collect($estimates)->map(fn ($n, $key) => ($page::CONFIDENCE[$key] ?? $key).': '.number_format($n))->implode(' · ')" collapsible>
            <div class="gx-tt"><table><thead><tr><th>Tender ID</th><th>Title</th><th>Estimate</th><th>Listed in the plan</th><th>Security</th><th>Matched with</th></tr></thead><tbody>
                @forelse($uncertain as $t)<tr><td>{{ $t['external_id'] }}</td><td>{{ $t['title'] }}@if($t['package_no']) ({{ $t['package_no'] }})@endif</td><td>{{ $t['estimate']['amount'] === null ? '' : '৳'.number_format((float) $t['estimate']['amount']) }} {{ $page::CONFIDENCE[$t['estimate']['confidence']] ?? $t['estimate']['confidence'] }}</td><td>{{ $t['estimate']['listed_cost'] ?? '—' }}</td><td>{{ $t['security_amount'] === null ? '—' : '৳'.number_format((float) $t['security_amount']) }}</td><td>{{ $t['package'] === null ? '—' : $t['package']['package_no'].': '.$t['package']['description'] }}</td></tr>
                @empty<tr><td colspan="6">None.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
        <x-filament::section heading="Past runs" collapsible>
            <div class="gx-tt"><table><thead><tr><th>When</th><th>What</th><th>State</th><th>Pages</th><th>Found</th><th>Failed</th><th>Note</th></tr></thead><tbody>
                @forelse($runs as $r)<tr><td>{{ $page::time($r['created_at']) }}</td><td>{{ $page::RUNS[$r['kind']] ?? $r['kind'] }}</td><td>{{ ucfirst($r['status']) }}</td><td>{{ number_format($r['pages']) }}</td><td>{{ number_format($r['found']) }}</td><td>{{ number_format($r['failed']) }}</td><td>{{ $r['note'] }}</td></tr>
                @empty<tr><td colspan="7">No runs yet.</td></tr>@endforelse
            </tbody></table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
