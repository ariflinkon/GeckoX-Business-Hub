<x-filament-widgets::widget>
    <x-filament::section heading="Quick links">
        <div class="gx-links">
            @foreach($this->getLinks() as $l)
                <a href="{{ $l['url'] }}" class="gx-tone-{{ $l['tone'] }}" @if($l['external']) target="_blank" rel="noopener" @endif>
                    <span class="gx-tile"><x-filament::icon :icon="$l['icon']" /></span>
                    <span><b>{{ $l['label'] }}</b><small>{{ $l['hint'] }}</small></span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
