{{-- Inner-page heading: plain page background, the same masked headline motion as the homepage --}}
<section class="border-b border-line">
    <div class="container-x reveal pb-12 pt-12 md:pb-16 md:pt-20">
        @if(!empty($crumbs))
            <nav class="gx-rise mb-6 flex flex-wrap items-center gap-2 text-sm text-muted" aria-label="Breadcrumb">
                <a href="{{ url('/') }}" class="hover:text-ink">GeckoX</a>
                @foreach($crumbs as $label => $href)<span>/</span>@if($href)<a href="{{ $href }}" class="hover:text-ink">{{ $label }}</a>@else<span class="text-ink">{{ $label }}</span>@endif @endforeach
            </nav>
        @endif
        @if(!empty($eyebrow))<p class="gx-rise eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="mt-4 max-w-4xl font-display font-semibold text-ink {{ is_bn() ? 'text-[2.2rem] leading-[1.22] sm:text-5xl lg:text-[3.3rem]' : 'text-[2.5rem] leading-[1.04] sm:text-5xl lg:text-[3.75rem]' }}" style="letter-spacing:-.04em"><span class="gx-line"><span class="gx-rise" style="--d:60ms">{{ $heading }}</span></span></h1>
        @if(!empty($intro))<p class="gx-rise mt-5 max-w-2xl text-lg leading-relaxed text-muted" style="--d:160ms">{{ $intro }}</p>@endif
        {{ $slot ?? '' }}
    </div>
</section>
