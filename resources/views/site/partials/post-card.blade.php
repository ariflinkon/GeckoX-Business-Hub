<a href="{{ $post->url() }}" class="reveal group block">
    <div class="aspect-[16/10] overflow-hidden rounded-[10px] bg-surface">
        @if($post->cover)<img src="{{ media($post->cover) }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">@else
            {{-- No cover yet: a typeset card instead of an empty box. --}}
            <div class="band-pine flex h-full flex-col justify-between p-6 transition duration-500 group-hover:brightness-110">
                <span class="text-[13px] font-semibold text-muted">{{ t(setting('general.site_name')) }}</span>
                <span class="font-display text-[2rem] font-semibold leading-none tracking-tight text-spark">{{ $post->category?->tr('name') ?: __('site.pages.blog') }}</span>
            </div>
        @endif
    </div>
    <p class="mt-4 flex items-center gap-2 text-sm text-muted">
        @if($post->category)<span class="font-medium text-ink">{{ $post->category->tr('name') }}</span> ·@endif
        <time datetime="{{ $post->published_at?->toDateString() }}">{{ bn_digits($post->published_at?->translatedFormat('d M Y')) }}</time>
    </p>
    <h3 class="mt-2 font-display text-xl font-semibold leading-snug text-ink decoration-1 underline-offset-4 group-hover:underline">{{ $post->tr('title') }}</h3>
    <p class="mt-2 text-[15px] text-muted line-clamp-2">{{ $post->tr('excerpt') }}</p>
</a>
