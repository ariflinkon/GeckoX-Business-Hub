{{-- Hero backdrop: many thin orbit lines around one point, like a quiet solar system, with a few small planets
     moving at different speeds. Decorative only; lines follow the text colour at very low opacity, so it works
     on the plain page, in dark mode and on the solid product/service tops. --}}
@php($orbits = [70, 135, 205, 280, 360, 445, 535, 630, 730, 835, 945, 1060])
<div aria-hidden="true" class="gx-rings pointer-events-none absolute inset-0 -z-10 overflow-hidden">
    <svg viewBox="0 0 1200 900" preserveAspectRatio="xMaxYMid slice" class="h-full w-full">
        <g class="gx-rings-lines" fill="none">
            @foreach($orbits as $i => $r)
                <circle cx="1010" cy="450" r="{{ $r }}" @if($i % 4 === 3) stroke-dasharray="1 7" @endif vector-effect="non-scaling-stroke"/>
            @endforeach
        </g>
        <circle cx="1010" cy="450" r="9" class="gx-planet gx-sun"/>
        @foreach([[205, 4.5, 60, 150], [360, 6, 95, 200], [535, 4, 140, 165], [730, 5, 200, 188], [945, 3.5, 260, 172]] as [$r, $size, $secs, $start])
            <g transform="rotate({{ $start }} 1010 450)">
                <g class="gx-orbit" style="animation-duration: {{ $secs }}s">
                    <circle cx="{{ 1010 + $r }}" cy="450" r="{{ $size }}" class="gx-planet"/>
                </g>
            </g>
        @endforeach
    </svg>
</div>
