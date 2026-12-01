{{-- Screenshots: a row that scrolls sideways on phones, two columns on wide screens; the first one large. --}}
@php($images = collect($d['images'] ?? [])->filter(fn ($i) => !empty($i['image']))->values())
@if($images->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-12 -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0">
            @foreach($images as $img)
                <figure class="reveal w-[85%] shrink-0 snap-start md:w-auto {{ $loop->first && $images->count() % 2 === 1 ? 'md:col-span-2' : '' }}" style="--d:{{ ($loop->index % 2) * 80 }}ms">
                    <div class="overflow-hidden rounded-[22px] bg-surface p-1.5 sm:p-2">
                        <img src="{{ media($img['image']) }}" alt="{{ t($img['caption'] ?? null) ?: ($product?->tr('name') ?? '') }}" loading="lazy" decoding="async" class="w-full rounded-[16px]">
                    </div>
                    @if($c = t($img['caption'] ?? null))<figcaption class="mt-3 text-sm text-muted">{{ $c }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
