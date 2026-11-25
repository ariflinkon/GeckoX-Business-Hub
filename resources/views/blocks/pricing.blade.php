@php
    $product = !empty($d['product_id']) ? \App\Models\Product::with('activePlans')->find($d['product_id']) : null;
@endphp
@if($product && $product->activePlans->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" :align="'center'" />
        @include('site.partials.plans', ['product' => $product])
    </div>
</x-site.section>
@endif
