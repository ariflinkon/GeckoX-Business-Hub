@extends('mail.layout', ['locale' => $order->locale])
@section('body')
@php(app()->setLocale($order->locale))
<h1>{{ __('site.mail.thanks', ['name' => $order->customer_name]) }}</h1>
<p>{{ __('site.mail.order_paid', ['item' => $order->item_name]) }}</p>
@if($order->license_key)
<p><strong>{{ __('site.order.license_key') }}</strong></p>
<div class="key">{{ $order->license_key }}</div>
@else
<p>{{ __('site.order.license_pending') }}</p>
@endif
<table>
<tr><td>{{ __('site.order.number') }}</td><td>{{ $order->number }}</td></tr>
<tr><td>{{ __('site.order.amount') }}</td><td>{{ money($order->amount, $order->currency) }}</td></tr>
@if($order->license_expires_at)<tr><td>{{ __('site.order.valid_until') }}</td><td>{{ $order->license_expires_at->translatedFormat('d M Y') }}</td></tr>@endif
</table>
<p style="margin-top:20px"><a class="btn" href="{{ $order->statusUrl() }}">{{ __('site.order.view') }}</a></p>
<p style="font-size:13px;color:#5e6660">{{ __('site.mail.help', ['email' => setting('general.support_email')]) }}</p>
@endsection
