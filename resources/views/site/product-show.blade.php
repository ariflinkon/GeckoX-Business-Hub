@extends('layouts.site', ['title' => t($product->seo['title'] ?? null) ?: $product->tr('name'), 'description' => t($product->seo['description'] ?? null) ?: $product->tr('tagline'), 'ogImage' => $product->cover])
@section('content')
    <section class="border-b border-line">
        <div class="container-x grid gap-12 py-14 md:py-20 lg:grid-cols-[1.1fr_1fr] lg:items-center">
            <div>
                <nav class="mb-6 flex gap-2 text-sm text-muted"><a href="{{ route('products.index') }}" class="hover:text-ink">{{ __('site.pages.products') }}</a><span>/</span><span class="text-ink">{{ $product->tr('name') }}</span></nav>
                <div class="flex items-center gap-4">
                    @if($product->logo)<img src="{{ media($product->logo) }}" alt="" class="h-14 w-14 rounded-[var(--gx-radius)] border border-line bg-surface object-contain p-1.5">@endif
                    <span class="tag tag-{{ $product->division }}">{{ $product->category?->tr('name') ?: division_name($product->division) }}</span>
                </div>
                <h1 class="mt-6 font-display text-4xl sm:text-5xl lg:text-6xl font-semibold tracking-tight leading-[1.03]" style="letter-spacing:-.03em">{{ $product->tr('name') }}</h1>
                <p class="mt-5 max-w-xl text-lg md:text-xl text-muted leading-relaxed">{{ $product->tr('tagline') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#pricing" class="btn btn-dark">{{ __('site.pages.pricing') }} <span aria-hidden="true">↓</span></a>
                    @if($product->demo_url)<a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="btn btn-ghost">{{ __('site.common.live_demo') }} ↗</a>@endif
                    <a href="{{ url('/get-a-quote') }}?service={{ urlencode($product->tr('name', 'en')) }}&amp;demo=1" class="btn btn-ghost">{{ __('site.common.request_demo') }}</a>
                    @if($product->docs_url)<a href="{{ $product->docs_url }}" target="_blank" rel="noopener" class="btn btn-ghost">{{ __('site.common.docs') }} ↗</a>@endif
                </div>
            </div>
            <div>
                @if($product->cover)
                    <img src="{{ media($product->cover) }}" alt="{{ $product->tr('name') }}" class="w-full rounded-[var(--gx-radius)] border border-line">
                @else
                    {{-- At-a-glance facts instead of a drawn mock-up. --}}
                    @php($facts = array_filter([
                        __('site.product_facts.category') => $product->category?->tr('name'),
                        __('site.product_facts.runs') => $product->hosting ? __('site.hosting.'.$product->hosting) : null,
                        __('site.product_facts.licence') => $product->license_kind ? __('site.product_facts.kind_'.$product->license_kind) : null,
                        __('site.product_facts.delivery') => __('site.product_facts.delivery_text'),
                        __('site.product_facts.payment') => __('site.product_facts.payment_text'),
                        __('site.product_facts.support') => __('site.product_facts.support_text'),
                    ]))
                    <dl class="overflow-hidden rounded-[var(--gx-radius)] border border-line bg-surface">
                        @foreach($facts as $label => $value)
                            <div class="grid grid-cols-[130px_1fr] gap-4 px-6 py-4 text-[15px] {{ $loop->last ? '' : 'border-b border-line' }}">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="font-medium text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </section>

    @if(!empty($product->features))
        <section class="py-16 md:py-24">
            <div class="container-x">
                <x-site.heading :d="['eyebrow' => __('site.pages.features'), 'heading' => t(['en' => 'What it does', 'bn' => 'যা যা করে'])]" />
                <div class="mt-12 grid gap-px overflow-hidden rounded-[var(--gx-radius)] border border-line bg-line sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($product->features as $f)
                        <div class="bg-surface p-7">
                            <x-site.icon :name="$f['icon'] ?? 'check-circle'" class="h-6 w-6 text-primary" />
                            <h3 class="mt-5 font-display text-lg font-semibold">{{ t($f['title'] ?? null) }}</h3>
                            <p class="mt-2 text-[15px] text-muted leading-relaxed">{{ t($f['text'] ?? null) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($d = $product->tr('description'))
        <section class="pb-8"><div class="container-x"><div class="prose-gx max-w-3xl">{!! $d !!}</div></div></section>
    @endif

    <section id="pricing" class="py-16 md:py-24 bg-surface border-y border-line">
        <div class="container-x">
            <x-site.heading :d="['eyebrow' => __('site.pages.pricing'), 'heading' => t(['en' => 'Simple plans. Cancel anytime.', 'bn' => 'সহজ প্ল্যান। যখন খুশি বন্ধ করুন।'])]" align="center" />
            @if($product->activePlans->isEmpty())
                <p class="mt-10 text-center text-muted">{{ __('site.checkout.unavailable') }}</p>
            @else
                @include('site.partials.plans', ['product' => $product])
            @endif
        </div>
    </section>

    @if(!empty($product->faqs))
        @include('blocks.faq', ['d' => ['heading' => ['en' => __('site.pages.faq', [], 'en'), 'bn' => __('site.pages.faq', [], 'bn')], 'items' => $product->faqs]])
    @endif
    @include('blocks.cta', ['d' => ['heading' => ['en' => 'Need it customised for your business?', 'bn' => 'আপনার ব্যবসার মতো করে কাস্টমাইজ দরকার?'], 'text' => ['en' => 'We extend our products for larger teams: extra modules, data migration, on-site training.', 'bn' => 'বড় টিমের জন্য বাড়তি মডিউল, ডাটা মাইগ্রেশন আর অন-সাইট ট্রেনিং দিই।'], 'primary_label' => ['en' => 'Talk to us', 'bn' => 'কথা বলুন'], 'primary_url' => '/contact']])
@endsection

@push('head')
{!! \App\Support\Seo::script(\App\Support\Seo::product($product), \App\Support\Seo::breadcrumbs([[__('site.pages.products'), route('products.index')], [$product->tr('name'), $product->url()]])) !!}
@endpush
