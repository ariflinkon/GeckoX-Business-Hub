{{-- One mega-menu link: icon and title only, so the columns read as a clean list. --}}
<a href="{{ $link->href() }}" @if($link->new_tab) target="_blank" rel="noopener" @endif class="group/l flex items-center gap-3 rounded-md px-2.5 py-2 transition hover:bg-surface">
    <span class="gx-tile grid h-8 w-8 shrink-0 place-items-center rounded-md border transition">
        @if($link->image)<img src="{{ media($link->image) }}" alt="" loading="lazy" class="h-5 w-5 rounded object-contain">@else<x-site.icon :name="$link->icon ?: 'arrow-right'" class="h-[18px] w-[18px]" />@endif
    </span>
    <span class="flex min-w-0 items-center gap-2 text-[15px] font-medium leading-snug text-ink transition group-hover/l:text-primary">
        {{ $link->tr('label') }}
        @if($b = $link->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-xs font-bold uppercase text-dark">{{ $b }}</span>@endif
    </span>
</a>
