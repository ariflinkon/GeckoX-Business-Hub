{{-- Feature list: open columns (icon, title, text) divided by thin rules, no boxes. --}}
@php($items = collect($d['items'] ?? []))
@php($cols = (int) ($d['columns'] ?? 3))
@php($dark = in_array($d['background'] ?? '', ['dark', 'primary']))
<x-site.section :d="$d">
    <div class="container-x">
        @if(($d['align'] ?? 'left') === 'center')<x-site.heading :d="$d" align="center" />@else<x-site.section-head :d="$d" />@endif
        <div class="mt-14 grid gap-x-12 gap-y-12 sm:grid-cols-2 {{ $cols === 4 ? 'lg:grid-cols-4' : ($cols === 2 ? '' : 'lg:grid-cols-3') }}">
            @foreach($items as $i => $it)
                <div class="reveal border-t pt-7 {{ $dark ? 'border-white/15' : 'border-ink/15' }}" style="--d:{{ ($i % $cols) * 70 }}ms">
                    <x-site.icon :name="$it['icon'] ?? null" class="h-7 w-7 {{ $dark ? 'text-accent' : 'text-primary' }}" />
                    <h3 class="mt-5 font-display text-[1.2rem] font-semibold leading-snug">{{ t($it['title'] ?? null) }}</h3>
                    <p class="mt-2 text-[15.5px] leading-relaxed {{ $dark ? 'text-paper/65' : 'text-muted' }}">{{ t($it['text'] ?? null) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
