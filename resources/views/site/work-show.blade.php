@extends('layouts.site', ['title' => t($project->seo['title'] ?? null) ?: $project->tr('title'), 'description' => $project->tr('summary'), 'ogImage' => $project->cover])
@section('content')
    @include('site.partials.page-head', ['crumbs' => [__('site.pages.work') => route('work.index'), division_name($project->division) => null], 'heading' => $project->tr('title'), 'intro' => $project->tr('summary')])
    <section class="py-12">
        <div class="container-x">
            @if($project->cover)<img src="{{ media($project->cover) }}" alt="{{ $project->tr('title') }}" class="w-full rounded-[var(--gx-radius)] border border-line object-cover max-h-[620px]">@endif
            <div class="mt-12 grid gap-12 lg:grid-cols-[1fr_2fr]">
                <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start">
                    <dl class="card divide-y divide-line">
                        @if($project->client)<div class="p-5"><dt class="eyebrow">{{ __('site.pages.client') }}</dt><dd class="mt-1.5 font-semibold">{{ $project->client }}</dd></div>@endif
                        @if($project->tr('industry'))<div class="p-5"><dt class="eyebrow">{{ __('site.pages.industry') }}</dt><dd class="mt-1.5 font-semibold">{{ $project->tr('industry') }}</dd></div>@endif
                        <div class="p-5"><dt class="eyebrow">Team</dt><dd class="mt-1.5"><span class="tag tag-{{ $project->division }}">{{ division_name($project->division) }}</span></dd></div>
                        @if($project->url)<div class="p-5"><a href="{{ $project->url }}" target="_blank" rel="noopener" class="font-semibold link-u">{{ __('site.pages.visit') }} ↗</a></div>@endif
                    </dl>
                    @if(!empty($project->results))
                        <div class="rounded-[var(--gx-radius)] bg-dark p-6 text-paper">
                            <p class="eyebrow !text-paper/60">{{ __('site.common.results') }}</p>
                            <div class="mt-4 grid gap-5">
                                @foreach($project->results as $r)<div><p class="font-display text-3xl font-semibold text-accent">{{ bn_digits($r['value'] ?? '') }}</p><p class="text-sm text-paper/65">{{ t($r['label'] ?? null) }}</p></div>@endforeach
                            </div>
                        </div>
                    @endif
                </aside>
                <div class="prose-gx">{!! $project->tr('body') !!}</div>
            </div>
            @if(!empty($project->gallery))
                <div class="mt-14 grid gap-4 md:grid-cols-2">
                    @foreach($project->gallery as $img)<img src="{{ media($img) }}" alt="" loading="lazy" class="w-full rounded-[var(--gx-radius)] border border-line">@endforeach
                </div>
            @endif
        </div>
    </section>
    @if($more->isNotEmpty())
        <section class="py-16 border-t border-line"><div class="container-x"><h2 class="font-display text-3xl font-semibold">{{ __('site.pages.related') }}</h2><div class="mt-10 grid gap-8 md:grid-cols-2">@foreach($more as $p)@include('site.partials.project-card', ['p' => $p])@endforeach</div></div></section>
    @endif
@endsection
