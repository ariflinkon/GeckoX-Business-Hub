@if($jobs->isEmpty())
    <p class="mt-10 card p-8 text-muted">{{ __('site.pages.no_openings', ['email' => setting('general.email')]) }}</p>
@else
    <div class="mt-10 border-t border-line">
        @foreach($jobs as $job)
            <a href="{{ $job->url() }}" class="group grid gap-2 border-b border-line py-6 md:grid-cols-[1.5fr_1fr_1fr_auto] md:items-center">
                <h3 class="font-display text-xl font-semibold group-hover:underline underline-offset-4">{{ $job->tr('title') }}</h3>
                <span class="text-muted">{{ $job->department }}</span>
                <span class="text-muted">{{ $job->location }} · {{ str_replace('_', ' ', $job->employment_type) }}</span>
                <span class="text-sm font-semibold">{{ __('site.common.apply') }} →</span>
            </a>
        @endforeach
    </div>
@endif
