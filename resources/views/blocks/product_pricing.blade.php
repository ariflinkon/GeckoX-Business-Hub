{{-- This product's plans. With "Buy on this page" the buttons open the order form further down. --}}
{{-- On a page of its own (not the product page) the block names its product by the licence code, and only shows once that is on sale. --}}
@php
    $product ??= empty($d['license_product_code']) ? null : \App\Models\Product::where('license_product_code', $d['license_product_code'])->where('is_active', true)->with('activePlans')->first();
    $choose = $product ? config("tools.$product->license_product_code.choose") : null;
    if ($choose) {
        $asked = fn (string $name, array $all, string $else) => in_array(request()->query($name), $all, true) ? request()->query($name) : $else;
        $kind = in_array($d['kind'] ?? null, $choose['kinds'], true) ? $d['kind'] : $asked('kind', $choose['kinds'], $choose['kind']);
        $size = $asked('size', $choose['sizes'], $choose['size']);
        $chosenPlans = $product->activePlans->filter(fn ($p) => str_starts_with((string) $p->license_plan, "$kind-") && ($p->is_trial || str_ends_with((string) $p->license_plan, "-$size")))->values();
        $words = fn (string $key) => __("tools.$product->license_product_code.$key");
    }
@endphp
@if($product)
<x-site.section :d="$d + ['anchor' => 'pricing']" class="scroll-mt-20">
    <div class="container-x">
        <x-site.heading :d="$d + ['eyebrow' => ['en' => __('site.pages.pricing', [], 'en'), 'bn' => __('site.pages.pricing', [], 'bn')], 'heading' => ['en' => 'Simple plans. Cancel anytime.', 'bn' => 'সহজ প্ল্যান। যখন খুশি বন্ধ করুন।']]" align="center" />
        @if(\App\Services\ToolPrices::waiting($product))
            @include('site.partials.plans-waiting')
        @elseif($product->activePlans->isEmpty())
            <p class="mt-10 text-center text-muted">{{ __('site.checkout.unavailable') }}</p>
        @else
            @if($choose)
                @if(empty($d['kind']))
                    <nav class="mt-8 flex justify-center" aria-label="{{ $words('kind') }}"><div class="gx-seg">
                        @foreach($choose['kinds'] as $k)<a href="?{{ http_build_query(['kind' => $k, 'size' => $size]) }}#pricing" rel="nofollow" aria-pressed="{{ $k === $kind ? 'true' : 'false' }}">{{ $words("kinds.$k") }}</a>@endforeach
                    </div></nav>
                @endif
                <nav class="mt-4 flex justify-center" aria-label="{{ $words('size') }}"><div class="gx-seg gx-seg-sm">
                    @foreach($choose['sizes'] as $s)<a href="?{{ http_build_query(['kind' => $kind, 'size' => $s]) }}#pricing" rel="nofollow" aria-pressed="{{ $s === $size ? 'true' : 'false' }}">{{ $words("sizes.$s") }}</a>@endforeach
                </div></nav>
            @endif
            @include('site.partials.plans', ($choose ? ['planList' => $chosenPlans] : []) + ['product' => $product, 'buyHere' => !empty($d['buy_here']) && !empty($checkout)])
        @endif
    </div>
</x-site.section>
@endif
