@extends('mail.layout')
@section('body')
<p>{{ __('site.quote.mail_hi', ['name' => \Illuminate\Support\Str::words($q->customer_name, 1, '')], $l) }}</p>
<p>{{ __('site.quote.mail_text', [], $l) }}</p>
<table>
    <tr><td>{{ __('site.quote.title', [], $l) }}</td><td><strong>{{ $q->number }}</strong></td></tr>
    <tr><td>{{ __('site.quote.item', [], $l) }}</td><td>{{ $q->title }}</td></tr>
    <tr><td>{{ __('site.quote.total', [], $l) }}</td><td><strong>{{ money($q->total) }}</strong></td></tr>
</table>
@if($q->valid_until)<p style="margin-top:14px">{{ __('site.quote.mail_valid', ['date' => $q->valid_until->format('d M Y')], $l) }}</p>@endif
<p style="margin-top:20px"><a class="btn" href="{{ $q->url() }}">{{ __('site.quote.mail_button', [], $l) }}</a></p>
@endsection
