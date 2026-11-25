@extends('layouts.site', ['title' => $category ? $category->tr('name') : __('site.pages.blog')])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.blog'), 'heading' => $category ? $category->tr('name') : t(['en' => 'Notes from the team', 'bn' => 'টিমের লেখা']), 'intro' => __('site.pages.blog_intro')])
    <section class="py-14 md:py-20">
        <div class="container-x">
            @if($categories->isNotEmpty())
                <div class="mb-10 flex flex-wrap gap-2">
                    <a href="{{ route('blog.index') }}" class="rounded-[calc(var(--gx-radius)*.75)] border px-4 py-2 text-sm font-medium {{ !$category ? 'bg-ink text-paper border-ink' : 'border-line hover:border-ink' }}">{{ __('site.common.all') }}</a>
                    @foreach($categories as $c)<a href="{{ route('blog.category', $c->slug) }}" class="rounded-[calc(var(--gx-radius)*.75)] border px-4 py-2 text-sm font-medium {{ $category?->id === $c->id ? 'bg-ink text-paper border-ink' : 'border-line hover:border-ink' }}">{{ $c->tr('name') }}</a>@endforeach
                </div>
            @endif
            @if($posts->isEmpty())
                <p class="card p-8 text-muted">{{ __('site.common.no_items') }}</p>
            @else
                <div class="grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">@foreach($posts as $post)@include('site.partials.post-card', ['post' => $post])@endforeach</div>
                <div class="mt-12">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>
@endsection
