@if(!empty($product?->faqs))
    @include('blocks.faq', ['d' => $d + ['heading' => ['en' => __('site.pages.faq', [], 'en'), 'bn' => __('site.pages.faq', [], 'bn')], 'items' => $product->faqs]])
@endif
