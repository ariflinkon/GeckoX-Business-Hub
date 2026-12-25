{{-- A tool that has not given its prices yet: what each package holds, without an amount or a buy button. --}}
@php($packages = \App\Services\ToolPrices::packages($product))
@if($product->demo_url)
    <div class="reveal mx-auto mt-10 flex max-w-4xl flex-wrap items-center justify-between gap-x-8 gap-y-4 rounded-[12px] border border-line bg-paper p-5 sm:p-6">
        <div class="min-w-0 flex-1 basis-72"><p class="font-display text-lg font-semibold text-ink">{{ __('site.checkout.waiting_try_title') }}</p><p class="mt-1 text-sm text-muted">{{ __('site.checkout.waiting_try_text') }}</p></div>
        <a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="btn btn-dark">{{ __('site.checkout.waiting_try') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
    </div>
@endif
@if($packages)
    <div class="mt-10 grid gap-4 gx-swipe-lg lg:grid-cols-3">
        @foreach($packages as $p)
            @php($best = $p['package'] === 'both')
            <div class="gx-pcard reveal {{ $best ? 'is-popular band-pine' : '' }}" data-tone="{{ ['lime', 'pine', 'sand'][$loop->index % 3] }}" style="--d:{{ $loop->index * 70 }}ms">
                <div class="flex min-h-7 items-center justify-between gap-3">
                    <h3 class="font-display text-xl font-semibold text-ink">{{ t($p['name']) }}</h3>
                    @if($best)<span class="rounded-[5px] bg-spark px-2 py-1 text-xs font-semibold leading-none text-dark">{{ __('site.common.recommended') }}</span>@endif
                </div>
                <p class="mt-6 text-xs font-semibold text-muted">{{ __('site.checkout.waiting_sizes') }}</p>
                <p class="mt-2 font-display text-lg font-semibold text-ink">{{ bn_digits(implode(' · ', $p['sizes'])) }}</p>
                <a href="{{ $product->enquiryUrl(t($p['name'])) }}" class="btn mt-6 w-full {{ $best ? 'btn-accent' : 'btn-dark' }}">{{ __('site.checkout.waiting_take') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                <p class="mt-7 text-xs font-semibold text-muted">{{ __('site.plans.included') }}</p>
                <ul class="mt-2 text-sm">
                    @foreach($p['features'] as $f)
                        <li class="flex items-start gap-2.5 py-[7px] {{ $f['included'] ? 'text-ink' : 'text-muted line-through decoration-1 opacity-60' }}">
                            <span class="gx-check {{ $f['included'] ? '' : 'is-off' }}" aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">@if($f['included'])<path d="m4 8.5 2.5 2.5L12 5.5"/>@else<path d="M4.5 8h7"/>@endif</svg></span>
                            <span>{{ t($f['text']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
@endif
<p class="mx-auto mt-8 max-w-xl text-center text-sm text-muted">{{ __('site.checkout.waiting') }}</p>
<p class="mt-5 text-center"><a href="{{ $product->enquiryUrl() }}" class="text-sm font-semibold text-ink"><span class="link-u">{{ __('site.checkout.waiting_button') }}</span> <span aria-hidden="true">→</span></a></p>
