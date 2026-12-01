@extends('layouts.site', ['title' => $job->tr('title'), 'description' => $job->tr('summary')])
@section('content')
    @include('site.partials.page-head', ['crumbs' => [__('site.pages.careers') => route('careers.index')], 'heading' => $job->tr('title'), 'intro' => $job->tr('summary')])
    <section class="py-14 md:py-20">
        <div class="container-x grid gap-12 lg:grid-cols-[1.5fr_1fr]">
            <div>
                <p class="mb-8 flex flex-wrap gap-x-3 gap-y-1 text-[15px] text-muted">
                    @foreach(array_filter([$job->department, $job->location, str_replace('_', ' ', $job->employment_type), $job->deadline ? __('site.common.deadline', ['date' => bn_digits($job->deadline->translatedFormat('d M Y'))]) : null]) as $m)
                        <span>@if(! $loop->first)<span class="mr-3 text-line" aria-hidden="true">/</span>@endif{{ $m }}</span>
                    @endforeach
                </p>
                <div class="prose-gx">{!! $job->tr('description') !!}</div>
            </div>
            <form action="{{ route('careers.apply', $job->slug) }}" method="post" enctype="multipart/form-data" class="space-y-4 border-t-2 border-ink pt-7 lg:sticky lg:top-28 lg:self-start">
                @csrf
                <h2 class="font-display text-2xl font-semibold">{{ __('site.common.apply') }}</h2>
                @if(session('applied'))<div class="rounded-[var(--gx-radius)] border border-primary/30 bg-primary/5 p-4 text-sm">{{ __('site.form.applied') }}</div>@endif
                @if($errors->any())<div class="rounded-[var(--gx-radius)] border border-red-300 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>@endif
                <div><label class="label">{{ __('site.form.name') }}</label><input name="name" required class="field" value="{{ old('name') }}"></div>
                <div><label class="label">{{ __('site.form.email') }}</label><input type="email" name="email" required class="field" value="{{ old('email') }}"></div>
                <div><label class="label">{{ __('site.form.phone') }}</label><input name="phone" class="field" value="{{ old('phone') }}"></div>
                <div><label class="label">{{ __('site.form.portfolio') }}</label><input type="url" name="portfolio_url" class="field" value="{{ old('portfolio_url') }}"></div>
                <div><label class="label">{{ __('site.form.cv') }}</label><input type="file" name="cv" required accept=".pdf,.doc,.docx" class="field file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-3 file:py-1 file:text-paper"></div>
                <div><label class="label">{{ __('site.form.cover') }}</label><textarea name="cover_letter" rows="4" class="field">{{ old('cover_letter') }}</textarea></div>
                <button class="btn btn-dark w-full">{{ __('site.common.apply') }} <span class="gx-arrow" aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
@endsection
