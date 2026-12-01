@extends('layouts.site', ['title' => t($project->seo['title'] ?? null) ?: $project->tr('title'), 'description' => $project->tr('summary'), 'ogImage' => $project->cover])
@section('content')
    @include('site.partials.page-head', ['crumbs' => [__('site.pages.work') => route('work.index'), division_name($project->division) => null], 'heading' => $project->tr('title'), 'intro' => $project->tr('summary')])
    {{-- Results first, as large numbers on a plain row; then the story with the facts beside it --}}
    @if(!empty($project->results))
        <section class="border-b border-line">
            <div class="container-x grid gap-px sm:grid-cols-{{ min(3, count($project->results)) }}">
                @foreach($project->results as $r)
                    <div class="reveal py-8 sm:py-10 {{ $loop->first ? '' : 'border-t border-line sm:border-l sm:border-t-0 sm:pl-10' }}" style="--d:{{ $loop->index * 90 }}ms">
                        <p class="font-display text-[2.8rem] font-semibold leading-none tracking-tight text-ink sm:text-[3.4rem]"><span class="mark">{{ bn_digits($r['value'] ?? '') }}</span></p>
                        <p class="mt-3 text-[15px] text-muted">{{ t($r['label'] ?? null) }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <section class="py-12 md:py-16">
        <div class="container-x">
            @if($project->cover)<img src="{{ media($project->cover) }}" alt="{{ $project->tr('title') }}" class="reveal max-h-[620px] w-full rounded-[24px] object-cover">@endif
            <div class="mt-12 grid gap-12 lg:grid-cols-[1fr_2fr]">
                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <dl class="border-t-2 border-ink">
                        @if($project->client)<div class="border-b border-line py-4"><dt class="text-[13px] text-muted">{{ __('site.pages.client') }}</dt><dd class="mt-1 font-semibold text-ink">{{ $project->client }}</dd></div>@endif
                        @if($project->tr('industry'))<div class="border-b border-line py-4"><dt class="text-[13px] text-muted">{{ __('site.pages.industry') }}</dt><dd class="mt-1 font-semibold text-ink">{{ $project->tr('industry') }}</dd></div>@endif
                        <div class="border-b border-line py-4"><dt class="text-[13px] text-muted">{{ __('site.pages.team') }}</dt><dd class="mt-1 inline-flex items-center gap-2 font-semibold text-ink"><span class="h-2 w-2 rounded-full bg-{{ $project->division }}"></span>{{ division_name($project->division) }}</dd></div>
                        @if($project->url)<div class="py-4"><a href="{{ $project->url }}" target="_blank" rel="noopener" class="font-semibold text-ink"><span class="link-u">{{ __('site.pages.visit') }}</span> ↗</a></div>@endif
                    </dl>
                </aside>
                <div class="prose-gx">{!! $project->tr('body') !!}</div>
            </div>
            @if(!empty($project->gallery))
                <div class="mt-14 grid gap-4 md:grid-cols-2">
                    @foreach($project->gallery as $img)<img src="{{ media($img) }}" alt="" loading="lazy" class="w-full rounded-[20px]">@endforeach
                </div>
            @endif
        </div>
    </section>
    @if($more->isNotEmpty())
        <section class="py-16 border-t border-line"><div class="container-x"><h2 class="font-display text-3xl font-semibold">{{ __('site.pages.related') }}</h2><div class="mt-10 grid gap-8 md:grid-cols-2">@foreach($more as $p)@include('site.partials.project-card', ['p' => $p, 'toneIndex' => $loop->index])@endforeach</div></div></section>
    @endif
@endsection
