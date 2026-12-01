<div class="pt-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="pt-table">
            <thead><tr><th>{{ __('portal.col.order') }}</th><th>{{ __('portal.col.item') }}</th><th>{{ __('portal.col.amount') }}</th><th>{{ __('portal.col.status') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($orders as $o)
                <tr>
                    <td><span class="font-mono text-sm font-semibold">{{ $o->number }}</span><span class="block text-xs text-muted">{{ bn_digits($o->created_at->translatedFormat('d M Y')) }}</span></td>
                    <td class="text-sm">{{ $o->plan?->product?->tr('name') ?? $o->item_name }}@if($o->plan)<span class="block text-xs text-muted">{{ $o->plan->tr('name') }}@if($o->is_renewal) · {{ __('portal.renew') }}@endif</span>@endif</td>
                    <td class="whitespace-nowrap text-sm font-semibold">{{ money($o->amount) }}</td>
                    <td><span class="pt-badge {{ $o->isPaid() ? 'pt-badge-active' : (in_array($o->payment_status, ['failed', 'cancelled', 'refunded'], true) ? 'pt-badge-expired' : 'pt-badge-expiring') }}">{{ __('site.order.statuses.'.$o->payment_status) }}</span></td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ $o->statusUrl() }}" class="btn btn-ghost btn-sm">{{ __('portal.view') }}</a>
                        @if($o->isPaid() && ($dl = $o->downloadUrl()))<a href="{{ $dl }}" class="btn btn-dark btn-sm" target="_blank" rel="noopener">{{ __('portal.download_short') }} ↓</a>@endif
                        @if($o->isPaid())<a href="{{ $o->invoiceUrl() }}" class="btn btn-ghost btn-sm" target="_blank">{{ __('portal.invoice') }}</a>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
