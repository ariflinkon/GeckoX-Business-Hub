@php
    $paidOn = $order->paid_at ?? $order->created_at;
    $subtotal = (float) ($order->subtotal ?? $order->amount);
    $total = $subtotal - (float) $order->discount;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('site.invoice.title') }} {{ $order->number }}</title>
    @include('partials.theme')
    <style>
        body{font-family:var(--gx-font-body);color:#111;background:#fff;margin:0}
        .wrap{max-width:780px;margin:0 auto;padding:48px 24px}
        table{width:100%;border-collapse:collapse;font-size:15px}
        th,td{text-align:left;padding:10px 0;border-bottom:1px solid #ddd;vertical-align:top}
        th:last-child,td:last-child{text-align:right}
        .muted{color:#666}
        .print{display:inline-block;margin-top:28px;padding:10px 16px;border:1px solid #111;border-radius:4px;background:#fff;font:inherit;cursor:pointer}
        @media print{.print{display:none}.wrap{padding:0}}
    </style>
</head>
<body>
<div class="wrap">
    <div style="display:flex;justify-content:space-between;gap:24px;align-items:flex-start">
        <div>
            <div style="font-family:var(--gx-font-display);font-size:26px;font-weight:700">{{ t(setting('general.site_name')) ?: 'GeckoX' }}</div>
            <div class="muted" style="margin-top:6px;font-size:14px;line-height:1.6">
                {{ t(setting('general.address')) }}<br>
                {{ setting('general.email') }} @if($p = setting('general.phone')) · {{ $p }}@endif
                @if($r = setting('general.company_reg'))<br>{{ __('site.invoice.reg') }}: {{ $r }}@endif
                @if($b = setting('general.basis_member'))<br>{{ __('site.invoice.basis') }}: {{ $b }}@endif
            </div>
        </div>
        <div style="text-align:right">
            <div style="font-size:22px;font-weight:700">{{ __('site.invoice.title') }}</div>
            <div class="muted" style="font-size:14px;margin-top:6px">#{{ $order->number }}<br>{{ $paidOn->format('d M Y') }}</div>
            <div style="margin-top:8px;font-weight:600">{{ $order->isPaid() ? __('site.order.statuses.paid') : __('site.order.statuses.'.$order->payment_status) }}</div>
        </div>
    </div>

    <div style="margin-top:36px">
        <div class="muted" style="font-size:13px">{{ __('site.invoice.bill_to') }}</div>
        <div style="margin-top:4px;line-height:1.6">{{ $order->customer_name }}@if($order->company)<br>{{ $order->company }}@endif<br>{{ $order->email }} · {{ $order->phone }}</div>
    </div>

    <table style="margin-top:28px">
        <thead><tr><th>{{ __('site.invoice.item') }}</th><th>{{ __('site.invoice.amount') }}</th></tr></thead>
        <tbody>
            <tr><td>@if($order->plan){{ $order->plan->product?->tr('name') ?? $order->item_name }} — {{ $order->plan->tr('name') }}@else{{ $order->item_name }}@endif<div class="muted" style="font-size:13px">{{ $order->plan ? __('site.period_name.'.$order->plan->billing_period) : '' }}</div></td><td>{{ money($subtotal) }}</td></tr>
            @if((float) $order->discount > 0)<tr><td>{{ __('site.order.discount') }} ({{ $order->coupon_code }})</td><td>−{{ money($order->discount) }}</td></tr>@endif
            <tr><td><strong>{{ __('site.checkout.total') }}</strong></td><td><strong>{{ money($total) }}</strong></td></tr>
            <tr><td>{{ __('site.invoice.paid') }} @if($order->payment_method)<span class="muted">({{ strtoupper($order->manual_method ?: $order->payment_method) }}@if($order->gateway_txn_id ?: $order->manual_trx) · {{ $order->gateway_txn_id ?: $order->manual_trx }}@endif)</span>@endif</td><td>{{ $order->isPaid() ? money($order->amount) : money(0) }}</td></tr>
            @if((float) $order->balance_due > 0)<tr><td>{{ __('site.order.balance_due') }}</td><td>{{ money($order->balance_due) }}</td></tr>@endif
        </tbody>
    </table>
    <p class="muted" style="margin-top:28px;font-size:13px">{{ __('site.invoice.note') }}</p>
    <button class="print" onclick="window.print()">{{ __('site.invoice.print') }}</button>
</div>
</body>
</html>
