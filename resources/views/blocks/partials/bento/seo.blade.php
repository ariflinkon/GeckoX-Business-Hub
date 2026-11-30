{{-- SEO: how a page shows up in search --}}
<div class="rounded-xl border border-white/[0.08] bg-dark/60 p-4">
    <div class="flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.04] px-3 py-2 text-[12px] text-paper/70">
        <x-site.icon name="magnifying-glass" class="h-3.5 w-3.5 text-paper/40" />
        <span class="truncate">{{ __('site.ui.seo_query') }}</span>
    </div>
    <div class="mt-3.5 rounded-lg border border-accent/30 bg-accent/[0.06] p-3">
        <p class="truncate font-mono text-[10.5px] text-paper/45">yourbusiness.com.bd › services</p>
        <p class="mt-0.5 truncate text-[14px] font-semibold text-accent">{{ __('site.ui.seo_title') }}</p>
        <p class="mt-0.5 line-clamp-2 text-[11.5px] leading-snug text-paper/55">{{ __('site.ui.seo_desc') }}</p>
    </div>
    <div class="mt-2.5 space-y-1.5 opacity-50">
        <div class="h-2 w-2/3 rounded bg-white/15"></div>
        <div class="h-2 w-5/6 rounded bg-white/[0.08]"></div>
    </div>
</div>
