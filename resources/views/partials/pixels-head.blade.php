@php($tr = app(\App\Support\Settings::class)->group('tracking'))
@php($gxEvents = collect(\App\Support\TrackEvents::MAP)->filter(fn ($r, $n) => \App\Support\TrackEvents::enabled($n))->map(fn ($r) => array_slice($r, 1))->all())
@php($gxMetaStandard = \App\Support\TrackEvents::META_STANDARD)
{{-- Ad and analytics scripts load after the page: on the visitor's first scroll, tap or key press, or a few seconds after load.
     Events fired before that are queued by the platforms' own stubs, so nothing is lost; the server-side events cover the rest. --}}
<script>(function(w,d){var q=[],done=false;w.gxScript=function(src){var s=d.createElement('script');s.async=true;s.src=src;d.head.appendChild(s)};
w.gxLater=function(f){done?f():q.push(f)};function go(){if(done)return;done=true;q.forEach(function(f){try{f()}catch(e){}});q=[]}
['scroll','pointerdown','keydown','touchstart'].forEach(function(e){w.addEventListener(e,go,{once:true,passive:true})});
w.addEventListener('load',function(){setTimeout(go,{{ (int) ($tr['delay_ms'] ?? 3500) }})})})(window,document);</script>
@if(!empty($tr['gtm_id']))
<script>window.dataLayer=window.dataLayer||[];dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});gxLater(function(){gxScript('https://www.googletagmanager.com/gtm.js?id='+@json($tr['gtm_id']))});</script>
@endif
@if(!empty($tr['ga4_id']) || !empty($tr['google_ads_id']))
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gxLater(function(){gxScript('https://www.googletagmanager.com/gtag/js?id='+@json($tr['ga4_id'] ?: $tr['google_ads_id']))});
@if(!empty($tr['ga4_id']))gtag('config',@json($tr['ga4_id']));@endif
@if(!empty($tr['google_ads_id']))gtag('config',@json($tr['google_ads_id']));@endif
</script>
@endif
@if(!empty($tr['meta_pixel_id']))
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];gxLater(function(){gxScript(v)})}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init',@json($tr['meta_pixel_id']));fbq('track','PageView');</script>
@endif
@if(!empty($tr['tiktok_pixel_id']))
<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};gxLater(function(){gxScript(r+"?sdkid="+e+"&lib="+t)})};
ttq.load(@json($tr['tiktok_pixel_id']));ttq.page();}(window,document,'ttq');</script>
@endif
<script>
/* One call fires the event on every connected platform, each with its own names and parameters (App\Support\TrackEvents). */
(function(w){var M=@json($gxEvents),S=@json($gxMetaStandard);
function clean(o){Object.keys(o).forEach(function(k){if(o[k]===undefined||o[k]===null||o[k]===''||(Array.isArray(o[k])&&!o[k].length))delete o[k]});return o}
function items(d){return d.contents||[]}
w.gxTrack=function(name,data,id){var d=data||{},m=M[name];if(!m)return;
 try{if(w.fbq&&m[0]){var f=clean({value:d.value,currency:d.currency,content_ids:d.content_ids,content_name:d.content_name,content_type:d.content_type,content_category:d.content_category,num_items:d.num_items,search_string:d.search_string,status:d.status,predicted_ltv:d.predicted_ltv,order_id:d.order_id,
   contents:items(d).map(function(i){return {id:i.id,quantity:i.quantity||1,item_price:i.item_price}})});
   fbq(S.indexOf(m[0])>-1?'track':'trackCustom',m[0],f,id?{eventID:id}:undefined);}}catch(e){}
 try{if(w.ttq&&m[1]){ttq.track(m[1],clean({value:d.value,currency:d.currency,content_type:'product',query:d.search_string,description:d.content_name,order_id:d.order_id,
   contents:items(d).map(function(i){return clean({content_id:i.id,content_name:i.name,content_category:i.category,quantity:i.quantity||1,price:i.item_price})})}),id?{event_id:id}:undefined);}}catch(e){}
 try{if(w.gtag&&m[2]){gtag('event',m[2],clean({currency:d.currency,value:d.value,transaction_id:m[2]==='purchase'||m[2]==='refund'?(d.order_id||id):undefined,item_list_name:m[2]==='view_item_list'?d.content_category:undefined,
   search_term:d.search_string,method:d.method,payment_type:d.payment_type,contact_method:name==='Contact'?d.content_name:undefined,
   items:items(d).map(function(i){return clean({item_id:i.id,item_name:i.name,item_category:i.category,item_variant:i.variant,item_brand:i.brand,price:i.item_price,quantity:i.quantity||1})})}));
  @if(!empty($tr['google_ads_id']) && !empty($tr['google_ads_purchase_label']))if(name==='Purchase')gtag('event','conversion',{send_to:@json($tr['google_ads_id'].'/'.$tr['google_ads_purchase_label']),value:d.value,currency:d.currency,transaction_id:d.order_id||id});@endif
  @if(!empty($tr['google_ads_id']) && !empty($tr['google_ads_lead_label']))if(name==='Lead')gtag('event','conversion',{send_to:@json($tr['google_ads_id'].'/'.$tr['google_ads_lead_label'])});@endif
 }}catch(e){}
 try{w.dataLayer&&dataLayer.push(Object.assign({event:'gx_'+name.toLowerCase(),event_id:id},d));}catch(e){}
};
/* Taps on phone, WhatsApp and e-mail links, and buy buttons that carry their own event. */
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a,button');if(!a)return;
 if(a.dataset.gxEvent){try{gxTrack(a.dataset.gxEvent,JSON.parse(a.dataset.gxData||'{}'))}catch(x){}return}
 var h=(a.getAttribute('href')||'').toLowerCase();var k=h.indexOf('tel:')===0?'phone':h.indexOf('mailto:')===0?'email':/wa\.me|whatsapp\.com|^whatsapp:/.test(h)?'whatsapp':h.indexOf('m.me/')>-1||h.indexOf('messenger.com')>-1?'messenger':null;
 if(k)gxTrack('Contact',{content_name:k});},true);
})(window);
</script>
@if(!empty($tr['head_code'])){!! $tr['head_code'] !!}@endif
