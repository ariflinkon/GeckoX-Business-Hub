@extends('layouts.site', ['title' => __('site.pages.work'), 'description' => (t(setting('seo.index_descriptions.work')) ?: null)])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.work'), 'heading' => t(['en' => 'Selected work', 'bn' => 'বাছাই করা কাজ']), 'intro' => __('site.pages.work_intro')])
    <section class="py-14 md:py-20">
        <div class="container-x">
            <nav class="gx-tabs mb-12">
                @foreach(['' => __('site.common.all'), 'studio' => division_name('studio'), 'technology' => division_name('technology')] as $k => $label)
                    <a href="{{ route('work.index', $k ? ['division' => $k] : []) }}" @if(($division ?? '') === $k) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @if($projects->isEmpty())
                <p class="border-t border-line py-10 text-muted">{{ __('site.common.no_items') }}</p>
            @else
                <div class="grid gap-x-6 gap-y-14 md:grid-cols-2">
                    @foreach($projects as $p)@include('site.partials.project-card', ['p' => $p, 'toneIndex' => $loop->index])@endforeach
                </div>
            @endif
        </div>
    </section>
    {{-- No closing banner: the footer opens with the call to action. --}}
@endsection
