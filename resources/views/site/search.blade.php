@extends('layouts.site', ['title' => $q !== '' ? $q.' · '.__('site.search.title') : __('site.search.title'), 'noindex' => true])
@section('content')
    <section class="container-x py-14 md:py-20">
        <div class="mx-auto max-w-3xl">
            <h1 class="font-display text-[2.5rem] font-semibold tracking-tight text-ink md:text-[3.2rem]" style="letter-spacing:-.04em">{{ __('site.search.title') }}</h1>
            <form action="{{ route('search') }}" method="get" role="search" class="mt-6 flex items-center gap-2 rounded-full border border-ink/20 p-1.5 pl-3 transition focus-within:border-ink">
                <x-site.icon name="magnifying-glass" class="ml-2 h-5 w-5 shrink-0 text-muted" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}" class="min-w-0 flex-1 bg-transparent px-2 py-2 text-lg focus:outline-none" @if($q === '') autofocus @endif>
                <button class="btn btn-dark btn-sm">{{ __('site.search.button') }}</button>
            </form>

            @if($q !== '')
                <p class="mt-8 text-sm text-muted">{{ __('site.search.results', ['count' => bn_digits($results->count()), 'q' => $q]) }}</p>
                @forelse($results as $r)
                    <a href="{{ $r['url'] }}" class="group flex items-start gap-4 border-b border-line py-5 {{ $loop->first ? 'mt-4 border-t' : '' }}">
                        <x-site.icon :name="$r['icon'] ?: 'document-text'" class="mt-1 h-5 w-5 shrink-0 text-muted transition group-hover:text-primary" />
                        <span class="min-w-0 flex-1">
                            <span class="text-[12.5px] font-medium text-muted">{{ $r['type_label'] }}</span>
                            <span class="block text-[1.1rem] font-semibold text-ink decoration-1 underline-offset-4 group-hover:underline">{{ $r['title'] }}</span>
                            @if($r['text'])<span class="mt-0.5 block text-sm text-muted">{{ $r['text'] }}</span>@endif
                        </span>
                        <span class="mt-1 text-muted transition group-hover:translate-x-1 group-hover:text-ink" aria-hidden="true">→</span>
                    </a>
                @empty
                    <p class="mt-4 border-t border-line py-8 text-muted">{{ __('site.search.none', ['q' => $q]) }} <a href="{{ url('/contact') }}" class="link-u text-ink">{{ __('site.pages.get_quote') }} →</a></p>
                @endforelse
            @endif
        </div>
    </section>
@endsection
