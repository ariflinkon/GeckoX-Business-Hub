@php
    $q = \App\Models\Testimonial::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where(fn ($q) => $q->where('division', $d['division'])->orWhereNull('division'));
    $items = $q->limit(6)->get();
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $i => $t)
                <figure class="reveal flex flex-col rounded-[var(--gx-radius)] p-7 {{ $i === 0 ? 'bg-primary text-primary-ink lg:row-span-2' : 'card' }}">
                    <svg class="h-7 w-7 {{ $i === 0 ? 'text-accent' : 'text-primary' }}" viewBox="0 0 32 32" fill="currentColor"><path d="M10 8c-4 1.6-6.6 5.4-6.6 10.3V25h9v-9H8c.2-2.9 1.7-4.9 4.4-6.1L10 8Zm15 0c-4 1.6-6.6 5.4-6.6 10.3V25h9v-9h-4.4c.2-2.9 1.7-4.9 4.4-6.1L25 8Z"/></svg>
                    <blockquote class="mt-5 {{ $i === 0 ? 'text-xl md:text-2xl leading-snug font-display' : 'text-[16px] leading-relaxed' }}">{{ $t->tr('quote') }}</blockquote>
                    <figcaption class="mt-auto flex items-center gap-3 pt-7">
                        @if($t->avatar)<img src="{{ media($t->avatar) }}" alt="" class="h-11 w-11 rounded-full object-cover" loading="lazy">@else<span class="grid h-11 w-11 place-items-center rounded-full {{ $i === 0 ? 'bg-white/15' : 'bg-paper' }} font-semibold">{{ mb_substr($t->name, 0, 1) }}</span>@endif
                        <span><span class="block font-semibold">{{ $t->name }}</span><span class="block text-sm opacity-70">{{ trim($t->tr('role').($t->company ? ', '.$t->company : ''), ', ') }}</span></span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
