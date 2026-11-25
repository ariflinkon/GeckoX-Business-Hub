@php($posts = \App\Models\Post::published()->limit((int) ($d['limit'] ?? 3) ?: 3)->get())
@if($posts->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <x-site.heading :d="$d" />
            <a href="{{ route('blog.index') }}" class="btn btn-ghost btn-sm reveal">{{ __('site.common.view_all') }} →</a>
        </div>
        <div class="mt-12 grid gap-8 md:grid-cols-3">
            @foreach($posts as $post)
                @include('site.partials.post-card', ['post' => $post])
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
