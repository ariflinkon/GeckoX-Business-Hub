@php
    $types = collect($d['types'] ?? [])->map(fn ($x) => ['label' => t($x['label'] ?? null), 'label_en' => t($x['label'] ?? null, 'en'), 'price' => (float) ($x['price'] ?? 0), 'pages' => (int) ($x['pages'] ?? 0)])->filter(fn ($x) => $x['label'] && $x['price'] > 0)->values();
    $extras = collect($d['extras'] ?? [])->map(fn ($x) => ['label' => t($x['label'] ?? null), 'label_en' => t($x['label'] ?? null, 'en'), 'price' => (float) ($x['price'] ?? 0)])->filter(fn ($x) => $x['label'])->values();
    $config = ['pagePrice' => (float) ($d['page_price'] ?? 1500), 'spread' => (float) ($d['spread'] ?? 15), 'bn' => is_bn(), 'labels' => ['estimate' => __('site.estimator.estimate', [], 'en'), 'pages' => __('site.estimator.pages', [], 'en'), 'extras' => __('site.estimator.extras', [], 'en')]];
@endphp
@if($types->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-10 grid gap-8 lg:grid-cols-[1.3fr_1fr]" data-estimator='@json($config)'>
            <div class="space-y-9 border-t-2 border-ink pt-8">
                <fieldset>
                    <legend class="label">{{ __('site.estimator.type') }}</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach($types as $i => $ty)
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line px-4 py-3 transition hover:border-ink/40 has-checked:border-ink has-checked:bg-surface">
                                <span class="flex items-center gap-3"><input type="radio" name="est_type" value="{{ $i }}" data-price="{{ $ty['price'] }}" data-pages="{{ $ty['pages'] }}" data-label="{{ $ty['label_en'] }}" class="h-4 w-4 accent-[var(--gx-primary)]" @checked($i === 0)>{{ $ty['label'] }}</span>
                                <span class="text-sm text-muted">{{ __('site.common.from') }} {{ money($ty['price']) }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label class="label" for="est-pages">{{ __('site.estimator.how_many_pages') }} <span class="font-normal text-muted" data-est-pages-out></span></label>
                    <input id="est-pages" type="range" min="1" max="40" value="5" class="w-full accent-[var(--gx-primary)]" data-est-pages>
                </div>
                @if($extras->isNotEmpty())
                    <fieldset>
                        <legend class="label">{{ __('site.estimator.features') }}</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach($extras as $ex)
                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line px-4 py-3 text-[15px] transition hover:border-ink/40 has-checked:border-ink has-checked:bg-surface">
                                    <span class="flex items-center gap-3"><input type="checkbox" data-extra data-price="{{ $ex['price'] }}" data-label="{{ $ex['label_en'] }}" class="h-4 w-4 accent-[var(--gx-primary)]">{{ $ex['label'] }}</span>
                                    <span class="text-sm text-muted">+{{ money($ex['price']) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
            </div>
            <div class="lg:sticky lg:top-28 lg:self-start">
                <div class="rounded-[24px] bg-ink p-6 text-paper md:p-8">
                    <p class="text-sm text-paper/60">{{ __('site.estimator.estimate') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold text-spark md:text-[2.6rem]" data-est-out>—</p>
                    <p class="mt-3 text-sm text-paper/60">{{ __('site.estimator.disclaimer') }}</p>
                </div>
                <div class="mt-8" data-est-form>
                    @include('site.partials.lead-form', ['source' => 'estimator:'.request()->path(), 'division' => 'technology', 'compact' => true, 'button' => __('site.estimator.send')])
                </div>
            </div>
        </div>
    </div>
</x-site.section>
@endif
