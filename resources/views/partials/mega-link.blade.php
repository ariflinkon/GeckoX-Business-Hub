<a href="{{ $link->href() }}" @if($link->new_tab) target="_blank" rel="noopener" @endif class="group/l flex items-start gap-3 rounded-lg p-2.5 transition hover:bg-white/[0.04]">
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-white/10 bg-white/[0.03] text-paper/65 transition group-hover/l:border-accent/40 group-hover/l:text-accent">
        @if($link->image)<img src="{{ media($link->image) }}" alt="" loading="lazy" class="h-6 w-6 rounded object-contain">@else<x-site.icon :name="$link->icon ?: 'arrow-right'" class="h-[18px] w-[18px]" />@endif
    </span>
    <span class="min-w-0 pt-0.5">
        <span class="flex items-center gap-2 text-[14px] font-semibold leading-snug text-paper">
            {{ $link->tr('label') }}
            @if($b = $link->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-[10px] font-bold uppercase text-dark">{{ $b }}</span>@endif
        </span>
        @if($d = $link->tr('description'))<span class="mt-0.5 line-clamp-1 text-[12.5px] leading-snug text-paper/50">{{ $d }}</span>@endif
        @if($m = $link->tr('meta'))<span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-paper/45"><x-site.icon name="server" class="h-3 w-3" />{{ $m }}</span>@endif
    </span>
</a>
