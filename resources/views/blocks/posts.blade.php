@php($posts = \App\Models\Post::published()->limit((int) ($d['limit'] ?? 3) ?: 3)->get())
@if($posts->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.section-head :d="$d" :href="route('blog.index')" />
        <div class="mt-12 grid gap-8 md:grid-cols-3">
            @foreach($posts as $post)
                @include('site.partials.post-card', ['post' => $post])
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
