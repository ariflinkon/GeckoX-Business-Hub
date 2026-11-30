@php($items = collect($d['items'] ?? []))
@php($cols = (int) ($d['columns'] ?? 3))
@php($dark = in_array($d['background'] ?? '', ['dark', 'primary']))
<x-site.section :d="$d">
    <div class="container-x">
        @if(($d['align'] ?? 'left') === 'center')<x-site.heading :d="$d" align="center" />@else<x-site.section-head :d="$d" />@endif
        <div class="mt-12 grid gap-px overflow-hidden rounded-[var(--gx-radius)] border {{ $dark ? 'border-white/10 bg-white/10' : 'border-line bg-line' }} sm:grid-cols-2 {{ $cols === 4 ? 'lg:grid-cols-4' : ($cols === 2 ? '' : 'lg:grid-cols-3') }}">
            @foreach($items as $it)
                <div class="reveal p-7 md:p-8 {{ $dark ? 'bg-dark' : 'bg-surface' }}">
                    <x-site.icon :name="$it['icon'] ?? null" class="h-6 w-6 {{ $dark ? 'text-accent' : 'text-primary' }}" />
                    <h3 class="mt-6 font-display text-lg font-semibold">{{ t($it['title'] ?? null) }}</h3>
                    <p class="mt-2 text-[15px] leading-relaxed opacity-70">{{ t($it['text'] ?? null) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
