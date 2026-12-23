{{-- A made-up day, always labelled as an example. --}}
<x-site.section :d="$d + ['background' => 'deep']">
    <div class="container-x">
        <div class="reveal max-w-2xl">
            <h2 class="font-display text-3xl font-semibold leading-tight text-ink sm:text-4xl">{{ __('jewel.sample_title') }}</h2>
            <p class="mt-5 leading-relaxed text-muted">{{ __('jewel.sample_text') }}</p>
        </div>
        <div class="theme-scope reveal mt-10 grid grid-cols-1 rounded-[12px] bg-paper text-ink lg:grid-cols-3" style="--d:120ms">
            @foreach(['memo', 'karigar', 'night'] as $part)
                <div class="border-b border-line p-5 last:border-b-0 sm:p-7 lg:border-b-0">
                    <div class="flex items-start justify-between gap-4">
                        <div><p class="font-semibold">{{ __("jewel.$part.title") }}</p><p class="mt-1 text-xs text-muted">{{ __("jewel.$part.meta") }}</p></div>
                        <span class="shrink-0 rounded-[5px] bg-spark px-2 py-1 text-xs font-semibold leading-none text-dark">{{ __('jewel.sample') }}</span>
                    </div>
                    <dl class="mt-4 border-t border-line text-sm">
                        @foreach(__("jewel.$part.rows") as [$name, $value, $strong])
                            <div class="flex items-baseline justify-between gap-4 border-b border-line py-3"><dt class="{{ $strong ? 'font-semibold' : 'text-muted' }}">{{ $name }}</dt><dd class="text-right tabular-nums {{ $strong ? 'font-semibold' : '' }}">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <p class="mt-4 text-sm text-muted">{{ __("jewel.$part.note") }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
