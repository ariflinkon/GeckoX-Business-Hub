<x-filament-widgets::widget>
    <x-filament::section heading="Quick links">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.75rem">
            @foreach($this->getLinks() as $l)
                <a href="{{ $l['url'] }}" @if($l['external']) target="_blank" rel="noopener" @endif style="display:flex;gap:.75rem;align-items:flex-start;padding:.85rem 1rem;border:1px solid rgb(0 0 0 / .08);border-radius:.5rem" class="hover:bg-gray-50 dark:hover:bg-white/5 dark:!border-white/10">
                    <x-filament::icon :icon="$l['icon']" style="width:1.25rem;height:1.25rem;margin-top:.1rem;flex-shrink:0" class="text-primary-600" />
                    <span>
                        <span style="display:block;font-weight:600;font-size:.9rem">{{ $l['label'] }}</span>
                        <span style="display:block;font-size:.8rem;opacity:.65;margin-top:.15rem">{{ $l['hint'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
