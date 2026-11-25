<footer class="border-t border-line py-8 text-sm text-muted">
    <div class="container-x flex flex-wrap items-center justify-between gap-3">
        <span>© {{ bn_digits(date('Y')) }} {{ t(setting('general.site_name')) }}. {{ __('site.footer.rights') }}</span>
        <div class="flex gap-4">
            @foreach(\App\Support\Menu::get('footer_legal') as $l)<a href="{{ $l->href() }}" class="hover:text-ink">{{ $l->tr('label') }}</a>@endforeach
        </div>
    </div>
</footer>
