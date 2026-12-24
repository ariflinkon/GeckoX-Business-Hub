<x-filament-panels::page>
    @if(isset($support['parts']))
        @include('filament.pages.software.diagnostic.support')
    @elseif($support !== null)
        <x-filament::section icon="heroicon-o-lifebuoy" :heading="'Last logs of '.$support['name']" description="Shown because this customer lets support look.">
            <x-slot name="afterHeader"><x-filament::button color="gray" size="sm" wire:click="closeLogs">Close</x-filament::button></x-slot>
            @forelse($support['items'] as $log)
                <details style="padding:.5rem 0;border-top:1px solid var(--gray-200)">
                    <summary style="cursor:pointer">{{ $log['title'] }} ({{ $log['status'] }}@if($log['problem']), {{ $log['problem'] }}@endif)</summary>
                    <div style="padding:.5rem 0 .5rem 1rem;white-space:pre-line">{{ $log['summary'] ?? 'No summary yet' }}@if($log['note'])

Note: {{ $log['note'] }}@endif @foreach($log['heard'] as $n => $heard)

Recording {{ $n + 1 }}: {{ $heard }}@endforeach</div>
                </details>
            @empty
                No logs yet.
            @endforelse
        </x-filament::section>
    @endif
    {{ $this->table }}
</x-filament-panels::page>
