{{-- Testimonials: Admin → Testimonials (add, edit, drag to reorder). A full-width band in the brand colour. --}}
@php
    $q = \App\Models\Testimonial::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where(fn ($q) => $q->where('division', $d['division'])->orWhereNull('division'));
    $items = $q->limit(4)->get();
    $lead = $items->first();
    $rest = $items->slice(1);
    $person = fn ($t) => trim($t->tr('role').($t->company ? ', '.$t->company : ''), ', ');
@endphp
@if($items->isNotEmpty())
<section @if(!empty($d['anchor'])) id="{{ $d['anchor'] }}" @endif class="keep-light bg-olive py-20 text-white md:py-28">
    <div class="container-x">
        <div class="grid gap-12 lg:grid-cols-[1fr_2fr] lg:gap-20">
            <div class="reveal">
                @if($e = t($d['eyebrow'] ?? null))<p class="text-[15px] font-semibold text-lime">{{ $e }}</p>@endif
                @if($h = t($d['heading'] ?? null))<h2 class="mt-3 font-display text-3xl font-semibold leading-[1.08] sm:text-4xl lg:text-[2.75rem]" style="letter-spacing:-.025em">{{ $h }}</h2>@endif
            </div>
            <figure class="reveal">
                <blockquote class="font-display text-[1.45rem] font-medium leading-snug sm:text-[1.9rem] lg:text-[2.1rem]" style="letter-spacing:-.015em">“{{ $lead->tr('quote') }}”</blockquote>
                <figcaption class="mt-8 flex items-center gap-4">
                    @if($lead->avatar)<img src="{{ media($lead->avatar) }}" alt="" class="h-12 w-12 rounded-full object-cover" loading="lazy">@else<span class="grid h-12 w-12 place-items-center rounded-full bg-lime font-display text-lg font-bold text-dark">{{ mb_substr($lead->name, 0, 1) }}</span>@endif
                    <span><span class="block font-semibold">{{ $lead->name }}</span>@if($r = $person($lead))<span class="block text-[14px] text-white/70">{{ $r }}</span>@endif</span>
                </figcaption>
            </figure>
        </div>
        @if($rest->isNotEmpty())
            <div class="mt-16 grid gap-10 border-t border-white/20 pt-10 md:grid-cols-{{ min(3, $rest->count()) }}">
                @foreach($rest as $t)
                    <figure class="reveal" style="--d:{{ $loop->index * 80 }}ms">
                        <blockquote class="text-[16px] leading-relaxed text-white/90">“{{ $t->tr('quote') }}”</blockquote>
                        <figcaption class="mt-5 text-[14px]"><span class="font-semibold">{{ $t->name }}</span>@if($r = $person($t))<span class="text-white/65"> · {{ $r }}</span>@endif</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
