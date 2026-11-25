<a href="{{ $post->url() }}" class="reveal group block">
    <div class="aspect-[16/10] overflow-hidden rounded-[var(--gx-radius)] border border-line bg-surface">
        @if($post->cover)<img src="{{ media($post->cover) }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">@else<div class="grain h-full"></div>@endif
    </div>
    <p class="mt-4 flex items-center gap-2 text-sm text-muted">
        @if($post->category)<span class="font-medium text-ink">{{ $post->category->tr('name') }}</span> ·@endif
        <time datetime="{{ $post->published_at?->toDateString() }}">{{ bn_digits($post->published_at?->translatedFormat('d M Y')) }}</time>
    </p>
    <h3 class="mt-2 font-display text-xl font-semibold leading-snug group-hover:underline decoration-1 underline-offset-4">{{ $post->tr('title') }}</h3>
    <p class="mt-2 text-[15px] text-muted line-clamp-2">{{ $post->tr('excerpt') }}</p>
</a>
