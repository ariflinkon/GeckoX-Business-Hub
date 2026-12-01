@extends('layouts.site', ['title' => __('site.pages.careers'), 'description' => (t(setting('seo.index_descriptions.careers')) ?: null)])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.careers'), 'heading' => t(['en' => 'Build things people pay for.', 'bn' => 'এমন কিছু বানান যার জন্য মানুষ টাকা দেয়।']), 'intro' => __('site.pages.careers_intro')])
    <section class="py-14 md:py-20"><div class="container-x">@include('site.partials.job-list', ['jobs' => $jobs])</div></section>
@endsection
