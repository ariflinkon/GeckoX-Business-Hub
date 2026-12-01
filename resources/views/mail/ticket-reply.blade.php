@extends('mail.layout')
@section('body')
<p>{{ __('portal.support.mail_intro', ['number' => $t->number], $l) }}</p>
<div style="border-left:3px solid #2A4E45;padding:4px 0 4px 14px;margin:16px 0;white-space:pre-line">{{ $m->body }}</div>
<p style="margin-top:20px"><a class="btn" href="{{ route('portal.support.show', $t) }}">{{ __('portal.support.mail_button', [], $l) }}</a></p>
<p style="font-size:12px;color:#7a817b;margin-top:18px">{{ __('portal.support.mail_note', [], $l) }}</p>
@endsection
