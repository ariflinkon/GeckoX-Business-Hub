@php
    $product = !empty($d['product_id']) ? \App\Models\Product::with('activePlans')->find($d['product_id']) : null;
    // "All packages of a division" mode: one plan table per package, in the order set in the admin.
    $packages = (! $product && ! empty($d['division']))
        ? \App\Models\Product::active()->where('type', 'package')->when($d['division'] !== 'all', fn ($q) => $q->where('division', $d['division']))
            ->with('activePlans')->get()->filter(fn ($p) => $p->activePlans->isNotEmpty())
        : collect();
    $services = $packages->isNotEmpty() ? \App\Models\Service::whereIn('product_id', $packages->pluck('id'))->get()->keyBy('product_id') : collect();
@endphp
@if($product && $product->activePlans->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" :align="'center'" />
        @include('site.partials.plans', ['product' => $product])
    </div>
</x-site.section>
@elseif($packages->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        @if($packages->count() > 1)
            <nav class="mt-8 flex flex-wrap gap-2 border-b border-line pb-6" aria-label="{{ __('site.pages.packages') }}">
                @foreach($packages as $p)
                    <a href="#pkg-{{ $p->slug }}" class="rounded-[calc(var(--gx-radius)*.75)] border border-line px-3.5 py-2 text-sm font-medium hover:border-ink">{{ $p->tr('name') }}</a>
                @endforeach
            </nav>
        @endif
        @foreach($packages as $p)
            @php($svc = $services->get($p->id))
            <div id="pkg-{{ $p->slug }}" class="scroll-mt-28 border-b border-line py-14 last:border-0">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h3 class="font-display text-2xl md:text-3xl font-semibold tracking-tight">{{ $p->tr('name') }}</h3>
                        @if($tg = $p->tr('tagline'))<p class="mt-2 max-w-2xl text-muted">{{ $tg }}</p>@endif
                    </div>
                    @if($svc)<a href="{{ $svc->url() }}" class="link-u text-[15px] font-semibold">{{ __('site.common.learn_more') }} →</a>@endif
                </div>
                @include('site.partials.plans', ['product' => $p])
            </div>
        @endforeach
    </div>
</x-site.section>
@endif
