@extends('mail.layout')
@section('body')
<h1>{{ $title }}</h1>
<table>
@foreach($rows as $label => $value)
<tr><td>{{ $label }}</td><td>{!! nl2br(e(is_array($value) ? json_encode($value) : $value)) !!}</td></tr>
@endforeach
</table>
@if($link)<p style="margin-top:20px"><a class="btn" href="{{ $link }}">Open in admin</a></p>@endif
@endsection
