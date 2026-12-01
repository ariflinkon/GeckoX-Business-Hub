<x-filament-widgets::widget>
    <div class="gx-hello">
        <div>
            <h2>{{ $this->greeting() }}, {{ \Illuminate\Support\Str::before(auth()->user()?->name ?? '', ' ') ?: 'there' }}</h2>
            <p>{{ now()->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->format('l, j F Y') }} · {{ t(setting('general.site_name')) }}</p>
        </div>
        <div class="gx-hello-actions">
            @foreach($this->actions() as $a)
                <a href="{{ $a['url'] }}" @class(['gx-chip', 'gx-chip-main' => $a['main']]) @if($a['external']) target="_blank" rel="noopener" @endif>
                    <x-filament::icon :icon="$a['icon']" />{{ $a['label'] }}
                </a>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
