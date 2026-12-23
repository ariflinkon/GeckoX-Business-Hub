{{-- Header of the pages that belong to an online tool with a look of its own ($face). --}}
@php($product = $product ?? null)
<header class="border-b border-line bg-surface">
    <div class="container-x flex h-16 items-center justify-between gap-4">
        <x-site.face-logo :face="$face" />
        <div class="flex items-center gap-3">
            @if($product instanceof \App\Models\Product && request()->routeIs('page', 'product.show'))
                <a href="#pricing" class="hidden text-sm font-semibold text-ink hover:text-primary sm:inline">{{ __('site.pages.pricing') }}</a>
                <a href="{{ \App\Services\OnlineTools::openUrl($face['code']) }}" rel="nofollow" class="btn btn-ghost btn-sm">{{ __('site.account.login') }}</a>
            @endif
            @include('partials.lang-switch')
        </div>
    </div>
</header>
