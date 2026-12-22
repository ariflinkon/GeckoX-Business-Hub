{{-- The newest open tenders from the Tender tool. Nothing is shown in their place while the tool has none or does not answer. --}}
@php($list = app(\App\Services\OnlineTools::class)->fetch('geckox-tender', 'site/tenders', ['limit' => 6, 'sort' => 'newest']))
<x-site.section :d="$d + ['anchor' => 'latest']" class="scroll-mt-20">
    <div class="container-x">
        <x-site.heading :d="$d + ['heading' => ['en' => __('tenders.latest', [], 'en'), 'bn' => __('tenders.latest', [], 'bn')], 'subheading' => ['en' => __('tenders.latest_text', [], 'en'), 'bn' => __('tenders.latest_text', [], 'bn')]]" />
        @if(empty($list['rows']))
            <p class="mt-10 border-t border-line py-8 text-muted">{{ __($list === null ? 'tenders.unavailable' : 'tenders.empty') }}</p>
        @else
            <ul class="mt-10 border-t-2 border-ink">
                @foreach($list['rows'] as $r)@include('site.tenders._row')@endforeach
            </ul>
            <a href="{{ route('tenders.index') }}" class="btn btn-dark mt-8">{{ __('tenders.see_all') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
        @endif
    </div>
</x-site.section>
