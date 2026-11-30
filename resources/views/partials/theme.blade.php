@php
    $th = app(\App\Support\Settings::class)->group('theme');
    $radius = ['sharp' => '2px', 'soft' => '6px', 'round' => '14px'][$th['radius'] ?? 'soft'] ?? '6px';
    // Fonts are self-hosted once they are built (Admin → Appearance → Save); until then Google Fonts serves them.
    $selfHosted = !empty($th['font_faces']) && ($th['font_families'] ?? []) === \App\Services\FontKit::families($th);
    $q = fn ($f) => "'".str_replace("'", '', (string) $f)."'";
@endphp
@if($selfHosted)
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
  --gx-primary:{{ $th['primary'] }};--gx-primary-ink:{{ $th['primary_ink'] }};--gx-accent:{{ $th['accent'] }};
  --gx-ink:{{ $th['ink'] }};--gx-paper:{{ $th['paper'] }};--gx-surface:{{ $th['surface'] }};--gx-muted:{{ $th['muted'] }};
  --gx-line:{{ $th['line'] }};--gx-dark:{{ $th['dark'] }};--gx-studio:{{ $th['studio'] }};--gx-technology:{{ $th['technology'] }};
  --gx-radius:{{ $radius }};
  /* Brand colours that never change with the light/dark switch */
  --gx-accent-fixed:{{ $th['accent'] }};--gx-primary-fixed:{{ $th['primary'] }};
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
/* Dark theme: the visitor's choice (header switch). Built from the same brand colours. */
html[data-theme=dark]{
  color-scheme:dark;
  --gx-paper:color-mix(in oklab,{{ $th['dark'] }} 96%,{{ $th['accent'] }});
  --gx-surface:color-mix(in oklab,{{ $th['dark'] }} 90%,{{ $th['accent'] }});
  --gx-ink:{{ $th['paper'] }};
  --gx-muted:color-mix(in oklab,{{ $th['paper'] }} 62%,{{ $th['dark'] }});
  --gx-line:color-mix(in oklab,{{ $th['paper'] }} 12%,transparent);
  --gx-primary:{{ $th['accent'] }};--gx-primary-ink:{{ $th['dark'] }};
}
/* Panels that are dark in both themes keep the light theme's text colours */
html[data-theme=dark] .bg-dark,html[data-theme=dark] .keep-light{
  --gx-paper:{{ $th['paper'] }};--gx-surface:{{ $th['surface'] }};--gx-ink:{{ $th['ink'] }};--gx-muted:{{ $th['muted'] }};
  --gx-line:{{ $th['line'] }};--gx-primary:{{ $th['primary'] }};--gx-primary-ink:{{ $th['primary_ink'] }};
}
@if(!empty($th['custom_css'])){!! $th['custom_css'] !!}@endif
</style>
