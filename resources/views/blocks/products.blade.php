@php
    $q = \App\Models\Product::active()->with('activePlans');
    if (!empty($d['type']) && $d['type'] !== 'all') $q->where('type', $d['type']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    $items = $q->limit((int) ($d['limit'] ?? 6) ?: 6)->get();
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <x-site.heading :d="$d" />
            @if(!empty($d['show_all_link']))<a href="{{ route('products.index') }}" class="btn btn-ghost btn-sm reveal">{{ __('site.common.view_all') }} →</a>@endif
        </div>
        <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $p)
                @include('site.partials.product-card', ['p' => $p])
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
