@extends('layouts.site', ['title' => $category ? $category->tr('name') : __('site.pages.blog'), 'description' => $category ? null : (t(setting('seo.index_descriptions.blog')) ?: null)])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.blog'), 'heading' => $category ? $category->tr('name') : t(['en' => 'Notes from the team', 'bn' => 'টিমের লেখা']), 'intro' => __('site.pages.blog_intro')])
    <section class="py-14 md:py-20">
        <div class="container-x">
            @if($categories->isNotEmpty())
                <nav class="gx-tabs mb-12">
                    <a href="{{ route('blog.index') }}" @if(!$category) aria-current="page" @endif>{{ __('site.common.all') }}</a>
                    @foreach($categories as $c)<a href="{{ route('blog.category', $c->slug) }}" @if($category?->id === $c->id) aria-current="page" @endif>{{ $c->tr('name') }}</a>@endforeach
                </nav>
            @endif
            @if($posts->isEmpty())
                <p class="border-t border-line py-10 text-muted">{{ __('site.common.no_items') }}</p>
            @else
                <div class="grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">@foreach($posts as $post)@include('site.partials.post-card', ['post' => $post])@endforeach</div>
                <div class="mt-12">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>
@endsection
