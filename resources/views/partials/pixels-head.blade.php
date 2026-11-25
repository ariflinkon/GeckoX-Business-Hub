@php($tr = app(\App\Support\Settings::class)->group('tracking'))
@if(!empty($tr['gtm_id']))
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($tr['gtm_id']));</script>
@endif
@if(!empty($tr['ga4_id']) || !empty($tr['google_ads_id']))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $tr['ga4_id'] ?: $tr['google_ads_id'] }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());
@if(!empty($tr['ga4_id']))gtag('config',@json($tr['ga4_id']));@endif
@if(!empty($tr['google_ads_id']))gtag('config',@json($tr['google_ads_id']));@endif
</script>
@endif
@if(!empty($tr['meta_pixel_id']))
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init',@json($tr['meta_pixel_id']));fbq('track','PageView');</script>
@endif
@if(!empty($tr['tiktok_pixel_id']))
<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=r+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
ttq.load(@json($tr['tiktok_pixel_id']));ttq.page();}(window,document,'ttq');</script>
@endif
<script>
/* One call fires the event on every connected platform. */
window.gxTrack=function(name,data,id){data=data||{};
 try{if(window.fbq){id?fbq('track',name,data,{eventID:id}):fbq('track',name,data);}}catch(e){}
 try{if(window.ttq){var m={Purchase:'CompletePayment',Lead:'SubmitForm',InitiateCheckout:'InitiateCheckout',ViewContent:'ViewContent',Contact:'Contact'};ttq.track(m[name]||name,data,id?{event_id:id}:undefined);}}catch(e){}
 try{if(window.gtag){var g={Purchase:'purchase',Lead:'generate_lead',InitiateCheckout:'begin_checkout',ViewContent:'view_item',Contact:'contact'};gtag('event',g[name]||name,{value:data.value,currency:data.currency,transaction_id:id});
  @if(!empty($tr['google_ads_id']) && !empty($tr['google_ads_purchase_label']))if(name==='Purchase')gtag('event','conversion',{send_to:@json($tr['google_ads_id'].'/'.$tr['google_ads_purchase_label']),value:data.value,currency:data.currency,transaction_id:id});@endif
  @if(!empty($tr['google_ads_id']) && !empty($tr['google_ads_lead_label']))if(name==='Lead')gtag('event','conversion',{send_to:@json($tr['google_ads_id'].'/'.$tr['google_ads_lead_label'])});@endif
 }}catch(e){}
 try{window.dataLayer&&dataLayer.push(Object.assign({event:'gx_'+name.toLowerCase(),event_id:id},data));}catch(e){}
};
</script>
@if(!empty($tr['head_code'])){!! $tr['head_code'] !!}@endif
