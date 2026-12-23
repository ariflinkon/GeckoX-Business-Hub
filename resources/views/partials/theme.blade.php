@php
    $th = app(\App\Support\Settings::class)->group('theme');
    // An online tool with a look of its own: its colours, its font, and none of the extra CSS written for this website.
    $look = app(\App\Services\ToolFace::class)->current()['colours'] ?? null;
    if ($look) {
        $soft = fn (int $part) => "color-mix(in oklab,{$look['ink']} {$part}%,{$look['ground']})";
        $th = ['paper' => $look['ground'], 'surface' => '#FFFFFF', 'ink' => $look['ink'], 'muted' => $soft(68), 'line' => $soft(14), 'primary' => $look['main'], 'primary_ink' => '#FFFFFF',
            'accent' => $look['accent'], 'dark' => $look['deep'], 'deep' => $look['main'], 'studio' => $look['main'], 'technology' => $look['main'], 'night' => '#0C181C', 'night_ink' => '#EEF3F3', 'hero_bg' => $look['deep'],
            'radius' => 'soft', 'custom_css' => null, 'font_display_en' => 'Anek Bangla', 'font_body_en' => 'Anek Bangla', 'font_display_bn' => 'Anek Bangla', 'font_body_bn' => 'Anek Bangla'] + $th;
    }
    $radius = ['sharp' => '2px', 'soft' => '6px', 'round' => '14px'][$th['radius'] ?? 'soft'] ?? '6px';
    // Page width and side space on large screens: [max width, side padding].
    [$page, $gutter] = ['narrow' => ['1280px', '2.5rem'], 'wide' => ['1376px', '2rem'], 'wider' => ['1536px', '2rem']][$th['width'] ?? 'wide'] ?? ['1376px', '2rem'];
    // Fonts are self-hosted once they are built (Admin → Appearance → Save); until then Google Fonts serves them.
    $selfHosted = !empty($th['font_faces']) && ($th['font_families'] ?? []) === \App\Services\FontKit::families($th);
    $q = fn ($f) => "'".str_replace("'", '', (string) $f)."'";
    $deep = $th['deep'] ?? $th['technology'];
    // Token sets: the light page, the dark page (visitor's switch), and text on the deep-green bands.
    $light = "--gx-paper:{$th['paper']};--gx-surface:{$th['surface']};--gx-ink:{$th['ink']};--gx-muted:{$th['muted']};--gx-line:{$th['line']};--gx-primary:{$th['primary']};--gx-primary-ink:{$th['primary_ink']};";
    $night = $th['night'] ?? '#0A0B0B';
    $nightInk = $th['night_ink'] ?? '#F4F6F2';
    $darkT = "--gx-paper:{$night};--gx-surface:color-mix(in oklab,{$night} 92%,{$nightInk});--gx-ink:{$nightInk};--gx-muted:color-mix(in oklab,{$nightInk} 62%,{$night});--gx-line:color-mix(in oklab,#fff 11%,transparent);--gx-primary:{$th['accent']};--gx-primary-ink:{$th['dark']};";
    // Product and service page tops: one solid brand colour (Admin → Appearance). Text turns dark when the colour is light.
    $hero = preg_match('/^#[0-9a-f]{6}$/i', (string) ($th['hero_bg'] ?? '')) ? $th['hero_bg'] : $deep;
    [$hr, $hg, $hb] = array_map(fn ($c) => hexdec($c) / 255, str_split(substr((string) $hero, 1, 6), 2) + ['00', '00', '00']);
    $heroLight = (0.2126 * $hr + 0.7152 * $hg + 0.0722 * $hb) > 0.55;
    $band = "--gx-paper:{$th['paper']};--gx-surface:color-mix(in oklab,{$th['paper']} 7%,transparent);--gx-ink:{$th['paper']};--gx-muted:color-mix(in oklab,{$th['paper']} 72%,transparent);--gx-line:color-mix(in oklab,{$th['paper']} 16%,transparent);--gx-primary:{$th['accent']};--gx-primary-ink:{$th['dark']};";
@endphp
@if($look)
    <link rel="preload" href="/fonts/anek-bangla/{{ app()->getLocale() === 'bn' ? 'bengali' : 'latin' }}.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @@font-face{font-family:'Anek Bangla';font-weight:100 800;font-display:swap;src:url(/fonts/anek-bangla/bengali.woff2) format('woff2');unicode-range:U+0951-0952,U+0964-0965,U+0980-09FE,U+200C-200D,U+20B9,U+25CC}
        @@font-face{font-family:'Anek Bangla';font-weight:100 800;font-display:swap;src:url(/fonts/anek-bangla/latin-ext.woff2) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1E00-1E9F,U+1EF2-1EFF,U+20A0-20AB,U+20AD-20C0,U+2113}
        @@font-face{font-family:'Anek Bangla';font-weight:100 800;font-display:swap;src:url(/fonts/anek-bangla/latin.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-200B,U+200E-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
    </style>
@elseif($selfHosted)
    @if($pre = ($th['font_preload'][app()->getLocale()] ?? null))<link rel="preload" href="{{ $pre }}" as="font" type="font/woff2" crossorigin>@endif
    <style>{!! $th['font_faces'] !!}</style>
@else
    @php($families = collect(\App\Services\FontKit::families($th))->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':wght@400;500;600;700')->implode('&'))
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?{{ $families }}&display=swap">
@endif
<style>
:root{
  {!! $light !!}
  --gx-accent:{{ $th['accent'] }};--gx-dark:{{ $th['dark'] }};--gx-deep:{{ $deep }};--gx-studio:{{ $th['studio'] }};--gx-technology:{{ $th['technology'] }};
  --gx-radius:{{ $radius }};--gx-page:{{ $page }};--gx-gutter:{{ $gutter }};--gx-live:{{ $th['live'] ?? '#22C55E' }};
  /* Brand colours that never change with the light/dark switch */
  --gx-accent-fixed:{{ $th['accent'] }};--gx-primary-fixed:{{ $th['primary'] }};
  /* Deep-green bands: Pine and Leaf */
  --gx-band:{{ $th['dark'] }};--gx-band-2:{{ $deep }};
  color-scheme:light;
  /* English pages use only the English fonts: a stray Bangla glyph (৳, the language switch) uses the system
     Bangla font instead of downloading a 100 KB Bangla font file */
  --gx-font-display:{!! $q($th['font_display_en']) !!},ui-sans-serif,system-ui,sans-serif;
  --gx-font-body:{!! $q($th['font_body_en']) !!},ui-sans-serif,system-ui,sans-serif;
}
html[lang=bn]{
  --gx-font-display:{!! $q($th['font_display_bn']) !!},{!! $q($th['font_display_en']) !!},ui-sans-serif,system-ui,sans-serif;
  --gx-font-body:{!! $q($th['font_body_bn']) !!},{!! $q($th['font_body_en']) !!},ui-sans-serif,system-ui,sans-serif;
}
/* Dark theme: the visitor's choice (header switch). The page turns black; the deep-green bands stay Pine and Leaf. */
html[data-theme=dark]{
  color-scheme:dark;{!! $darkT !!}
}
/* Text on the deep-green bands, in both themes */
.band-pine,.band-leaf{ {!! $band !!} color:var(--gx-ink); }
.band-pine{background:var(--gx-band)}
.band-leaf{background:var(--gx-band-2)}
.band-hero{ {!! $heroLight ? $light : $band !!} color:var(--gx-ink); background:{{ $hero }}; }
/* Follows the page theme again inside a band (e.g. the app window in the hero) */
.theme-scope{ {!! $light !!} }
html[data-theme=dark] .theme-scope{ {!! $darkT !!} }
/* Always light: panels that sit on Spark or must keep dark text; .bg-dark keeps its light-on-dark text colours */
.keep-light,html[data-theme=dark] .bg-dark{ {!! $light !!} }
@if($look)
/* The main button is the main colour, the fields are white, and corners and headings are the same as inside the tool */
.btn{border-radius:var(--gx-radius)}
.btn-dark{background:var(--gx-primary);color:var(--gx-primary-ink)}
.btn-dark:hover{background:color-mix(in oklab,var(--gx-primary) 86%,black)}
.field{background:var(--gx-surface);border-radius:var(--gx-radius)}
.gx-pcard{--tone:var(--gx-primary-fixed)!important;border-radius:var(--gx-radius);box-shadow:0 0 0 1px var(--gx-line)!important}
.gx-pcard.is-popular{--tone:var(--gx-accent-fixed)!important}
.font-display{letter-spacing:-.01em!important}
@endif
@if(!empty($th['custom_css'])){!! $th['custom_css'] !!}@endif
</style>
