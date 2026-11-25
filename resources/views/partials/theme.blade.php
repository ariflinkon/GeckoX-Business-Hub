@php
    $th = app(\App\Support\Settings::class)->group('theme');
    $radius = ['sharp' => '4px', 'soft' => '14px', 'round' => '24px'][$th['radius'] ?? 'soft'] ?? '14px';
    $fontsEn = array_unique(array_filter([$th['font_display_en'] ?? null, $th['font_body_en'] ?? null]));
    $fontsBn = array_unique(array_filter([$th['font_display_bn'] ?? null, $th['font_body_bn'] ?? null]));
    $families = collect(array_unique(array_merge($fontsEn, $fontsBn)))
        ->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':wght@400;500;600;700')
        ->push('family=JetBrains+Mono:wght@400;500')
        ->implode('&');
    $q = fn ($f) => "'".str_replace("'", '', (string) $f)."'";
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?{{ $families }}&display=swap">
<style>
:root{
  --gx-primary:{{ $th['primary'] }};--gx-primary-ink:{{ $th['primary_ink'] }};--gx-accent:{{ $th['accent'] }};
  --gx-ink:{{ $th['ink'] }};--gx-paper:{{ $th['paper'] }};--gx-surface:{{ $th['surface'] }};--gx-muted:{{ $th['muted'] }};
  --gx-line:{{ $th['line'] }};--gx-dark:{{ $th['dark'] }};--gx-studio:{{ $th['studio'] }};--gx-technology:{{ $th['technology'] }};
  --gx-radius:{{ $radius }};
  /* Latin font first, Bangla font picks up Bengali glyphs automatically */
  --gx-font-display:{!! $q($th['font_display_en']) !!},{!! $q($th['font_display_bn']) !!},ui-sans-serif,system-ui,sans-serif;
  --gx-font-body:{!! $q($th['font_body_en']) !!},{!! $q($th['font_body_bn']) !!},ui-sans-serif,system-ui,sans-serif;
}
html[lang=bn]{
  --gx-font-display:{!! $q($th['font_display_bn']) !!},{!! $q($th['font_display_en']) !!},ui-sans-serif,system-ui,sans-serif;
  --gx-font-body:{!! $q($th['font_body_bn']) !!},{!! $q($th['font_body_en']) !!},ui-sans-serif,system-ui,sans-serif;
}
@if(!empty($th['custom_css'])){!! $th['custom_css'] !!}@endif
</style>
