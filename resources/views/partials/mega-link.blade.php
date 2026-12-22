{{-- One mega-menu link: icon and title only, so the columns read as a clean list. Under a niche heading (plain) the heading has the icon. --}}
<a href="{{ $link->href() }}" @if($link->new_tab) target="_blank" rel="noopener" @endif class="group/l flex items-center {{ ($plain ?? false) ? 'gap-2' : 'gap-3' }} rounded-md px-2.5 py-2 transition hover:bg-surface">
    @if($plain ?? false)
        <span class="w-4 shrink-0">@if($link->image)<img src="{{ media($link->image) }}" alt="" loading="lazy" class="h-4 w-4 rounded object-contain">@endif</span>
    @else
    <span class="gx-tile grid h-6 w-6 shrink-0 place-items-center transition">
        @if($link->image)<img src="{{ media($link->image) }}" alt="" loading="lazy" class="h-5 w-5 rounded object-contain">@else<x-site.icon :name="$link->icon ?: 'arrow-right'" class="h-5 w-5" />@endif
    </span>
    @endif
    <span class="flex min-w-0 items-center gap-2 text-[15px] font-medium leading-snug text-ink transition group-hover/l:text-primary">
        {{ $link->tr('label') }}
        @if($b = $link->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-xs font-bold uppercase text-dark">{{ $b }}</span>@endif
    </span>
</a>
