@php($pts = collect($d['points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter())
@php($right = ($d['image_side'] ?? 'right') === 'right')
<x-site.section :d="$d">
    <div class="container-x grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
        <div class="{{ $right ? '' : 'lg:order-2' }}">
            <x-site.heading :d="$d" />
            @if($body = t($d['body'] ?? null))<div class="prose-gx mt-6 reveal">{!! $body !!}</div>@endif
            @if($pts->isNotEmpty())
                <ul class="mt-8 grid gap-3 reveal">
                    @foreach($pts as $p)<li class="flex gap-3"><svg class="mt-1 h-5 w-5 shrink-0 text-primary" viewBox="0 0 20 20" fill="currentColor"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg><span>{{ $p }}</span></li>@endforeach
                </ul>
            @endif
            <div class="mt-9 reveal"><x-site.button :label="$d['button_label'] ?? null" :url="$d['button_url'] ?? null" variant="dark" /></div>
        </div>
        <div class="reveal {{ $right ? '' : 'lg:order-1' }}">
            @if(!empty($d['image']))
                <img src="{{ media($d['image']) }}" alt="{{ t($d['heading'] ?? null) }}" loading="lazy" class="w-full rounded-[var(--gx-radius)] border border-line object-cover aspect-[5/4]">
            @else
                <div class="aspect-[5/4] rounded-[var(--gx-radius)] border border-line bg-surface grain"></div>
            @endif
        </div>
    </div>
</x-site.section>
