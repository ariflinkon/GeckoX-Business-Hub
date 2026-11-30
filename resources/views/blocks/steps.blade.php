@php($items = collect($d['items'] ?? []))
<x-site.section :d="$d">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.5fr]">
        <div class="lg:sticky lg:top-28 lg:self-start">
            <x-site.heading :d="$d" />
            @if(!empty($d['button_label']))<div class="mt-8 reveal"><x-site.button :label="$d['button_label']" :url="$d['button_url'] ?? '/contact'" variant="dark" /></div>@endif
        </div>
        <ol class="relative">
            @foreach($items as $i => $it)
                <li class="reveal relative grid grid-cols-[56px_1fr] gap-5 pb-10 last:pb-0">
                    @if(!$loop->last)<span class="absolute left-[27px] top-14 bottom-0 w-px {{ ($d['background'] ?? '') === 'dark' ? 'bg-white/15' : 'bg-line' }}"></span>@endif
                    <span class="grid h-14 w-14 place-items-center rounded-[calc(var(--gx-radius)*.75)] border {{ ($d['background'] ?? '') === 'dark' ? 'border-white/20' : 'border-line bg-surface' }} font-mono text-sm">{{ bn_digits(str_pad($i + 1, 2, '0', STR_PAD_LEFT)) }}</span>
                    <div class="pt-3">
                        <h3 class="font-display text-xl md:text-2xl font-semibold">{{ t($it['title'] ?? null) }}</h3>
                        <p class="mt-2 leading-relaxed opacity-70">{{ t($it['text'] ?? null) }}</p>
                        @if($meta = t($it['meta'] ?? null))<p class="mt-3 inline-block rounded-[3px] border border-line px-2.5 py-1 font-mono text-[11.5px] font-medium text-muted">{{ $meta }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-site.section>
