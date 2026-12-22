{{-- A made-up result, always labelled as an example. --}}
<x-site.section :d="$d + ['background' => 'deep']">
    <div class="container-x grid grid-cols-1 gap-10 lg:grid-cols-[1fr_1.35fr] lg:items-center">
        <div class="reveal">
            <h2 class="font-display text-3xl font-semibold leading-tight text-ink sm:text-4xl" style="letter-spacing:-.03em">{{ __('tenders.sample_title') }}</h2>
            <p class="mt-5 max-w-md leading-relaxed text-muted">{{ __('tenders.sample_text') }}</p>
        </div>
        <div class="theme-scope reveal rounded-[12px] bg-paper p-5 text-ink sm:p-7" style="--d:120ms">
            <div class="flex items-start justify-between gap-4">
                <p class="font-semibold">{{ __('tenders.sample_tender') }}</p>
                <span class="shrink-0 rounded-[5px] bg-spark px-2 py-1 text-xs font-semibold leading-none text-dark">{{ __('tenders.sample') }}</span>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-[13px] sm:text-sm">
                    <thead class="text-xs text-muted"><tr>@foreach(__('tenders.sample_columns') as $c)<th class="border-b border-line py-2.5 pr-2 sm:pr-3 font-medium">{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach(__('tenders.sample_rows') as [$name, $asks, $has, $result, $met])
                        <tr><td class="border-b border-line py-3 pr-2 sm:pr-3 font-medium">{{ $name }}</td><td class="border-b border-line py-3 pr-2 sm:pr-3 sm:whitespace-nowrap">{{ $asks }}</td><td class="border-b border-line py-3 pr-2 sm:pr-3 sm:whitespace-nowrap">{{ $has }}</td>
                            <td class="border-b border-line py-3 font-semibold sm:whitespace-nowrap {{ $met ? 'text-primary' : 'text-red-700' }}">{{ $result }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-sm text-muted">{{ __('tenders.sample_note') }}</p>
        </div>
    </div>
    <p class="container-x mt-8 text-xs text-muted">{{ __('tenders.disclaimer') }}</p>
</x-site.section>
