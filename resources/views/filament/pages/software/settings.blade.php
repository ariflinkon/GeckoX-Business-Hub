<x-filament-panels::page>
    <x-filament::section heading="Connection" icon="heroicon-o-link">
        <dl style="display:grid;grid-template-columns:minmax(9rem,auto) 1fr;gap:.45rem 1.25rem;font-size:.9rem">
            @foreach($connection as $label => $value)<dt style="opacity:.7">{{ $label }}</dt><dd style="overflow-wrap:anywhere">{{ $value }}</dd>@endforeach
        </dl>
    </x-filament::section>
    <x-filament::section heading="Prices" icon="heroicon-o-banknotes" description="What customers pay GeckoX for a package. A tool with its own price list opens it here too.">
        <div style="display:flex;gap:.75rem;flex-wrap:wrap">
            <x-filament::button tag="a" :href="$packages" icon="heroicon-o-credit-card">Change package prices</x-filament::button>
            @if($prices !== null)<x-filament::button tag="a" :href="$prices" target="_blank" color="gray" icon="heroicon-o-arrow-top-right-on-square">Change market prices in the tool</x-filament::button>@endif
        </div>
    </x-filament::section>
    @if($admin !== null)
        <x-filament::section heading="Protected area" icon="heroicon-o-shield-check" description="A customer's own data (only with their consent) and the security log open on the project's own page, which asks for the code from your phone.">
            <x-filament::button tag="a" :href="$admin" target="_blank" icon="heroicon-o-arrow-top-right-on-square">Open the protected area</x-filament::button>
        </x-filament::section>
    @endif
    @if($notices !== null)
        <x-filament::section heading="Notices to users" icon="heroicon-o-megaphone">
            <x-slot name="afterHeader">{{ $this->announceAction }}</x-slot>
            @include('filament.pages.software.tender.style')
            @if($noticeProblem !== null){{ $noticeProblem }}@else
            <div class="gx-tt"><table><thead><tr><th>Title</th><th>Text</th><th>Last day</th><th></th></tr></thead><tbody>
                @forelse($notices as $n)<tr><td>{{ $n['title'] }}</td><td>{{ $n['body'] }}</td><td>{{ $n['ends_at'] === null ? 'Until you end it' : \App\Filament\Resources\Software\Pages\ProjectPage::time($n['ends_at']) }}</td>
                    <td>@if($n['ends_at'] === null || now()->lt($n['ends_at'])){{ ($this->endNoticeAction)(['id' => $n['id'], 'title' => $n['title']]) }}@endif</td></tr>
                @empty<tr><td colspan="4">No notices yet.</td></tr>@endforelse
            </tbody></table></div>
            @endif
        </x-filament::section>
    @endif
    @if($silent !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No settings to show">{{ $silent }}</x-filament::section>
    @elseif($live)
        @if($keys !== [])
        <x-filament::section heading="Provider keys" description="Keys are in the tool's .env file on the server. They are never shown.">
            <div style="display:flex;gap:1.5rem;flex-wrap:wrap">
                @foreach($keys as $name => $key)<span>{{ ucfirst($name) }} <x-filament::badge style="display:inline-flex" :color="$key === 'set' ? 'success' : 'warning'">{{ $key }}</x-filament::badge></span>@endforeach
            </div>
        </x-filament::section>
        @endif
        {{ $this->form }}
    @endif
</x-filament-panels::page>
