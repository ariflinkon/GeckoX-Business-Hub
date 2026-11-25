<div {{ $attributes ?? '' }} class="inline-flex items-center rounded-[calc(var(--gx-radius)*.75)] border border-line p-0.5 text-xs font-semibold {{ $class ?? '' }}" role="group" aria-label="{{ __('site.nav.language') }}">
    @foreach(config('geckox.locales') as $code => $l)
        <a href="{{ localized_url($code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
           class="px-2.5 py-1 rounded-full transition {{ app()->getLocale() === $code ? 'bg-ink text-paper' : 'text-muted hover:text-ink' }}"
           @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $code === 'bn' ? 'বাং' : 'EN' }}</a>
    @endforeach
</div>
