@extends('layouts.site', ['title' => __('site.pages.services'), 'description' => (t(setting('seo.index_descriptions.services')) ?: null)])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.services'), 'heading' => t(['en' => 'Everything we do, in one place.', 'bn' => 'আমরা যা যা করি, এক জায়গায়।']), 'intro' => __('site.pages.services_intro')])
    @foreach(['studio', 'technology'] as $div)
        @php($items = $services->where('division', $div))
        @if($items->isNotEmpty())
            <section class="py-16 md:py-24 {{ $loop->odd ? '' : 'bg-surface' }}" id="{{ $div }}">
                <div class="container-x grid gap-10 lg:grid-cols-[320px_1fr]">
                    <div class="lg:sticky lg:top-28 lg:self-start">
                        <p class="inline-flex items-center gap-2.5 text-[14px] font-medium text-muted"><span class="h-2 w-2 rounded-full bg-{{ $div }}"></span>{{ division_name($div) }}</p>
                        <h2 class="mt-4 font-display text-3xl font-semibold leading-tight tracking-tight sm:text-[2.2rem]">{{ $div === 'studio' ? t(['en' => 'Marketing that is measured in sales.', 'bn' => 'যে মার্কেটিং মাপা হয় বিক্রিতে।']) : t(['en' => 'Software that runs your business.', 'bn' => 'যে সফটওয়্যারে চলে আপনার ব্যবসা।']) }}</h2>
                        <a href="{{ url('/'.$div) }}" class="mt-6 inline-flex items-center gap-1.5 text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.common.learn_more') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>
                    </div>
                    {{-- Open rows, no boxes: icon, what it is, where the price starts --}}
                    <div class="border-t-2 border-ink">
                        @foreach($items as $s)
                            <a href="{{ $s->url() }}" class="reveal group grid grid-cols-[28px_1fr_auto] items-start gap-x-4 border-b border-line py-6 sm:grid-cols-[28px_1fr_auto_20px]" style="--d:{{ min($loop->index, 6) * 40 }}ms">
                                <x-site.icon :name="$s->icon" class="mt-1 h-[22px] w-[22px] text-muted transition group-hover:text-primary" />
                                <span class="min-w-0">
                                    <span class="block font-display text-[1.3rem] font-semibold leading-snug text-ink decoration-1 underline-offset-4 group-hover:underline">{{ $s->tr('title') }}</span>
                                    <span class="mt-1.5 block max-w-xl text-[15px] leading-relaxed text-muted">{{ $s->tr('excerpt') }}</span>
                                </span>
                                @if($s->starting_price)<span class="mt-1 whitespace-nowrap text-right text-[14px] text-muted">{{ __('site.home.from') }} <strong class="block font-display text-[1.15rem] font-semibold text-ink sm:inline">{{ money($s->starting_price) }}</strong></span>@else<span></span>@endif
                                <span class="mt-1.5 hidden text-muted transition group-hover:translate-x-1 group-hover:text-ink sm:block" aria-hidden="true">→</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endforeach
    {{-- No closing banner: the footer opens with the call to action. --}}
@endsection
