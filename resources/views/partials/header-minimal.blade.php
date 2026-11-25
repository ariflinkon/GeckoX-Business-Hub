<header class="border-b border-line bg-paper">
    <div class="container-x flex h-16 items-center justify-between gap-4">
        <x-site.logo />
        <div class="flex items-center gap-2">
            @include('partials.lang-switch')
            @if($wa = setting('general.whatsapp'))
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener">{{ __('site.common.whatsapp') }}</a>
            @endif
        </div>
    </div>
</header>
