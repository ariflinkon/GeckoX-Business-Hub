@php($items = collect($d['items'] ?? []))
@php($cols = (int) ($d['columns'] ?? 3))
@php($dark = in_array($d['background'] ?? '', ['dark', 'primary']))
<x-site.section :d="$d" class="relative isolate overflow-hidden">
    @if($dark)<div aria-hidden="true" class="tech-grid fade-top pointer-events-none absolute inset-0 -z-10 opacity-70"></div>@endif
    <div class="container-x">
        @if(($d['align'] ?? 'left') === 'center')<x-site.heading :d="$d" align="center" />@else<x-site.section-head :d="$d" />@endif
        <div class="mt-12 grid gap-px overflow-hidden rounded-2xl border {{ $dark ? 'border-white/10 bg-white/10' : 'border-line bg-line' }} sm:grid-cols-2 {{ $cols === 4 ? 'lg:grid-cols-4' : ($cols === 2 ? '' : 'lg:grid-cols-3') }}">
            @foreach($items as $i => $it)
                <div class="reveal group relative p-7 md:p-8 {{ $dark ? 'bg-dark' : 'bg-surface' }}" style="--d:{{ ($i % $cols) * 70 }}ms">
                    <span aria-hidden="true" class="absolute inset-x-0 top-0 h-px origin-left scale-x-0 bg-accent transition duration-500 group-hover:scale-x-100"></span>
                    <div class="flex items-center justify-between">
                        <span class="grid h-11 w-11 place-items-center rounded-xl {{ $dark ? 'border border-accent/25 bg-accent/10 text-accent' : 'bg-dark text-accent' }}"><x-site.icon :name="$it['icon'] ?? null" class="h-5 w-5" /></span>
                        <span class="font-mono text-[12px] {{ $dark ? 'text-paper/30' : 'text-muted' }}">{{ bn_digits(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) }}</span>
                    </div>
                    <h3 class="mt-7 font-display text-[1.15rem] font-semibold leading-snug">{{ t($it['title'] ?? null) }}</h3>
                    <p class="mt-2 text-[15px] leading-relaxed {{ $dark ? 'text-paper/60' : 'text-muted' }}">{{ t($it['text'] ?? null) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
