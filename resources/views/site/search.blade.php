@extends('layouts.site', ['title' => $q !== '' ? $q.' · '.__('site.search.title') : __('site.search.title'), 'noindex' => true])
@section('content')
    <section class="container-x py-14 md:py-20">
        <div class="mx-auto max-w-3xl">
            <h1 class="font-display text-4xl font-semibold tracking-tight md:text-5xl">{{ __('site.search.title') }}</h1>
            <form action="{{ route('search') }}" method="get" role="search" class="mt-6 flex items-center gap-2 rounded-2xl border border-line bg-surface p-2 focus-within:border-ink">
                <x-site.icon name="magnifying-glass" class="ml-2 h-5 w-5 shrink-0 text-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent px-2 py-2 text-lg focus:outline-none" @if($q === '') autofocus @endif>
                <button class="btn btn-dark btn-sm">{{ __('site.search.button') }}</button>
            </form>

            @if($q !== '')
                <p class="mt-8 text-sm text-muted">{{ __('site.search.results', ['count' => bn_digits($results->count()), 'q' => $q]) }}</p>
                @forelse($results as $r)
                    <a href="{{ $r['url'] }}" class="group mt-3 flex items-start gap-4 rounded-2xl border border-line bg-surface p-4 transition hover:border-ink">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"><x-site.icon :name="$r['icon'] ?: 'document-text'" class="h-5 w-5" /></span>
                        <span class="min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $r['type_label'] }}</span>
                            <span class="block font-semibold group-hover:text-primary">{{ $r['title'] }}</span>
                            @if($r['text'])<span class="mt-0.5 block text-sm text-muted">{{ $r['text'] }}</span>@endif
                        </span>
                    </a>
                @empty
                    <p class="mt-3 rounded-2xl border border-dashed border-line p-6 text-muted">{{ __('site.search.none', ['q' => $q]) }} <a href="{{ url('/contact') }}" class="link-u text-ink">{{ __('site.pages.get_quote') }} →</a></p>
                @endforelse
            @endif
        </div>
    </section>
@endsection
