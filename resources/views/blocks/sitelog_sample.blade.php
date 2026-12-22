{{-- A made-up report, always labelled as an example. --}}
<x-site.section :d="$d + ['background' => 'deep']">
    <div class="container-x">
        <div class="reveal max-w-2xl">
            <h2 class="font-display text-3xl font-semibold leading-tight text-ink sm:text-4xl">{{ __('sitelog.sample_title') }}</h2>
            <p class="mt-5 leading-relaxed text-muted">{{ __('sitelog.sample_text') }}</p>
        </div>
        <div class="theme-scope reveal mt-10 grid grid-cols-1 rounded-[12px] bg-paper text-ink lg:grid-cols-[1fr_1.35fr]" style="--d:120ms">
            <div class="border-b border-line p-5 sm:p-7 lg:border-b-0">
                <p class="text-xs text-muted">{{ __('sitelog.spoken_label') }}</p>
                <p class="mt-3 leading-relaxed">{{ __('sitelog.spoken') }}</p>
            </div>
            <div class="p-5 sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div><p class="font-semibold">{{ __('sitelog.report') }}</p><p class="mt-1 text-xs text-muted">{{ __('sitelog.meta') }}</p></div>
                    <span class="shrink-0 rounded-[5px] bg-spark px-2 py-1 text-xs font-semibold leading-none text-dark">{{ __('sitelog.sample') }}</span>
                </div>
                <dl class="mt-4 border-t border-line text-sm">
                    @foreach(__('sitelog.rows') as [$name, $value, $empty])
                        <div class="grid grid-cols-[130px_1fr] gap-4 border-b border-line py-4"><dt class="text-muted">{{ $name }}</dt><dd class="{{ $empty ? 'text-muted' : 'font-medium' }}">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p class="mt-4 text-sm text-muted">{{ __('sitelog.note') }}</p>
            </div>
        </div>
    </div>
</x-site.section>
