@extends('layouts.site', ['title' => t($service->seo['title'] ?? null) ?: $service->tr('title'), 'description' => t($service->seo['description'] ?? null) ?: $service->tr('excerpt'), 'ogImage' => $service->image])
@section('content')
    @php($div = $service->division)
    <section class="relative overflow-hidden bg-dark text-paper">
        <div class="container-x relative py-16 md:py-24">
            <nav class="mb-8 flex flex-wrap gap-2 text-sm text-paper/50"><a href="{{ route('services.index') }}" class="hover:text-paper">{{ __('site.pages.services') }}</a><span>/</span><a href="{{ url('/'.$div) }}" class="hover:text-paper">{{ division_name($div) }}</a></nav>
            <div class="grid gap-10 lg:grid-cols-[1.4fr_1fr] lg:items-end">
                <div>
                    <span class="grid h-12 w-12 place-items-center rounded-[var(--gx-radius)] bg-{{ $div }} text-white"><x-site.icon :name="$service->icon" class="h-6 w-6" /></span>
                    <h1 class="mt-6 font-display text-4xl sm:text-5xl lg:text-6xl font-semibold tracking-tight leading-[1.03]" style="letter-spacing:-.03em">{{ $service->tr('title') }}</h1>
                    <p class="mt-5 max-w-2xl text-lg md:text-xl text-paper/70 leading-relaxed">{{ $service->tr('excerpt') }}</p>
                </div>
                <div class="rounded-[var(--gx-radius)] border border-white/10 bg-white/[.04] p-6">
                    @if($service->starting_price)
                        <p class="text-sm text-paper/55">{{ __('site.common.starting_at') }}</p>
                        <p class="mt-1 font-display text-4xl font-semibold">{{ money($service->starting_price) }}</p>
                        @if($n = $service->tr('price_note'))<p class="mt-1 text-sm text-paper/55">{{ $n }}</p>@endif
                    @endif
                    <div class="mt-6 flex flex-wrap gap-2">
                        @if($service->package?->is_active && $service->package->activePlans->isNotEmpty())
                            <a href="#packages" class="btn btn-accent">{{ __('site.pages.see_packages') }} ↓</a>
                            <a href="{{ url('/get-a-quote').'?service='.urlencode($service->slug) }}" class="btn btn-ghost-light">{{ __('site.pages.get_quote') }}</a>
                        @else
                            <a href="{{ url('/get-a-quote').'?service='.urlencode($service->slug) }}" class="btn btn-accent">{{ __('site.pages.get_quote') }} →</a>
                        @endif
                        @if($wa = setting('general.whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}?text={{ urlencode($service->tr('title')) }}" target="_blank" rel="noopener" class="btn btn-ghost-light">{{ __('site.common.whatsapp') }}</a>@endif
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
                    <div class="mt-6 grid gap-px overflow-hidden rounded-[var(--gx-radius)] border border-line bg-line sm:grid-cols-2">
                        @foreach($service->features as $f)
                            <div class="bg-surface p-5">
                                <p class="font-semibold flex gap-2.5"><span class="text-{{ $div }}">↗</span>{{ t($f['title'] ?? null) }}</p>
                                @if($tx = t($f['text'] ?? null))<p class="mt-1.5 pl-6 text-sm text-muted">{{ $tx }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <aside class="lg:sticky lg:top-28 lg:self-start space-y-4">
                @if(!empty($service->deliverables))
                    <div class="card p-6">
                        <p class="eyebrow">{{ __('site.pages.deliverables') }}</p>
                        <ul class="mt-4 space-y-2.5 text-[15px]">
                            @foreach($service->deliverables as $dl)<li class="flex gap-2.5"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-{{ $div }}"></span>{{ t($dl['text'] ?? null) }}</li>@endforeach
                        </ul>
                    </div>
                @endif
                @if($others->isNotEmpty())
                    <div class="card p-6">
                        <p class="eyebrow">{{ __('site.pages.other_services', ['division' => division_name($div)]) }}</p>
                        <ul class="mt-4 divide-y divide-line">
                            @foreach($others as $o)<li><a href="{{ $o->url() }}" class="flex items-center justify-between py-2.5 text-[15px] hover:text-primary">{{ $o->tr('title') }} <span>→</span></a></li>@endforeach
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
    @include('blocks.cta', ['d' => ['heading' => ['en' => 'Let’s talk about '.$service->tr('title', 'en').'.', 'bn' => $service->tr('title', 'bn').' নিয়ে কথা বলি।'], 'text' => ['en' => 'Share your goal and budget. We reply within one business day with a plan and a fixed quote.', 'bn' => 'আপনার লক্ষ্য আর বাজেট জানান। এক কর্মদিবসের মধ্যে প্ল্যান আর নির্দিষ্ট কোটেশন পাঠাব।'], 'primary_label' => ['en' => 'Get a quote', 'bn' => 'কোটেশন নিন'], 'primary_url' => '/get-a-quote?service='.$service->slug]])
@endsection

@push('head')
{!! \App\Support\Seo::script(\App\Support\Seo::service($service), \App\Support\Seo::breadcrumbs([[__('site.pages.services'), route('services.index')], [$service->tr('title'), $service->url()]])) !!}
@endpush
