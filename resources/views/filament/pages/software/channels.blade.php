<x-filament-panels::page>
    @if($silent !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="Nothing to show">{{ $silent }}</x-filament::section>
    @else
        {{ $this->form }}
    @endif
</x-filament-panels::page>
