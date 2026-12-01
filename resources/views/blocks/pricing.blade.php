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
{{-- All packages of a division (or both): pick a service on the left, its plans swap in place. Without JS every package shows in turn. --}}
@php($groups = $packages->groupBy('division'))
<x-site.section :d="$d">
    <div class="container-x" data-pkg-switch>
        <x-site.heading :d="$d" />
        <div data-pkg-top class="mt-10 grid gap-8 lg:mt-12 xl:grid-cols-[264px_1fr] xl:gap-12">
            @if($packages->count() > 1)
                <nav class="min-w-0 xl:sticky xl:top-28 xl:self-start" aria-label="{{ __('site.pages.packages') }}">
                    <div class="gx-pick">
                        @foreach($groups as $division => $list)
                            <div class="gx-pick-group">
                                @if($groups->count() > 1)<p class="gx-pick-label"><span class="h-2 w-2 rounded-full bg-{{ $division }} {{ $division === 'studio' ? 'ring-1 ring-ink/20' : '' }}"></span>{{ division_name($division) }}</p>@endif
                                @foreach($list as $p)
                                    @php($from = $p->activePlans->sortBy('price_bdt')->first()?->priceFor())
                                    <a href="#pkg-{{ $p->slug }}" data-pkg-tab="{{ $p->slug }}" @if($loop->parent->first && $loop->first) aria-current="true" @endif>
                                        <span>{{ $p->tr('name') }}</span>
                                        @if(($from['amount'] ?? 0) > 0)<small>{{ money($from['amount'], $from['currency']) }}</small>@endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </nav>
            @endif
            <div class="{{ $packages->count() > 1 ? '' : 'xl:col-span-2' }} min-w-0 space-y-16">
                @foreach($packages as $p)
                    @php($svc = $services->get($p->id))
                    <div id="pkg-{{ $p->slug }}" data-pkg-panel="{{ $p->slug }}" class="scroll-mt-28">
                        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 text-sm font-semibold text-muted"><span class="h-2 w-2 rounded-full bg-{{ $p->division }} {{ $p->division === 'studio' ? 'ring-1 ring-ink/20' : '' }}"></span>{{ division_name($p->division) }}</p>
                                <h3 class="mt-2 font-display text-[1.9rem] font-semibold leading-tight text-ink md:text-[2.3rem]" style="letter-spacing:-.035em">{{ $p->tr('name') }}</h3>
                                @if($tg = $p->tr('tagline'))<p class="mt-2 max-w-2xl text-muted">{{ $tg }}</p>@endif
                            </div>
                            @if($svc)<a href="{{ $svc->url() }}" class="inline-flex shrink-0 items-center gap-1.5 text-[15px] font-semibold text-ink"><span class="link-u">{{ __('site.common.learn_more') }}</span> <span class="gx-arrow" aria-hidden="true">→</span></a>@endif
                        </div>
                        @include('site.partials.plans', ['product' => $p])
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-site.section>
@endif
