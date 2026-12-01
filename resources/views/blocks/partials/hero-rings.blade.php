{{-- Hero backdrop: soft concentric rings with one slow orbiting dot (desktop); a small corner set on phones. Decorative only; no grid. --}}
<div aria-hidden="true" class="gx-rings pointer-events-none absolute inset-0 -z-10 overflow-hidden">
    <svg viewBox="0 0 1200 900" preserveAspectRatio="xMaxYMid slice" class="hidden h-full w-full lg:block">
        <circle cx="930" cy="360" r="250" class="gx-rings-fill"/>
        <circle cx="300" cy="860" r="170" class="gx-rings-fill-2"/>
        <g class="gx-rings-lines" fill="none">
            <circle cx="930" cy="360" r="150"/>
            <circle cx="930" cy="360" r="250"/>
            <circle cx="930" cy="360" r="350"/>
            <circle cx="930" cy="360" r="450" stroke-dasharray="2 10"/>
            <circle cx="930" cy="360" r="560"/>
            <circle cx="930" cy="360" r="680"/>
        </g>
        <g class="gx-orbit" style="transform-origin: 930px 360px">
            <circle cx="930" cy="10" r="7" class="gx-rings-dot"/>
        </g>
        <g class="gx-orbit gx-orbit-slow" style="transform-origin: 930px 360px">
            <circle cx="480" cy="360" r="5" class="gx-rings-dot-2"/>
        </g>
    </svg>
    {{-- Phones: three small rings tucked into the top-right corner, clear of the headline and text --}}
    <svg viewBox="0 0 390 420" preserveAspectRatio="xMaxYMin meet" class="gx-rings-m absolute right-0 top-0 h-[420px] w-full lg:hidden">
        <circle cx="385" cy="30" r="80" class="gx-rings-fill gx-rings-fill-m"/>
        <g class="gx-rings-lines" fill="none">
            <circle cx="385" cy="30" r="50"/>
            <circle cx="385" cy="30" r="80"/>
            <circle cx="385" cy="30" r="120" stroke-dasharray="2 8"/>
        </g>
    </svg>
</div>
