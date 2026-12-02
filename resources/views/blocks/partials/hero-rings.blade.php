{{-- Hero backdrop: many still, hair-thin concentric circles around one point (after Brain Station 23's first section:
     about fifty rings 9px apart, an empty centre, fading out at the edge). Decorative only; the lines follow the
     text colour, so they work on the plain page, in dark mode and on the solid product/service tops.
     $at = [x%, y%] of the centre within the section. --}}
@php([$cx, $cy] = $at ?? [78, 50])
<div aria-hidden="true" class="gx-rings pointer-events-none absolute inset-0 -z-10 overflow-hidden">
    <svg viewBox="0 0 1100 1100" class="gx-rings-svg" style="left: {{ $cx }}%; top: {{ $cy }}%">
        <g class="gx-rings-lines" fill="none">
            @for($r = 66; $r <= 534; $r += 9)
                <circle cx="550" cy="550" r="{{ $r }}"/>
            @endfor
        </g>
    </svg>
</div>
