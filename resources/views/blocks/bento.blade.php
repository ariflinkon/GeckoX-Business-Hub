{{-- Bento grid: each tile says what we do and shows it working, drawn in code (no stock images).
     Text, links, sizes and which preview each tile shows are set in Admin → Pages. --}}
@php
    $items = collect($d['items'] ?? [])->filter(fn ($i) => t($i['title'] ?? null));
    $span = fn ($s) => match ((int) $s) { 4 => 'lg:col-span-4', 5 => 'lg:col-span-5', 6 => 'lg:col-span-6', 7 => 'lg:col-span-7', 8 => 'lg:col-span-8', 12 => 'lg:col-span-12', default => 'lg:col-span-6' };
    $visuals = ['ads', 'web', 'code', 'flow', 'products', 'seo'];
    $d['background'] = $d['background'] ?? 'dark';
    $dark = $d['background'] === 'dark';
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d" class="relative isolate overflow-hidden">
    @if($dark)<div aria-hidden="true" class="tech-grid fade-bottom pointer-events-none absolute inset-0 -z-10 opacity-60"></div>@endif
    <div class="container-x">
        <x-site.section-head :d="$d" />
        <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
            @foreach($items as $i => $it)
                @php($visual = in_array($it['visual'] ?? null, $visuals, true) ? $it['visual'] : null)
                @php($tag = !empty($it['url']) ? 'a' : 'div')
                <{{ $tag }} @if(!empty($it['url'])) href="{{ url($it['url']) }}" @endif class="tile reveal group text-paper {{ $span($it['span'] ?? 6) }} {{ (int) ($it['span'] ?? 6) >= 7 ? 'sm:col-span-2' : '' }}" style="--d:{{ ($i % 3) * 70 }}ms">
                    <div class="relative z-10 p-6 sm:p-7">
                        <div class="flex items-center justify-between gap-3">
                            <p class="mono-label text-accent">{{ bn_digits(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) }} / {{ t($it['label'] ?? null) }}</p>
                            @if($tag === 'a')<span class="grid h-8 w-8 place-items-center rounded-full border border-white/12 text-paper/60 transition group-hover:border-accent group-hover:bg-accent group-hover:text-dark" aria-hidden="true">→</span>@endif
                        </div>
                        <h3 class="mt-5 max-w-md font-display text-[1.45rem] font-semibold leading-tight tracking-tight sm:text-[1.6rem]" style="letter-spacing:-.02em">{{ t($it['title'] ?? null) }}</h3>
                        @if($text = t($it['text'] ?? null))<p class="mt-2.5 max-w-md text-[15px] leading-relaxed text-paper/60">{{ $text }}</p>@endif
                    </div>
                    @if($visual)
                        <div class="tile-visual relative mt-auto px-6 pb-6 sm:px-7 sm:pb-7" aria-hidden="true">
                            @include('blocks.partials.bento.'.$visual)
                        </div>
                    @endif
                </{{ $tag }}>
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
