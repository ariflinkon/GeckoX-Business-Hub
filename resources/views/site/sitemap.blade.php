{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($urls as $u)
  <url>
    <loc>{{ $u['loc'] }}</loc>
@if($u['lastmod'])    <lastmod>{{ $u['lastmod'] }}</lastmod>
@endif
    <xhtml:link rel="alternate" hreflang="en" href="{{ $u['loc'] }}?lang=en"/>
    <xhtml:link rel="alternate" hreflang="bn" href="{{ $u['loc'] }}?lang=bn"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $u['loc'] }}"/>
  </url>
@endforeach
</urlset>
