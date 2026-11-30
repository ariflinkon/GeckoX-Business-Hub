@if($jobs->isEmpty())
    <p class="mt-10 border-t-2 border-ink pt-8 text-[17px] text-muted">{{ __('site.pages.no_openings', ['email' => setting('general.email')]) }}</p>
@else
    <div class="mt-10 border-t-2 border-ink">
        @foreach($jobs as $job)
            <a href="{{ $job->url() }}" class="group grid gap-2 border-b border-line py-6 md:grid-cols-[1.5fr_1fr_1fr_auto] md:items-center">
                <h3 class="font-display text-xl font-semibold group-hover:underline underline-offset-4">{{ $job->tr('title') }}</h3>
                <span class="text-muted">{{ $job->department }}</span>
                <span class="text-muted">{{ $job->location }} · {{ str_replace('_', ' ', $job->employment_type) }}</span>
                <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink">{{ __('site.common.apply') }} <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span></span>
            </a>
        @endforeach
    </div>
@endif
