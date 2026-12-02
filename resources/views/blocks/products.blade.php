@php
    $q = \App\Models\Product::active()->with('activePlans');
    if (!empty($d['type']) && $d['type'] !== 'all') $q->where('type', $d['type']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    $items = $q->limit((int) ($d['limit'] ?? 6) ?: 6)->get();
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
    @if(($d['style'] ?? 'cards') === 'list')
        {{-- After Brain Station 23's "products & solutions": centred heading, two columns of entries under thin rules,
             one button to all products. --}}
        <div class="reveal mx-auto max-w-3xl text-center">
            @if($e = t($d['eyebrow'] ?? null))<p class="eyebrow">{{ $e }}</p>@endif
            <h2 class="mt-3 font-display text-3xl font-semibold leading-[1.1] tracking-tight sm:text-4xl lg:text-[2.6rem]" style="letter-spacing:-.025em">{!! heading_html(t($d['heading'] ?? null)) !!}</h2>
            @if($sub = t($d['subheading'] ?? null))<p class="mx-auto mt-4 max-w-2xl text-[16.5px] leading-relaxed text-muted">{{ $sub }}</p>@endif
        </div>
        <div class="mt-14 grid gap-x-14 md:grid-cols-2">
            @foreach($items as $p)
                <a href="{{ $p->url() }}" class="reveal group block border-t border-line py-8" style="--d:{{ ($loop->index % 2) * 80 }}ms">
                    <p class="text-xs font-semibold text-muted">{{ collect([$p->category?->tr('name'), $p->hosting ? __('site.hosting.'.$p->hosting) : null])->filter()->implode(' · ') }}</p>
                    <h3 class="mt-3 font-display text-[1.6rem] font-semibold leading-tight tracking-tight text-ink">{{ $p->tr('name') }}</h3>
                    @if($tg = $p->tr('tagline'))<p class="mt-3 max-w-lg text-[15px] leading-relaxed text-muted">{{ $tg }}</p>@endif
                    <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">{{ __('site.home.learn_more') }} <span class="transition group-hover:translate-x-0.5" aria-hidden="true">→</span></span>
                </a>
            @endforeach
        </div>
        @if(!empty($d['show_all_link']))
            <div class="reveal mt-10 text-center"><a href="{{ route('products.index') }}" class="btn btn-accent !px-6">{{ __('site.products_menu.all') }} <span class="gx-arrow" aria-hidden="true">→</span></a></div>
        @endif
    @else
        <x-site.section-head :d="$d" :href="!empty($d['show_all_link']) ? route('products.index') : null" />
        <div class="mt-12 grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $p)
                @include('site.partials.product-card', ['p' => $p])
            @endforeach
        </div>
    @endif
    </div>
</x-site.section>
@endif
