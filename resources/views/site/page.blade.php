@extends('layouts.site', [
    'title' => $page->is_home ? '' : (t($page->seo['title'] ?? null) ?: $page->tr('title')),
    'description' => t($page->seo['description'] ?? null) ?: null,
    'ogImage' => $page->seo['og_image'] ?? null,
    'noindex' => !empty($page->seo['noindex']),
    'layout' => $page->layout,
    'customHead' => $page->custom_head,
    'customCss' => $page->custom_css,
    'trackEvents' => $trackEvents ?? [],
    'keywords' => $page->seo['keywords'] ?? null,
])
@section('content')
    @forelse($page->blocks ?? [] as $i => $block)
        @includeIf('blocks.'.$block['type'], ['d' => $block['data'] ?? [], 'i' => $i, 'offer' => $offers[$i] ?? null])
    @empty
        @include('site.partials.page-head', ['heading' => $page->tr('title')])
    @endforelse
@endsection
