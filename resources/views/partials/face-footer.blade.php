{{-- Footer of the pages that belong to an online tool with a look of its own ($face). --}}
@php($mail = setting('general.support_email') ?: setting('general.email'))
<footer class="border-t border-line py-8 text-sm text-muted">
    <div class="container-x flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <span>© {{ bn_digits(date('Y')) }} {{ \App\Services\ToolFace::name($face) }}</span>
        <div class="flex flex-wrap gap-x-5 gap-y-2">
            @if($mail)<a href="mailto:{{ $mail }}" class="hover:text-ink">{{ $mail }}</a>@endif
            @foreach(\App\Support\Menu::get('footer_legal') as $l)<a href="{{ $l->href() }}" class="hover:text-ink">{{ $l->tr('label') }}</a>@endforeach
        </div>
    </div>
</footer>
