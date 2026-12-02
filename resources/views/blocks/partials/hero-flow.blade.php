{{-- Home hero background: thin lines flowing slowly from right to left, like data moving through a system.
     Each line repeats every 1440 units, so the strip (two copies wide) slides half its width and loops without a seam.
     One moving layer per ribbon (a CSS transform on the wrapper), so the browser animates it without repainting. --}}
@php
    $ribbon = function (int $count, int $top, int $gap, array $waves, int $amp, int $grow) {
        $paths = [];
        for ($i = 0; $i < $count; $i++) {
            $w = $waves[$i % count($waves)];
            $a = $amp + $i * $grow;
            $y = $top + $i * $gap;
            $x = -$w - ($i * 37) % $w;
            $d = 'M'.$x.' '.$y.' Q'.($x + $w / 4).' '.($y - $a).' '.($x + $w / 2).' '.$y;
            for ($x += $w; $x <= 2880 + $w; $x += $w / 2) {
                $d .= ' T'.($x).' '.$y;
            }
            $paths[] = $d;
        }

        return $paths;
    };
    $ribbons = [
        ['gx-flow-a', $ribbon(9, 250, 13, [1440, 720], 120, 6)],
        ['gx-flow-b', $ribbon(7, 390, 16, [720, 480, 1440], 70, 9)],
    ];
@endphp
<div class="gx-flow" aria-hidden="true">
    @foreach($ribbons as [$cls, $paths])
        <div class="gx-flow-strip {{ $cls }}">
            <svg viewBox="0 0 2880 640" preserveAspectRatio="none" fill="none">
                @foreach($paths as $d)<path d="{{ $d }}" vector-effect="non-scaling-stroke"/>@endforeach
            </svg>
        </div>
    @endforeach
</div>
