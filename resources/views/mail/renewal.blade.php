@extends('mail.layout')
@section('body')
@php($bn = $l === 'bn')
@if($license->user?->name)<p>{{ $bn ? 'প্রিয় '.$license->user->name.',' : 'Hi '.\Illuminate\Support\Str::words($license->user->name, 1, '').',' }}</p>@endif
<p>{{ $text }}</p>
@if($plans->isNotEmpty())
<table>
    @foreach($plans as $p)
        <tr><td>{{ $p->tr('name', $l) }}</td><td><strong>{{ $prices[$p->id] ?? money($p->renewal_price_bdt ?: $p->price_bdt) }}</strong></td></tr>
    @endforeach
</table>
@endif
<p style="margin-top:20px"><a class="btn" href="{{ $link }}">{{ $bn ? 'এখনই রিনিউ করুন' : 'Renew now' }}</a></p>
<p style="font-size:12px;color:#7a817b;margin-top:18px">{{ $bn ? 'লাইসেন্স আইডি' : 'License ID' }}: {{ $license->license_id }}</p>
@endsection
