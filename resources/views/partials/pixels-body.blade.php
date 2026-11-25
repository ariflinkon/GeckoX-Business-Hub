@if($gtm = setting('tracking.gtm_id'))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtm }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
@if($code = setting('tracking.body_code')){!! $code !!}@endif
