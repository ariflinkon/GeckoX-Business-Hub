{{-- Client logos: Admin → Clients (add, edit, drag to reorder). Five or more scroll slowly in one row (pauses on hover);
     fewer sit still in a centred row. Every logo is fitted to the same height and shown in grey until hovered. --}}
@php($clients = \App\Models\Client::active()->get())
@if($clients->isNotEmpty())
@php($moving = $clients->count() >= 5)
<x-site.section :d="$d" pad="pt-12 pb-2 md:pt-16 md:pb-4">
    <div class="container-x">
        @if($h = t($d['heading'] ?? null))<h2 class="reveal mx-auto max-w-md text-center font-display text-xl font-semibold leading-snug text-ink">{!! nl2br(e($h)) !!}</h2>@endif
    </div>
    <div class="reveal mt-8 {{ $moving ? 'gx-marquee-mask overflow-hidden' : 'container-x' }}">
        <ul class="{{ $moving ? 'gx-marquee flex w-max items-center' : 'flex flex-wrap items-center justify-center gap-x-14 gap-y-8' }}" @if($moving) style="--gx-speed: {{ max(24, $clients->count() * 6) }}s" @endif>
            @foreach($moving ? [0, 1] : [0] as $copy)
                @foreach($clients as $c)
                    <li class="flex h-12 shrink-0 items-center {{ $moving ? 'px-8 sm:px-12' : '' }}" @if($copy) aria-hidden="true" @endif>
                        @php($tag = $c->url ? 'a' : 'span')
                        <{{ $tag }} @if($c->url) href="{{ $c->url }}" target="_blank" rel="noopener nofollow" @if($copy) tabindex="-1" @endif @endif class="flex h-full items-center" title="{{ $c->name }}">
                            @if($c->logo)
                                <img src="{{ media($c->logo) }}" alt="{{ $copy ? '' : $c->name }}" class="client-logo h-8 w-auto max-w-[150px] object-contain sm:h-9" width="150" height="36" loading="lazy" decoding="async">
                            @else
                                <span class="whitespace-nowrap font-display text-[1.2rem] font-bold tracking-tight text-ink/45 transition hover:text-ink" style="letter-spacing:-.03em">{{ $c->name }}</span>
                            @endif
                        </{{ $tag }}>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
</x-site.section>
@endif
