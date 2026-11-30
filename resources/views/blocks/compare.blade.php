{{-- Comparison table: our column is a deep-green band running through the rows; the others are plain text. --}}
@php
    $rows = collect($d['rows'] ?? [])->filter(fn ($r) => t($r['label'] ?? null));
    $cols = ['us' => t($d['col_us'] ?? null) ?: 'GeckoX', 'a' => t($d['col_a'] ?? null), 'b' => t($d['col_b'] ?? null)];
    $cols = array_filter($cols);
    $word = ['yes' => __('site.compare.yes'), 'partly' => __('site.compare.partly'), 'no' => __('site.compare.no')];
@endphp
@if($rows->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.section-head :d="$d" />
        <div class="reveal mt-12 overflow-x-auto">
            <table class="w-full min-w-[340px] border-collapse text-left">
                <thead>
                    <tr>
                        <th scope="col" class="w-[46%] pb-4 align-bottom text-[13px] font-semibold text-muted sm:w-auto"><span class="sr-only">{{ t($d['heading'] ?? null) }}</span></th>
                        @foreach($cols as $k => $label)
                            <th scope="col" class="px-2 pb-4 text-center align-bottom font-display text-[15px] font-semibold sm:px-4 sm:text-[17px] {{ $k === 'us' ? 'band-leaf rounded-t-2xl pt-5' : 'text-ink/70' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $r)
                        <tr class="border-t border-line">
                            <th scope="row" class="py-4 pr-3 text-[14.5px] font-medium leading-snug text-ink sm:py-5 sm:text-[16px]">{{ t($r['label']) }}</th>
                            @foreach(array_keys($cols) as $k)
                                @php($v = $r[$k] ?? 'no')
                                <td class="px-2 py-4 text-center sm:px-4 sm:py-5 {{ $k === 'us' ? 'band-leaf' : '' }} {{ $k === 'us' && $loop->parent->last ? 'rounded-b-2xl' : '' }}">
                                    @if($v === 'yes')
                                        <x-site.icon name="check-circle" class="mx-auto h-6 w-6 {{ $k === 'us' ? 'text-spark' : 'text-primary' }}" />
                                    @elseif($v === 'partly')
                                        <span class="text-[12.5px] font-medium text-muted sm:text-[13.5px]">{{ $word['partly'] }}</span>
                                    @else
                                        <span class="mx-auto block h-px w-4 bg-ink/35" aria-hidden="true"></span>
                                    @endif
                                    <span class="sr-only">{{ $word[$v] ?? '' }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($n = t($d['note'] ?? null))<p class="reveal mt-6 max-w-2xl text-[14px] leading-relaxed text-muted">{{ $n }}</p>@endif
        @if(!empty($d['button_label']) && t($d['button_label']))
            <div class="reveal mt-9"><x-site.button :label="$d['button_label']" :url="$d['button_url'] ?? '/contact'" variant="primary" /></div>
        @endif
    </div>
</x-site.section>
@endif
