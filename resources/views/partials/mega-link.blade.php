<a href="{{ $link->href() }}" @if($link->new_tab) target="_blank" rel="noopener" @endif class="group/l flex items-start gap-3 rounded-xl p-2.5 transition hover:bg-paper">
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-line bg-paper text-primary transition group-hover/l:border-primary/30 group-hover/l:bg-primary group-hover/l:text-primary-ink">
        <x-site.icon :name="$link->icon ?: 'arrow-right'" class="h-[18px] w-[18px]" />
    </span>
    <span class="min-w-0 pt-0.5">
        <span class="flex items-center gap-2 text-[14px] font-semibold leading-snug text-ink">
            {{ $link->tr('label') }}
            @if($b = $link->tr('badge'))<span class="rounded-full bg-accent px-1.5 py-px text-[10px] font-bold uppercase text-dark">{{ $b }}</span>@endif
        </span>
        @if($d = $link->tr('description'))<span class="mt-0.5 line-clamp-1 text-[12.5px] leading-snug text-muted">{{ $d }}</span>@endif
    </span>
</a>
