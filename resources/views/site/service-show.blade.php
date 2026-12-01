@extends('layouts.site', ['title' => t($service->seo['title'] ?? null) ?: $service->tr('title'), 'description' => t($service->seo['description'] ?? null) ?: $service->tr('excerpt'), 'ogImage' => $service->image, 'keywords' => $service->seo['keywords'] ?? null])
@section('content')
    @php($div = $service->division)
    {{-- Plain hero (no coloured background): what it is on the left, the starting price and next step on the right --}}
    <section class="border-b border-line">
        <div class="container-x py-12 md:py-20">
            <nav class="reveal mb-8 flex flex-wrap gap-2 text-sm text-muted"><a href="{{ route('services.index') }}" class="hover:text-ink">{{ __('site.pages.services') }}</a><span>/</span><a href="{{ url('/'.$div) }}" class="hover:text-ink">{{ division_name($div) }}</a></nav>
            <div class="grid gap-10 lg:grid-cols-[1.45fr_1fr] lg:items-end lg:gap-16">
                <div class="reveal">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-ink text-paper"><x-site.icon :name="$service->icon" class="h-[22px] w-[22px]" /></span>
                    <h1 class="mt-6 font-display text-[2.4rem] font-semibold leading-[1.04] text-ink sm:text-5xl lg:text-[3.6rem]" style="letter-spacing:-.04em">{{ $service->tr('title') }}</h1>
                    <p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted md:text-[1.2rem]">{{ $service->tr('excerpt') }}</p>
                </div>
                <div class="reveal border-t border-line pt-6 lg:border-l lg:border-t-0 lg:pl-10 lg:pt-0" style="--d:120ms">
                    @if($service->starting_price)
                        <p class="text-sm text-muted">{{ __('site.common.starting_at') }}</p>
                        <p class="mt-1 font-display text-[2.8rem] font-semibold leading-none tracking-tight text-ink">{{ money($service->starting_price) }}</p>
                        @if($n = $service->tr('price_note'))<p class="mt-2 text-sm text-muted">{{ $n }}</p>@endif
                    @endif
                    <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3">
                        @if($service->package?->is_active && $service->package->activePlans->isNotEmpty())
                            <a href="#packages" class="btn btn-dark !px-5">{{ __('site.pages.see_packages') }} <span aria-hidden="true">↓</span></a>
                            <a href="{{ url('/get-a-quote').'?service='.urlencode($service->slug) }}" class="inline-flex items-center gap-1.5 text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.pages.get_quote') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                        @else
                            <a href="{{ url('/get-a-quote').'?service='.urlencode($service->slug) }}" class="btn btn-dark !px-5">{{ __('site.pages.get_quote') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                        @endif
                        @if($wa = setting('general.whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}?text={{ urlencode($service->tr('title')) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-[15px] font-semibold text-ink"><x-site.icon name="chat-bubble-left-right" class="h-4 w-4" /><span class="link-u">{{ __('site.common.whatsapp') }}</span></a>@endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php($package = $service->package?->is_active ? $service->package : null)
    @if($package && $package->activePlans->isNotEmpty())
        <section id="packages" class="border-b border-line py-16 md:py-24">
            <div class="container-x">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="eyebrow">{{ __('site.pages.packages') }}</p>
                        <h2 class="mt-3 font-display text-3xl md:text-4xl font-semibold tracking-tight">{{ __('site.pages.packages_for', ['service' => $service->tr('title')]) }}</h2>
                        @if($tg = $package->tr('tagline'))<p class="mt-3 max-w-2xl text-muted">{{ $tg }}</p>@endif
                    </div>
                    <a href="{{ url('/get-a-quote').'?service='.urlencode($service->slug) }}" class="link-u text-[15px] font-semibold">{{ __('site.pages.need_custom') }} →</a>
                </div>
                @include('site.partials.plans', ['product' => $package])
            </div>
        </section>
    @endif

    <section class="py-16 md:py-24">
        <div class="container-x grid gap-14 lg:grid-cols-[1.5fr_1fr]">
            <div>
                @if($b = $service->tr('body'))<div class="prose-gx">{!! $b !!}</div>@endif
                @if(!empty($service->features))
                    <h2 class="mt-14 font-display text-2xl md:text-3xl font-semibold">{{ __('site.pages.whats_included') }}</h2>
                    <div class="mt-6 grid gap-x-10 sm:grid-cols-2">
                        @foreach($service->features as $f)
                            <div class="reveal border-t border-line py-5" style="--d:{{ ($loop->index % 2) * 80 }}ms">
                                <p class="flex gap-2.5 font-semibold text-ink"><x-site.icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-primary" />{{ t($f['title'] ?? null) }}</p>
                                @if($tx = t($f['text'] ?? null))<p class="mt-1.5 pl-[30px] text-[14.5px] leading-relaxed text-muted">{{ $tx }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <aside class="space-y-12 lg:sticky lg:top-28 lg:self-start">
                @if(!empty($service->deliverables))
                    <div class="border-t-2 border-ink pt-5">
                        <p class="text-[15px] font-semibold text-ink">{{ __('site.pages.deliverables') }}</p>
                        <ul class="mt-4 space-y-2.5 text-[15px]">
                            @foreach($service->deliverables as $dl)<li class="flex gap-2.5 text-muted"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>{{ t($dl['text'] ?? null) }}</li>@endforeach
                        </ul>
                    </div>
                @endif
                @if($others->isNotEmpty())
                    <div class="border-t-2 border-ink pt-5">
                        <p class="text-[15px] font-semibold text-ink">{{ __('site.pages.other_services', ['division' => division_name($div)]) }}</p>
                        <ul class="mt-4 divide-y divide-line">
                            @foreach($others as $o)<li><a href="{{ $o->url() }}" class="group flex items-center justify-between py-3 text-[15px] text-ink/80 hover:text-ink">{{ $o->tr('title') }} <span class="text-muted transition group-hover:translate-x-1" aria-hidden="true">→</span></a></li>@endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    @if(!empty($service->faqs))
        @include('blocks.faq', ['d' => ['heading' => ['en' => __('site.pages.faq', [], 'en'), 'bn' => __('site.pages.faq', [], 'bn')], 'items' => $service->faqs, 'background' => 'surface']])
    @endif
    @include('blocks.projects', ['d' => ['heading' => ['en' => 'Related work', 'bn' => 'সম্পর্কিত কাজ'], 'division' => $div, 'limit' => 2]])
    {{-- No closing banner: the footer opens with the call to action. --}}
@endsection

@push('head')
{!! \App\Support\Seo::script(\App\Support\Seo::service($service), \App\Support\Seo::breadcrumbs([[__('site.pages.services'), route('services.index')], [$service->tr('title'), $service->url()]])) !!}
@endpush
