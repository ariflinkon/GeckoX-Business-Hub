{{-- Before / after: the customer's problems today on the left, what changes on the right. --}}
@php
    $problems = collect($d['problems'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter()->values();
    $solutions = collect($d['solutions'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter()->values();
@endphp
@if($problems->isNotEmpty() || $solutions->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-12 grid gap-1.5 rounded-[28px] bg-surface p-1.5 sm:gap-2 sm:p-2 md:grid-cols-2">
            <div class="reveal rounded-[22px] bg-paper p-6 md:p-8">
                <p class="flex items-center gap-2.5 text-sm font-semibold text-muted"><span class="h-2 w-2 rounded-full bg-ink/25"></span>{{ t($d['before_label'] ?? null) ?: (is_bn() ? 'এখন' : 'Today') }}</p>
                <ul class="mt-5">
                    @foreach($problems as $p)
                        <li class="flex items-start gap-3 border-t border-line py-3.5 text-[15.5px] text-muted first:border-t-0">
                            <svg class="mt-[3px] h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m4.5 4.5 7 7m0-7-7 7"/></svg>{{ $p }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="reveal band-pine rounded-[22px] p-6 md:p-8" style="--d:100ms">
                <p class="flex items-center gap-2.5 text-sm font-semibold text-spark"><span class="h-2 w-2 rounded-full bg-spark"></span>{{ t($d['after_label'] ?? null) ?: ($product?->tr('name') ?? '') }}</p>
                <ul class="mt-5">
                    @foreach($solutions as $p)
                        <li class="flex items-start gap-3 border-t border-line py-3.5 text-[15.5px] text-ink first:border-t-0">
                            <svg class="mt-[3px] h-4 w-4 shrink-0 text-spark" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7"/></svg>{{ $p }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-site.section>
@endif
