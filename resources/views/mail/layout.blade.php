<!doctype html>
<html lang="{{ $locale ?? 'en' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width">
<style>
body{margin:0;background:{{ setting('theme.surface', '#F7F9F2') }};font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,'Noto Sans Bengali',sans-serif;color:{{ setting('theme.ink', '#0B0D0C') }}}
.wrap{max-width:560px;margin:0 auto;padding:32px 16px}
.card{background:#fff;border:1px solid {{ setting('theme.line', '#E5E8E3') }};border-radius:16px;padding:28px}
h1{font-size:20px;margin:0 0 12px}
p{line-height:1.65;font-size:15px;margin:0 0 14px}
table{width:100%;border-collapse:collapse;font-size:14px}
td{padding:8px 0;border-bottom:1px solid #eee;vertical-align:top}
td:first-child{color:{{ setting('theme.muted', '#5A625F') }};width:38%}
.key{font-family:Consolas,Menlo,monospace;font-size:15px;background:{{ setting('theme.surface', '#F7F9F2') }};border:1px dashed {{ setting('theme.primary', '#2A4E45') }};padding:12px;border-radius:8px;word-break:break-all;margin:8px 0 16px}
.btn{display:inline-block;background:{{ setting('theme.ink', '#0B0D0C') }};color:#fff !important;text-decoration:none;padding:11px 18px;border-radius:999px;font-weight:600}
.foot{color:{{ setting('theme.muted', '#5A625F') }};font-size:12px;text-align:center;margin-top:18px}
</style></head>
<body><div class="wrap"><div class="card">@yield('body')</div>
<div class="foot">{{ t(setting('general.site_name')) }} · {{ setting('general.email') }}</div></div></body></html>
