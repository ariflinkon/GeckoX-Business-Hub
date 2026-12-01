@php
    $q = \App\Models\Product::active()->with('activePlans');
    if (!empty($d['type']) && $d['type'] !== 'all') $q->where('type', $d['type']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    $items = $q->limit((int) ($d['limit'] ?? 6) ?: 6)->get();
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.section-head :d="$d" :href="!empty($d['show_all_link']) ? route('products.index') : null" />
        <div class="mt-12 grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $p)
                @include('site.partials.product-card', ['p' => $p])
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
