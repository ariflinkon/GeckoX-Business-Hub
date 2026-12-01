<header class="gx-header sticky top-0 z-40" data-header>
    <div class="container-x flex h-16 items-center justify-between gap-4">
        <x-site.logo />
        <div class="flex items-center gap-3">
            @include('partials.lang-switch')
            @if($wa = setting('general.whatsapp'))
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" class="btn btn-dark btn-sm !rounded-full" target="_blank" rel="noopener">{{ __('site.common.whatsapp') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
            @endif
        </div>
    </div>
</header>
