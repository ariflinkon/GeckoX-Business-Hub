@extends('layouts.site', ['title' => t($post->seo['title'] ?? null) ?: $post->tr('title'), 'description' => t($post->seo['description'] ?? null) ?: $post->tr('excerpt'), 'ogImage' => $post->cover, 'ogType' => 'article', 'keywords' => $post->seo['keywords'] ?? null])
@section('content')
    <article>
        <header class="grain border-b border-line">
            <div class="container-x max-w-4xl py-14 md:py-20">
                <nav class="mb-6 flex gap-2 text-sm text-muted"><a href="{{ route('blog.index') }}" class="hover:text-ink">{{ __('site.pages.blog') }}</a>@if($post->category)<span>/</span><a href="{{ route('blog.category', $post->category->slug) }}" class="hover:text-ink">{{ $post->category->tr('name') }}</a>@endif</nav>
                <h1 class="font-display text-4xl sm:text-5xl font-semibold tracking-tight leading-[1.08]" style="letter-spacing:-.025em">{{ $post->tr('title') }}</h1>
                @if($post->tr('excerpt'))<p class="mt-5 text-xl text-muted leading-relaxed">{{ $post->tr('excerpt') }}</p>@endif
                <p class="mt-7 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted">
                    @if($post->author)<span class="font-medium text-ink">{{ $post->author->name }}</span>@endif
                    <time datetime="{{ $post->published_at?->toDateString() }}">{{ bn_digits($post->published_at?->translatedFormat('d F Y')) }}</time>
                    <span>{{ __('site.common.min_read', ['count' => bn_digits($post->readingMinutes())]) }}</span>
                </p>
            </div>
        </header>
        @if($post->cover)<div class="container-x max-w-5xl mt-10"><img src="{{ media($post->cover) }}" alt="" class="w-full rounded-[12px]"></div>@endif
        <div class="container-x max-w-3xl py-12 md:py-16"><div class="prose-gx">{!! $post->tr('body') !!}</div>
            @if(!empty($post->tags))<div class="mt-10 flex flex-wrap gap-2">@foreach($post->tags as $tag)<span class="tag">#{{ $tag }}</span>@endforeach</div>@endif
            <div class="mt-10 flex flex-wrap items-center gap-3 border-t border-line pt-6 text-sm">
                <span class="text-muted">{{ __('site.common.share') }}:</span>
                <a class="link-u" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($post->url()) }}">Facebook</a>
                <a class="link-u" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($post->url()) }}">LinkedIn</a>
                <a class="link-u" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($post->tr('title').' '.$post->url()) }}">WhatsApp</a>
            </div>
        </div>
    </article>
    @if($related->isNotEmpty())
        <section class="border-t border-line py-16"><div class="container-x"><h2 class="font-display text-3xl font-semibold">{{ __('site.pages.related') }}</h2><div class="mt-10 grid gap-8 md:grid-cols-3">@foreach($related as $p)@include('site.partials.post-card', ['post' => $p])@endforeach</div></div></section>
    @endif
@endsection
@push('head')
<script type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->tr('title'), 'datePublished' => $post->published_at?->toIso8601String(), 'dateModified' => $post->updated_at?->toIso8601String(), 'image' => media($post->cover), 'author' => ['@type' => 'Person', 'name' => $post->author?->name ?? 'GeckoX'], 'publisher' => ['@type' => 'Organization', 'name' => 'GeckoX']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
