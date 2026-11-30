{{-- Site-wide structured data from Admin → Settings; pages push their own (Product, Service, breadcrumbs). --}}
{!! \App\Support\Seo::script(\App\Support\Seo::organization(), \App\Support\Seo::website()) !!}
