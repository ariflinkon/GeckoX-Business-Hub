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
  /* English pages use only the English fonts: a stray Bangla glyph (৳, the language switch) uses the system
     Bangla font instead of downloading a 100 KB Bangla font file */
  --gx-font-display:{!! $q($th['font_display_en']) !!},ui-sans-serif,system-ui,sans-serif;
  --gx-font-body:{!! $q($th['font_body_en']) !!},ui-sans-serif,system-ui,sans-serif;
}
html[lang=bn]{
  --gx-font-display:{!! $q($th['font_display_bn']) !!},{!! $q($th['font_display_en']) !!},ui-sans-serif,system-ui,sans-serif;
  --gx-font-body:{!! $q($th['font_body_bn']) !!},{!! $q($th['font_body_en']) !!},ui-sans-serif,system-ui,sans-serif;
}
@if(!empty($th['custom_css'])){!! $th['custom_css'] !!}@endif
</style>
