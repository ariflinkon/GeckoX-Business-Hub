{{-- In-page call to action: an open row between two rules, no box. Style "accent" puts it on a Spark band. --}}
@php($style = $d['style'] ?? 'dark')
{{-- "#trial" leads to the free trial of this product, "#pricing" stays on the page. --}}
@php($to = fn (string $url) => $url === '#trial' ? ($product?->trialUrl() ?? url('/products')) : (str_starts_with($url, '#') ? $url : url($url)))
{{-- A tool whose sale is not open yet has no free trial to lead to. --}}
@unless(($d['primary_url'] ?? '') === '#trial' && $product && \App\Services\ToolPrices::waiting($product))
<section class="{{ $style === 'accent' ? 'keep-light bg-spark text-dark' : '' }} {{ $style === 'primary' ? 'band-leaf' : '' }}">
    <div class="container-x">
        <div class="reveal grid gap-6 py-12 md:grid-cols-[1.4fr_auto] md:items-center md:gap-10 md:py-16 {{ $style === 'dark' ? 'border-y border-line' : '' }}">
            <div>
                <h2 class="font-display text-[1.9rem] font-semibold leading-[1.08] tracking-tight text-ink md:text-[2.5rem]" style="letter-spacing:-.03em">{!! heading_html(t($d['heading'] ?? null)) !!}</h2>
                @if($s = t($d['text'] ?? null))<p class="mt-3 max-w-xl text-base leading-relaxed text-muted">{{ $s }}</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                @if($l = t($d['primary_label'] ?? null))
                    <a href="{{ $to($d['primary_url'] ?? '/contact') }}" class="btn {{ $style === 'primary' ? 'btn-accent' : 'btn-dark' }} !px-6">{{ $l }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                @endif
                @if($l = t($d['secondary_label'] ?? null))
                    <a href="{{ $to($d['secondary_url'] ?? '/contact') }}" class="text-sm font-semibold text-ink"><span class="link-u">{{ $l }}</span></a>
                @endif
            </div>
        </div>
    </div>
</section>
@endunless
