<x-filament-panels::page>
    @if($silent !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No settings to show">{{ $silent }}</x-filament::section>
    @else
        <x-filament::section heading="Provider keys" description="Keys are in the tool's .env file on the server. They are never shown.">
            <div style="display:flex;gap:1.5rem;flex-wrap:wrap">
                @foreach($keys as $name => $key)<span>{{ ucfirst($name) }} <x-filament::badge style="display:inline-flex" :color="$key === 'set' ? 'success' : 'warning'">{{ $key }}</x-filament::badge></span>@endforeach
            </div>
        </x-filament::section>
        {{ $this->form }}
    @endif
</x-filament-panels::page>
