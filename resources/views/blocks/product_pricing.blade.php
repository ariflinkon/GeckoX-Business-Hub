{{-- This product's plans. With "Buy on this page" the buttons open the order form further down. --}}
@if($product)
<x-site.section :d="$d + ['anchor' => 'pricing']" class="scroll-mt-20">
    <div class="container-x">
        <x-site.heading :d="$d + ['eyebrow' => ['en' => __('site.pages.pricing', [], 'en'), 'bn' => __('site.pages.pricing', [], 'bn')], 'heading' => ['en' => 'Simple plans. Cancel anytime.', 'bn' => 'সহজ প্ল্যান। যখন খুশি বন্ধ করুন।']]" align="center" />
        @if(\App\Services\ToolPrices::waiting($product))
            <p class="mx-auto mt-10 max-w-xl text-center text-muted">{{ __('site.checkout.waiting') }}</p>
            <p class="mt-6 text-center"><a href="{{ $product->enquiryUrl() }}" class="btn btn-dark">{{ __('site.checkout.waiting_button') }} <span class="gx-arrow" aria-hidden="true">→</span></a></p>
        @elseif($product->activePlans->isEmpty())
            <p class="mt-10 text-center text-muted">{{ __('site.checkout.unavailable') }}</p>
        @else
            @include('site.partials.plans', ['product' => $product, 'buyHere' => !empty($d['buy_here']) && !empty($checkout)])
        @endif
    </div>
</x-site.section>
@endif
