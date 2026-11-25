<section class="grain border-b border-line">
    <div class="container-x pt-14 pb-12 md:pt-20 md:pb-16">
        @if(!empty($crumbs))
            <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-muted" aria-label="Breadcrumb">
                <a href="{{ url('/') }}" class="hover:text-ink">GeckoX</a>
                @foreach($crumbs as $label => $href)<span>/</span>@if($href)<a href="{{ $href }}" class="hover:text-ink">{{ $label }}</a>@else<span class="text-ink">{{ $label }}</span>@endif @endforeach
            </nav>
        @endif
        @if(!empty($eyebrow))<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="mt-4 max-w-4xl font-display text-4xl sm:text-5xl lg:text-6xl font-semibold tracking-tight leading-[1.03]" style="letter-spacing:-.03em">{{ $heading }}</h1>
        @if(!empty($intro))<p class="mt-5 max-w-2xl text-lg text-muted leading-relaxed">{{ $intro }}</p>@endif
        {{ $slot ?? '' }}
    </div>
</section>
