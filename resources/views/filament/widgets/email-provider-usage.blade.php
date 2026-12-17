<x-filament-widgets::widget>
    <x-filament::section heading="E-mail providers" compact>
        <x-slot name="afterHeader">
            <x-filament::link :href="$url" size="sm">Settings</x-filament::link>
        </x-slot>
        @include('filament.mail-provider-usage', ['providers' => $providers])
    </x-filament::section>
</x-filament-widgets::widget>
