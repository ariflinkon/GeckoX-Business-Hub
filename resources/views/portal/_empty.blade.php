<div class="pt-card grid place-items-center px-6 py-14 text-center">
    <span class="grid h-14 w-14 place-items-center rounded-[10px] bg-primary/10 text-primary"><x-site.icon name="squares-2x2" class="h-7 w-7" /></span>
    <p class="mt-4 font-display text-lg font-semibold">{{ __('portal.no_licenses') }}</p>
    <p class="mt-1 max-w-md text-sm text-muted">{{ __('portal.no_licenses_lead') }}</p>
    <a href="{{ route('products.index') }}" class="btn btn-primary mt-6">{{ __('portal.nav.shop') }}</a>
</div>
