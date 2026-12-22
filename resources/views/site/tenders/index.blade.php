@extends('layouts.site', ['title' => __('tenders.all_title'), 'description' => __('tenders.all_intro'), 'noindex' => $filters !== []])
@php($districts = collect($list['districts'] ?? []))
@section('content')
    <section class="band-hero relative isolate overflow-hidden">
        <div class="container-x py-12 md:py-16">
            <a href="{{ url('/tenders') }}" class="text-sm font-semibold text-muted hover:text-ink">← {{ __('tenders.tool') }}</a>
            <h1 class="mt-3 font-display text-[2.2rem] font-semibold leading-[1.06] text-ink md:text-5xl" style="letter-spacing:-.04em">{{ __('tenders.all_title') }}</h1>
            <p class="mt-4 max-w-2xl text-muted">{{ __('tenders.all_intro') }}</p>
        </div>
    </section>
    <section class="py-10 md:py-14">
        <div class="container-x">
            <form action="{{ route('tenders.index') }}" method="get" role="search" class="grid gap-3 md:grid-cols-[1fr_180px_200px_auto]">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="field" placeholder="{{ __('tenders.search') }}" aria-label="{{ __('tenders.search') }}">
                <select name="nature" class="field" aria-label="{{ __('tenders.category') }}">
                    <option value="">{{ __('tenders.nature_all') }}</option>
                    @foreach(['Works', 'Goods', 'Services'] as $n)<option value="{{ $n }}" @selected(($filters['nature'] ?? '') === $n)>{{ __('tenders.nature.'.$n) }}</option>@endforeach
                </select>
                <select name="district" class="field" aria-label="{{ __('tenders.district') }}">
                    <option value="">{{ __('tenders.district_all') }}</option>
                    @foreach($districts->sortBy(is_bn() ? 'name_bn' : 'name_en') as $d)<option value="{{ $d['code'] }}" @selected(($filters['district'] ?? '') === $d['code'])>{{ $d[is_bn() ? 'name_bn' : 'name_en'] }}</option>@endforeach
                </select>
                <button class="btn btn-dark">{{ __('tenders.find') }}</button>
            </form>

            @if($list === null)
                <p class="mt-10 border-t border-line py-10 text-muted">{{ __('tenders.unavailable') }}</p>
            @elseif(empty($list['rows']))
                <p class="mt-10 border-t border-line py-10 text-muted">{{ __($filters ? 'tenders.none_found' : 'tenders.empty') }}</p>
            @else
                <div class="mt-8 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <p class="font-semibold text-ink">{{ __('tenders.count', ['n' => bn_digits($list['total'])]) }}</p>
                    @if($list['updated_at'])<p class="text-muted">{{ __('tenders.updated', ['when' => bn_digits(\Illuminate\Support\Carbon::parse($list['updated_at'])->setTimezone('Asia/Dhaka')->translatedFormat('d M, g:i A'))]) }}</p>@endif
                </div>
                <ul class="mt-4 border-t-2 border-ink">
                    @foreach($list['rows'] as $r)@include('site.tenders._row')@endforeach
                </ul>
                @if($list['pages'] > 1)
                    <nav class="mt-8 flex items-center justify-between gap-4 text-sm">
                        @if($list['page'] > 1)<a class="btn btn-ghost btn-sm" rel="prev" href="{{ route('tenders.index', ['page' => $list['page'] - 1] + $filters) }}">← {{ __('tenders.previous') }}</a>@else<span></span>@endif
                        <span class="text-muted">{{ __('tenders.page', ['n' => bn_digits($list['page']), 'of' => bn_digits($list['pages'])]) }}</span>
                        @if($list['page'] < $list['pages'])<a class="btn btn-ghost btn-sm" rel="next" href="{{ route('tenders.index', ['page' => $list['page'] + 1] + $filters) }}">{{ __('tenders.next') }} →</a>@else<span></span>@endif
                    </nav>
                @endif
            @endif
            <p class="mt-10 text-xs text-muted">{{ __('tenders.disclaimer') }}</p>
        </div>
    </section>
@endsection
