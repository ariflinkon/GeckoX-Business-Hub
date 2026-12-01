{{-- Portfolio card: the project's cover image; without one, a flat brand-colour cover with the client's name. --}}
@php
    // Flat covers in the brand's greens: Pine, Spark, Leaf.
    [$tone, $name] = [['band-pine', 'text-spark'], ['keep-light bg-spark text-dark', ''], ['band-leaf', 'text-ink']][($toneIndex ?? $p->id) % 3];
@endphp
<a href="{{ $p->url() }}" class="reveal group block {{ ($big ?? false) ? 'md:col-span-2' : '' }}">
    <div class="relative overflow-hidden rounded-[10px] {{ ($big ?? false) ? 'aspect-[4/3] md:aspect-[16/8] lg:aspect-[21/8]' : 'aspect-[4/3]' }} {{ $p->cover ? 'bg-surface' : $tone }}">
        @if($p->cover)
            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('title') }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full flex-col justify-between p-6 sm:p-7">
                <span class="text-[13px] font-semibold opacity-75">{{ $p->tr('industry') ?: division_name($p->division) }}</span>
                <span class="font-display font-bold leading-[1.02] {{ $name }} {{ ($big ?? false) ? 'text-[2.4rem] sm:text-[3.6rem]' : 'text-[2rem] sm:text-[2.4rem]' }}" style="letter-spacing:-.035em">{{ $p->client ?: $p->tr('title') }}</span>
            </div>
        @endif
    </div>
    <div class="mt-5 flex items-start justify-between gap-6">
        <div class="min-w-0">
            <p class="text-[13.5px] text-muted">{{ division_name($p->division) }}@if($p->client && $p->cover) · {{ $p->client }}@endif</p>
            <h3 class="mt-1 font-display text-xl font-semibold leading-snug tracking-tight decoration-1 underline-offset-4 group-hover:underline sm:text-[1.4rem]">{{ $p->tr('title') }}</h3>
        </div>
        @if(!empty($p->results[0]['value']))
            <div class="shrink-0 text-right"><p class="font-display text-2xl font-semibold text-primary">{{ bn_digits($p->results[0]['value']) }}</p><p class="text-xs text-muted">{{ t($p->results[0]['label'] ?? null) }}</p></div>
        @endif
    </div>
</a>
