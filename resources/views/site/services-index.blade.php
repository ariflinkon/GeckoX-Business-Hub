@extends('layouts.site', ['title' => __('site.pages.services')])
@section('content')
    @include('site.partials.page-head', ['eyebrow' => __('site.pages.services'), 'heading' => t(['en' => 'Everything we do, in one place.', 'bn' => 'আমরা যা যা করি, এক জায়গায়।']), 'intro' => __('site.pages.services_intro')])
    @foreach(['studio', 'technology'] as $div)
        @php($items = $services->where('division', $div))
        @if($items->isNotEmpty())
            <section class="py-16 md:py-24 {{ $loop->odd ? '' : 'bg-surface border-y border-line' }}" id="{{ $div }}">
                <div class="container-x grid gap-10 lg:grid-cols-[320px_1fr]">
                    <div class="lg:sticky lg:top-28 lg:self-start">
                        <span class="tag tag-{{ $div }}">{{ division_name($div) }}</span>
                        <h2 class="mt-4 font-display text-3xl font-semibold tracking-tight">{{ $div === 'studio' ? t(['en' => 'Marketing that is measured in sales.', 'bn' => 'যে মার্কেটিং মাপা হয় বিক্রিতে।']) : t(['en' => 'Software that runs your business.', 'bn' => 'যে সফটওয়্যারে চলে আপনার ব্যবসা।']) }}</h2>
                        <a href="{{ url('/'.$div) }}" class="mt-6 inline-flex text-sm font-semibold link-u">{{ __('site.common.learn_more') }} →</a>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach($items as $s)
                            <a href="{{ $s->url() }}" class="group card p-6 transition hover:border-ink">
                                <span class="grid h-10 w-10 place-items-center rounded-[var(--gx-radius)] bg-{{ $div }}/10 text-{{ $div }}"><x-site.icon :name="$s->icon" class="h-5 w-5" /></span>
                                <h3 class="mt-6 font-display text-xl font-semibold">{{ $s->tr('title') }}</h3>
                                <p class="mt-2 text-[15px] text-muted leading-relaxed">{{ $s->tr('excerpt') }}</p>
                                @if($s->starting_price)<p class="mt-5 text-sm text-muted">{{ __('site.common.starting_at') }} <strong class="text-ink">{{ money($s->starting_price) }}</strong></p>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endforeach
    @include('blocks.cta', ['d' => ['heading' => ['en' => "Not sure which one you need?\nTell us the goal.", 'bn' => "কোনটা দরকার বুঝতে পারছেন না?\nলক্ষ্যটা বলুন।"], 'text' => ['en' => 'A 30-minute call, free. We will tell you honestly what will and will not work for your budget.', 'bn' => '৩০ মিনিটের ফ্রি কল। আপনার বাজেটে কী কাজ করবে আর কী করবে না, সোজাসুজি বলব।'], 'primary_label' => ['en' => 'Book a free call', 'bn' => 'ফ্রি কল বুক করুন'], 'primary_url' => '/contact']])
@endsection
