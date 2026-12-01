{{-- Order form on a product's sales page: pick a plan, then the same checkout as the checkout page. --}}
@if(!empty($checkout))
@php($chosen = $checkout['plan'])
<x-site.section :d="$d + ['anchor' => 'buy']" class="scroll-mt-20" data-buy :data-buy-errors="$errors->any() ? 1 : null">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="eyebrow">{{ $product->tr('name') }}</p>
                <h2 class="mt-3 font-display text-3xl font-semibold text-ink sm:text-4xl" style="letter-spacing:-.035em">{{ t($d['heading'] ?? null) ?: __('site.checkout.title') }}</h2>
            </div>
            @if($product->activePlans->count() > 1)
                <nav class="inline-flex flex-wrap rounded-full bg-surface p-1" aria-label="{{ __('site.pages.packages') }}">
                    @foreach($product->activePlans as $p)
                        <a href="{{ $product->url() }}?plan={{ $p->id }}#buy" @if($p->id === $chosen->id) aria-current="true" @endif class="rounded-full px-4 py-2 text-sm font-semibold text-muted transition hover:text-ink aria-[current=true]:bg-ink aria-[current=true]:text-paper">{{ $p->tr('name') }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @include('site.partials.checkout-form', $checkout)
    </div>
</x-site.section>
@endif
