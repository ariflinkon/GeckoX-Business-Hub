<!doctype html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $subject }}</title>
<style>
body{margin:0;background:{{ setting('theme.surface', '#F7F9F2') }};font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,'Noto Sans Bengali',sans-serif;color:{{ setting('theme.ink', '#0B0D0C') }}}
.wrap{max-width:600px;margin:0 auto;padding:28px 16px}
.brand{font-weight:700;font-size:18px;letter-spacing:-.02em;padding:0 4px 18px}
.card{background:#fff;border-radius:18px;padding:32px 28px}
.card h1,.card h2{line-height:1.25;margin:0 0 14px}
.card h1{font-size:24px}.card h2{font-size:20px}.card h3{font-size:17px;margin:20px 0 8px}
.card p,.card li{line-height:1.7;font-size:15px}
.card p{margin:0 0 14px}
.card a{color:{{ setting('theme.primary', '#2A4E45') }}}
.card img{max-width:100%;height:auto;border-radius:12px}
.card blockquote{margin:16px 0;padding:4px 0 4px 16px;border-left:3px solid {{ setting('theme.primary', '#2A4E45') }};color:{{ setting('theme.muted', '#5A625F') }}}
.foot{color:{{ setting('theme.muted', '#5A625F') }};font-size:12px;line-height:1.6;text-align:center;padding:18px 12px 0}
.foot a{color:inherit}
</style></head>
<body>
@if($preheader)<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $preheader }}</div>@endif
<div class="wrap">
    <div class="brand">{{ t(setting('general.site_name'), $locale) }}</div>
    <div class="card">{!! $body !!}</div>
    <div class="foot">
        {{ t(setting('general.site_name'), $locale) }} · {{ t(setting('general.address'), $locale) }}<br>
        @if($locale === 'bn')
            আপনি আমাদের তালিকায় আছেন বলে এই ইমেইল পেয়েছেন। <a href="{{ $unsubscribe }}">আর ইমেইল চাই না</a>
        @else
            You get this because you are on our list. <a href="{{ $unsubscribe }}">Unsubscribe</a>
        @endif
    </div>
</div>
@if($pixel)<img src="{{ $pixel }}" width="1" height="1" alt="" style="display:block;border:0;width:1px;height:1px">@endif
</body></html>
