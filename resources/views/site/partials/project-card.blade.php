<a href="{{ $p->url() }}" class="reveal group block {{ ($big ?? false) ? 'md:col-span-2' : '' }}">
    <div class="relative overflow-hidden rounded-[var(--gx-radius)] border border-line bg-surface {{ ($big ?? false) ? 'aspect-[16/7]' : 'aspect-[4/3]' }}">
        @if($p->cover)<img src="{{ media($p->cover) }}" alt="{{ $p->tr('title') }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.03]">@else<div class="grain h-full"></div>@endif
        <span class="absolute left-4 top-4 tag tag-{{ $p->division }} bg-surface">{{ division_name($p->division) }}</span>
    </div>
    <div class="mt-5 flex items-start justify-between gap-6">
        <div>
            <p class="text-sm text-muted">{{ $p->client }}@if($p->tr('industry')) · {{ $p->tr('industry') }}@endif</p>
            <h3 class="mt-1 font-display text-2xl font-semibold tracking-tight group-hover:underline decoration-1 underline-offset-4">{{ $p->tr('title') }}</h3>
        </div>
        @if(!empty($p->results[0]))
            <div class="text-right shrink-0"><p class="font-display text-2xl font-semibold text-primary">{{ bn_digits($p->results[0]['value'] ?? '') }}</p><p class="text-xs text-muted">{{ t($p->results[0]['label'] ?? null) }}</p></div>
        @endif
    </div>
</a>
