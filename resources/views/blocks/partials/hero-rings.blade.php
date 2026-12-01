{{-- Hero backdrop: soft concentric rings with one slow orbiting dot. Decorative only; no grid. --}}
<div aria-hidden="true" class="gx-rings pointer-events-none absolute inset-0 -z-10 overflow-hidden">
    <svg viewBox="0 0 1200 900" preserveAspectRatio="xMaxYMid slice" class="h-full w-full">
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
</div>
