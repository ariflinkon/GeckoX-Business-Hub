@extends('layouts.site', ['title' => __('site.pages.work')])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.work'), 'heading' => t(['en' => 'Selected work', 'bn' => 'বাছাই করা কাজ']), 'intro' => __('site.pages.work_intro')])
    <section class="py-14 md:py-20">
        <div class="container-x">
            <div class="mb-10 flex flex-wrap gap-2">
                @foreach(['' => __('site.common.all'), 'studio' => division_name('studio'), 'technology' => division_name('technology')] as $k => $label)
                    <a href="{{ route('work.index', $k ? ['division' => $k] : []) }}" class="rounded-[calc(var(--gx-radius)*.75)] border px-4 py-2 text-sm font-medium {{ ($division ?? '') === $k ? 'bg-ink text-paper border-ink' : 'border-line hover:border-ink' }}">{{ $label }}</a>
                @endforeach
            </div>
            @if($projects->isEmpty())
                <p class="card p-8 text-muted">{{ __('site.common.no_items') }}</p>
            @else
                <div class="grid gap-x-6 gap-y-14 md:grid-cols-2">
                    @foreach($projects as $p)@include('site.partials.project-card', ['p' => $p])@endforeach
                </div>
            @endif
        </div>
    </section>
    @include('blocks.cta', ['d' => ['heading' => ['en' => 'Want results like these?', 'bn' => 'এমন ফলাফল চান?'], 'primary_label' => ['en' => 'Start a project', 'bn' => 'প্রজেক্ট শুরু করুন'], 'primary_url' => '/contact']])
@endsection
