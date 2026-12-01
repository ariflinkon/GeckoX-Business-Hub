<a href="{{ $link->href() }}" @if($link->new_tab) target="_blank" rel="noopener" @endif class="group/l flex items-start gap-3 rounded-md p-2.5 transition hover:bg-surface">
    <span class="gx-tile grid h-10 w-10 shrink-0 place-items-center rounded-md border transition">
        @if($link->image)<img src="{{ media($link->image) }}" alt="" loading="lazy" class="h-6 w-6 rounded object-contain">@else<x-site.icon :name="$link->icon ?: 'arrow-right'" class="h-5 w-5" />@endif
    </span>
    <span class="min-w-0 pt-0.5">
        <span class="flex items-center gap-2 text-sm font-semibold leading-snug text-ink">
            {{ $link->tr('label') }}
            @if($b = $link->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-xs font-bold uppercase text-dark">{{ $b }}</span>@endif
        </span>
        @if($d = $link->tr('description'))<span class="mt-0.5 line-clamp-2 text-xs leading-snug text-muted">{{ $d }}</span>@endif
        @if($m = $link->tr('meta'))<span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-muted"><x-site.icon name="server" class="h-4 w-4 shrink-0" />{{ $m }}</span>@endif
    </span>
</a>
