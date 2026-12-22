<x-filament-panels::page>
    <x-filament::section heading="Connection" icon="heroicon-o-link">
        <dl style="display:grid;grid-template-columns:minmax(9rem,auto) 1fr;gap:.45rem 1.25rem;font-size:.9rem">
            @foreach($connection as $label => $value)<dt style="opacity:.7">{{ $label }}</dt><dd style="overflow-wrap:anywhere">{{ $value }}</dd>@endforeach
        </dl>
    </x-filament::section>
    @if($admin !== null)
        <x-filament::section heading="Data and rules" icon="heroicon-o-clipboard-document-list" description="This project keeps its own data and rules. They open in a new tab, already signed in.">
            <x-filament::button tag="a" :href="$admin" target="_blank" icon="heroicon-o-arrow-top-right-on-square">Open data and rules</x-filament::button>
        </x-filament::section>
    @endif
    @if($silent !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No settings to show">{{ $silent }}</x-filament::section>
    @elseif($live)
        <x-filament::section heading="Provider keys" description="Keys are in the tool's .env file on the server. They are never shown.">
            <div style="display:flex;gap:1.5rem;flex-wrap:wrap">
                @foreach($keys as $name => $key)<span>{{ ucfirst($name) }} <x-filament::badge style="display:inline-flex" :color="$key === 'set' ? 'success' : 'warning'">{{ $key }}</x-filament::badge></span>@endforeach
            </div>
        </x-filament::section>
        {{ $this->form }}
    @endif
</x-filament-panels::page>
