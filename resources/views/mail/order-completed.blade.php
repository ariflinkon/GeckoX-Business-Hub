@extends('mail.layout', ['locale' => $order->locale])
@section('body')
@php
    app()->setLocale($order->locale ?: 'bn');
    $product = $order->product ?? $order->plan?->product;
    $download = $order->downloadUrl();
    $note = $product ? $product->tr('download_note') : null;
    $licensed = $product ? $product->sellsLicense() : (bool) $order->plan?->requires_license;
    $portal = $order->user?->magicLoginUrl($order->license_key ? 'portal.licenses' : 'portal.orders');
@endphp
<h1>{{ __('site.mail.thanks', ['name' => $order->customer_name]) }}</h1>
<p>{{ __('site.mail.order_paid', ['item' => $order->item_name]) }}</p>
@if($download)
<p style="margin:22px 0 6px"><strong>{{ __('site.mail.download_title') }}</strong></p>
<p style="margin:0 0 10px">{{ __('site.mail.download_text') }}</p>
<p style="margin:0 0 8px"><a class="btn" href="{{ $download }}" style="background:{{ setting('theme.primary', '#2A4E45') }}">{{ __('site.mail.download_button') }} ↓</a></p>
@if($note)<p style="font-size:14px;line-height:1.6;white-space:pre-line;margin:10px 0 18px">{{ $note }}</p>@endif
@endif
@if($licensed && ! $order->isService())
@if($order->license_key)
<p><strong>{{ __('site.order.license_key') }}</strong></p>
<div class="key">{{ $order->license_key }}</div>
@else
<p>{{ __('site.order.license_pending') }}</p>
@endif
@endif
<table>
<tr><td>{{ __('site.order.number') }}</td><td>{{ $order->number }}</td></tr>
<tr><td>{{ __('site.order.amount') }}</td><td>{{ money($order->amount, $order->currency) }}</td></tr>
@if($order->license_expires_at)<tr><td>{{ __('site.order.valid_until') }}</td><td>{{ $order->license_expires_at->translatedFormat('d M Y') }}</td></tr>@endif
</table>
@if($portal)
<p style="margin:22px 0 6px"><strong>{{ __('site.mail.portal_title') }}</strong></p>
<p style="margin:0 0 10px">{{ __('site.mail.portal_text') }}</p>
<p style="margin:0"><a class="btn" href="{{ $portal }}">{{ __('site.mail.portal_button') }} →</a></p>
<p style="font-size:12.5px;color:#5e6660;margin-top:8px">{{ __('site.mail.portal_note') }}</p>
@else
<p style="margin-top:20px"><a class="btn" href="{{ $order->statusUrl() }}">{{ __('site.order.view') }}</a></p>
@endif
<p style="font-size:13px;color:#5e6660;margin-top:18px">{{ __('site.mail.help', ['email' => setting('general.support_email')]) }}</p>
@endsection
