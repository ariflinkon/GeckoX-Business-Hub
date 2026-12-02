{{-- Hero backdrop: still, thin concentric circles around one point on the right, very faint. Decorative only;
     the lines follow the text colour, so they work on the plain page, in dark mode and on the solid product/service tops. --}}
<div aria-hidden="true" class="gx-rings pointer-events-none absolute inset-0 -z-10 overflow-hidden">
    <svg viewBox="0 0 1200 900" preserveAspectRatio="xMaxYMid slice" class="h-full w-full">
        <g class="gx-rings-lines" fill="none">
            @foreach([110, 200, 290, 380, 470, 560, 650, 740] as $r)
                <circle cx="930" cy="450" r="{{ $r }}" vector-effect="non-scaling-stroke"/>
            @endforeach
        </g>
    </svg>
</div>
