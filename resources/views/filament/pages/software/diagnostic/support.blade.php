{{-- What a centre lets the support see for 24 hours. The tool sends no patient, result or report. --}}
@include('filament.pages.software.tender.style')
<x-filament::section icon="heroicon-o-lifebuoy" :heading="$support['name']" :description="$support['about'] ?? 'Shown because the owner allowed it for 24 hours. Patients, results and reports are not sent.'">
    <x-slot name="afterHeader"><x-filament::button color="gray" size="sm" wire:click="closeLogs">Close</x-filament::button></x-slot>
    @foreach($support['parts'] as $part)
        <details style="padding:.5rem 0;border-top:1px solid var(--gray-200)" @if($loop->first) open @endif><summary style="cursor:pointer">{{ $part['title'] }}</summary>
            <div class="gx-tt"><table><thead><tr>@foreach($part['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
                @forelse($part['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($part['columns']) }}">Nothing.</td></tr>@endforelse
            </tbody></table></div></details>
    @endforeach
</x-filament::section>
