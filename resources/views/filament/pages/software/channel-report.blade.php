@php($page = \App\Filament\Resources\Software\Pages\ChannelReport::class)
@php($names = \App\Filament\Resources\Software\Pages\ChannelControl::NAMES)
<x-filament-panels::page>
    @include('filament.pages.software.tender.style')
    <style>.gx-tt .n{text-align:right;font-variant-numeric:tabular-nums}</style>
    @if($problem !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="No report to show">{{ $problem }}</x-filament::section>
    @else
        <x-filament::section heading="By customer and channel" description="The cost is an estimate: the number of messages, or SMS parts, times the price in Channel control when they were sent. What was tried out in Test or failed is counted apart and costs nothing. Share on WhatsApp counts how often the button was used.">
            <x-slot name="afterHeader">
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="month" aria-label="Month">
                    @foreach($months as $value => $label)<option value="{{ $value }}" @selected($value === $shown)>{{ $label }}</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper>
            </x-slot>
            <div class="gx-tt"><table>
                <thead><tr><th>Agency</th><th>Package</th><th>Channel</th><th class="n">Messages</th><th class="n">SMS parts</th><th class="n">Estimated cost</th><th class="n">Test</th><th class="n">Failed</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr><td>{{ $row['agency'] }}<br><span style="opacity:.65">{{ $row['owner'] }}</span></td><td>{{ ucfirst((string) $row['plan']) }}</td><td>{{ $names[$row['channel']] ?? $row['channel'] }}</td>
                            <td class="n">{{ number_format($row['messages']) }}</td><td class="n">{{ $row['channel'] === 'sms' ? number_format($row['parts']) : '' }}</td><td class="n">{{ $row['channel'] === 'share' ? '' : $page::taka($row['cost']) }}</td><td class="n">{{ number_format($row['test']) }}</td><td class="n">{{ number_format($row['failed']) }}</td></tr>
                    @empty
                        <tr><td colspan="8">No messages in this month.</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        @foreach($totals as $channel => $total)<tr><td colspan="2">@if($loop->first)<strong>Together</strong>@endif</td><td>{{ $names[$channel] ?? $channel }}</td><td class="n"><strong>{{ number_format($total['messages']) }}</strong></td><td></td><td class="n"><strong>{{ $channel === 'share' ? '' : $page::taka($total['cost']) }}</strong></td><td colspan="2"></td></tr>@endforeach
                    </tfoot>
                @endif
            </table></div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
