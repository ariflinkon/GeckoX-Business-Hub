@extends('mail.layout')
@section('body')
@php($bn = ($locale ?? 'en') === 'bn')
<h1>{{ $heading }}</h1>
<p>{!! nl2br(e($text)) !!}</p>
<table>
    <tr><td>{{ $bn ? 'প্রোডাক্ট' : 'Product' }}</td><td><strong>{{ $cart->plan->product->tr('name', $locale) }}</strong></td></tr>
    <tr><td>{{ $bn ? 'প্ল্যান' : 'Plan' }}</td><td>{{ $cart->plan->tr('name', $locale) }}</td></tr>
    <tr><td>{{ $bn ? 'দাম' : 'Price' }}</td><td>{{ money((float) $cart->amount) }}</td></tr>
</table>
@if($coupon)<p style="margin-top:16px">{{ $bn ? "কোড {$coupon} লিংক খুললেই বসে যাবে।" : "Code {$coupon} is applied when you open the link." }}</p>@endif
<p style="margin-top:20px"><a class="btn" href="{{ $link }}">{{ $bn ? 'অর্ডার শেষ করুন' : 'Complete my order' }}</a></p>
<p style="font-size:12px;color:#7a817b;margin-top:22px">{{ $bn ? 'এই অর্ডার নিয়ে আর রিমাইন্ডার চান না?' : 'No more reminders about this order?' }} <a href="{{ $cart->stopUrl() }}" style="color:#7a817b">{{ $bn ? 'বন্ধ করুন' : 'Stop them' }}</a></p>
@endsection
