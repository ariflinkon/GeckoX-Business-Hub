@extends('layouts.site', ['title' => \Illuminate\Support\Str::limit($tender['title'], 70), 'description' => $tender['title']])
@php
    $closes = \Illuminate\Support\Carbon::parse($tender['closes_at'])->setTimezone('Asia/Dhaka');
    $facts = array_filter([
        __('tenders.closes') => bn_digits($closes->translatedFormat('d F Y, g:i A')),
        __('tenders.category') => __('tenders.nature.'.$tender['nature']),
        __('tenders.district') => $tender['district_'.(is_bn() ? 'bn' : 'en')] ?? null,
        __('tenders.method') => $tender['method'],
        __('tenders.published') => $tender['published_at'] ? bn_digits(\Illuminate\Support\Carbon::parse($tender['published_at'])->setTimezone('Asia/Dhaka')->translatedFormat('d F Y')) : null,
        __('tenders.id') => $tender['external_id'],
    ]);
    $icons = ['office' => 'building-office-2', 'security' => 'banknotes', 'eligibility' => 'scale', 'match' => 'check-badge', 'checklist' => 'clipboard-document-check', 'link' => 'arrow-top-right-on-square'];
@endphp
@section('content')
<section class="py-10 md:py-16">
    <div class="container-x">
        <a href="{{ route('tenders.index') }}" class="text-sm font-semibold text-muted hover:text-ink">← {{ __('tenders.back') }}</a>
        <div class="mt-5 grid gap-10 lg:grid-cols-[1.2fr_1fr] lg:items-start">
            <div>
                <h1 class="font-display text-2xl font-semibold leading-snug text-ink md:text-[2rem] [overflow-wrap:anywhere]">{{ $tender['title'] }}</h1>
                <dl class="mt-8 border-t-2 border-ink">
                    @foreach($facts as $label => $value)
                        <div class="grid grid-cols-[130px_1fr] gap-4 border-b border-line py-4 text-sm"><dt class="text-muted">{{ $label }}</dt><dd class="font-medium text-ink">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>
            <aside class="rounded-[12px] bg-surface p-6 md:p-8">
                <h2 class="flex items-center gap-2.5 font-display text-xl font-semibold text-ink"><x-site.icon name="lock-closed" class="h-5 w-5 text-primary" />{{ __('tenders.locked_title') }}</h2>
                <ul class="mt-5 text-sm">
                    @foreach(__('tenders.locked') as $k => $text)
                        <li class="flex items-start gap-3 border-t border-line py-3 text-ink"><x-site.icon :name="$icons[$k]" class="mt-0.5 h-5 w-5 shrink-0 text-muted" />{{ $text }}</li>
                    @endforeach
                </ul>
                <a href="{{ \App\Services\OnlineTools::url('geckox-tender', 'login?to=/tenders/'.$tender['id']) }}" rel="nofollow" class="btn btn-dark mt-5 w-full">{{ __('site.nav.sign_in') }}</a>
                <a href="{{ url('/tenders') }}#pricing" class="btn btn-ghost mt-2.5 w-full">{{ \App\Services\OnlineTools::text('geckox-tender', 'try_free') }}</a>
                <p class="mt-4 text-xs text-muted">{{ __('tenders.locked_text') }}</p>
            </aside>
        </div>
        <p class="mt-10 text-xs text-muted">{{ __('tenders.disclaimer') }}</p>
    </div>
</section>
@endsection
