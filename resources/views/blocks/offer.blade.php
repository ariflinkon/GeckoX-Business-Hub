{{-- Ad landing page: one product (or a chosen few of its plans) with the order form right below. --}}
@if(!empty($offer))
@php
    $product = $offer['product'];
    $checkout = $offer['checkout'];
    $chosen = $checkout['plan'];
    $many = $offer['plans']->count() > 1;
    $cards = $many && ($d['show_plans'] ?? true);
    $here = url()->current();
@endphp
@if($cards)
<x-site.section :d="array_merge($d, ['anchor' => $d['anchor'] ?? 'pricing'])" class="scroll-mt-20">
    <div class="container-x">
        <x-site.heading :d="$d + ['heading' => ['en' => $product->tr('name', 'en'), 'bn' => $product->tr('name', 'bn')]]" align="center" />
        @include('site.partials.plans', ['product' => $product, 'planList' => $offer['plans'], 'buyHere' => true, 'buyBase' => $here])
    </div>
</x-site.section>
@endif
<x-site.section :d="['background' => $cards ? 'paper' : ($d['background'] ?? 'paper'), 'spacing' => $d['spacing'] ?? 'normal', 'anchor' => 'buy']" class="scroll-mt-20" data-buy :data-buy-errors="$errors->any() ? 1 : null">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="eyebrow">{{ $product->tr('name') }}</p>
                <h2 class="mt-3 font-display text-3xl font-semibold text-ink sm:text-4xl" style="letter-spacing:-.035em">{{ t($d['form_heading'] ?? null) ?: (! $cards ? t($d['heading'] ?? null) : null) ?: __('site.checkout.title') }}</h2>
                @if(! $cards && ($sub = t($d['subheading'] ?? null)))<p class="mt-3 max-w-2xl text-muted">{{ $sub }}</p>@endif
            </div>
            @if($many && ! $cards)
                <nav class="gx-seg" aria-label="{{ __('site.pages.packages') }}">
                    @foreach($offer['plans'] as $p)
                        <a href="{{ $here }}?plan={{ $p->id }}#buy" aria-pressed="{{ $p->id === $chosen->id ? 'true' : 'false' }}">{{ $p->tr('name') }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @include('site.partials.checkout-form', $checkout + ['product' => $product])
    </div>
</x-site.section>
@endif
