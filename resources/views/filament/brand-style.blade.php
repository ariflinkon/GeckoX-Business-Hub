@php
    // Admin colours follow Admin → Theme & colours, like the website: Pine frame, Leaf actions, Spark highlights.
    $hex = fn ($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? $v : $d;
    $pine = $hex(setting('theme.dark'), '#0A211F');
    $leaf = $hex(setting('theme.primary'), '#2A4E45');
    $spark = $hex(setting('theme.accent'), '#D8FF85');
    $cloud = $hex(setting('theme.surface'), '#F7F9F2');
    // Only the Outfit files: Bangla text keeps the system font, so a "৳" alone does not pull in a 100 KB Bangla font.
    $faces = collect(preg_split('/(?=@font-face)/', str_replace('<', '', (string) setting('theme.font_faces'))))
        ->filter(fn ($face) => str_contains($face, "font-family:'Outfit'"))->implode("\n");
    $latin = $faces ? (array) setting('theme.font_preload', []) : [];
@endphp
@if ($faces)
    @if (filled($latin['en'] ?? null))
        <link rel="preload" href="{{ $latin['en'] }}" as="font" type="font/woff2" crossorigin>
    @endif
    <style>{!! $faces !!}</style>
@endif
<style>
:root{--gx-pine:{{ $pine }};--gx-leaf:{{ $leaf }};--gx-spark:{{ $spark }};--gx-cloud:{{ $cloud }}}
.fi-body{background:var(--gx-cloud)}
.dark .fi-body{background:#0B0E0D}

/* Deep Pine frame: top bar + sidebar */
.fi-topbar{background:var(--gx-pine)!important;box-shadow:none!important;border-bottom:1px solid rgb(255 255 255/.07)!important}
.fi-topbar .fi-logo{color:#fff}
.fi-topbar .fi-icon-btn,.fi-topbar .fi-topbar-item-btn{color:rgb(255 255 255/.72)}
.fi-topbar .fi-icon-btn:hover{background:rgb(255 255 255/.08);color:#fff}
.fi-topbar .fi-input-wrp{background:rgb(255 255 255/.07)!important;--tw-ring-color:rgb(255 255 255/.12)!important;box-shadow:inset 0 0 0 1px rgb(255 255 255/.12)!important}
.fi-topbar .fi-input-wrp input{color:#fff}
.fi-topbar .fi-input-wrp input::placeholder{color:rgb(255 255 255/.5)}
.fi-topbar .fi-input-wrp .fi-icon{color:rgb(255 255 255/.5)}
.fi-topbar kbd,.fi-topbar .fi-global-search-field kbd{background:rgb(255 255 255/.1);color:rgb(255 255 255/.6);border-color:transparent}
.fi-topbar .fi-user-avatar{box-shadow:0 0 0 2px var(--gx-spark)}

.fi-main-sidebar{background:var(--gx-pine)!important}
/* Which app this is: spark "Admin" tag and strip here; the License Server uses aqua (#7FE7DC). */
.fi-topbar{box-shadow:inset 0 3px 0 var(--gx-spark)!important}
.gx-brand{display:inline-flex;align-items:center;gap:.55rem;font-weight:700;font-size:1.2rem;letter-spacing:-.02em;color:#fff;white-space:nowrap}
.gx-app-tag{display:inline-block;border-radius:999px;background:var(--gx-spark);color:var(--gx-pine);padding:2px 8px;font-size:10.5px;line-height:16px;font-weight:600;letter-spacing:.08em;text-transform:uppercase}
.fi-simple-layout .gx-brand{color:var(--gx-pine)}
.dark .fi-simple-layout .gx-brand{color:#fff}
/* The way to the other app, in that app's colour */
.fi-main-sidebar .fi-sidebar-item a[href$="/license-server"]{border:1px solid rgb(127 231 220/.5);background:rgb(127 231 220/.1)}
.fi-main-sidebar .fi-sidebar-item a[href$="/license-server"] .fi-sidebar-item-label,.fi-main-sidebar .fi-sidebar-item a[href$="/license-server"]>.fi-icon{color:#7FE7DC!important;font-weight:600}
.fi-main-sidebar .fi-sidebar-item a[href$="/license-server"]:hover{background:#7FE7DC!important}
.fi-main-sidebar .fi-sidebar-item a[href$="/license-server"]:hover .fi-sidebar-item-label,.fi-main-sidebar .fi-sidebar-item a[href$="/license-server"]:hover>.fi-icon{color:var(--gx-pine)!important}
@media (min-width:1024px){.fi-main-sidebar{box-shadow:inset -1px 0 0 rgb(255 255 255/.06)}}
.fi-main-sidebar .fi-sidebar-header{background:var(--gx-pine)!important;box-shadow:none!important}
.fi-main-sidebar .fi-sidebar-header .fi-logo{color:#fff}
.fi-main-sidebar .fi-sidebar-nav{scrollbar-color:rgb(255 255 255/.15) transparent}
.fi-main-sidebar .fi-sidebar-group-label{color:var(--gx-spark);opacity:.8;font-weight:600;letter-spacing:.01em}
.fi-main-sidebar .fi-sidebar-group-btn .fi-icon,.fi-main-sidebar .fi-sidebar-group-collapse-btn .fi-icon{color:rgb(255 255 255/.45)}
.fi-main-sidebar .fi-sidebar-item-btn{border-radius:10px}
.fi-main-sidebar .fi-sidebar-item-btn>.fi-icon{color:rgb(255 255 255/.5)}
.fi-main-sidebar .fi-sidebar-item-label{color:rgb(255 255 255/.84)}
.fi-main-sidebar .fi-sidebar-item-btn:hover,.fi-main-sidebar .fi-sidebar-item-btn:focus-visible{background:rgb(255 255 255/.07)!important}
.fi-main-sidebar .fi-sidebar-item-btn:hover>.fi-icon{color:#fff}
.fi-main-sidebar .fi-sidebar-item.fi-active>.fi-sidebar-item-btn{background:var(--gx-spark)!important}
.fi-main-sidebar .fi-sidebar-item.fi-active>.fi-sidebar-item-btn>.fi-icon,
.fi-main-sidebar .fi-sidebar-item.fi-active>.fi-sidebar-item-btn>.fi-sidebar-item-label{color:var(--gx-pine)!important;font-weight:600}
.fi-main-sidebar .fi-sidebar-item-grouped-border-part{background:rgb(255 255 255/.18)}
.fi-main-sidebar .fi-sidebar-item-badge-ctn .fi-badge{background:rgb(255 255 255/.1)!important;color:var(--gx-spark)!important;--tw-ring-color:transparent!important;box-shadow:none!important}
.fi-main-sidebar .fi-sidebar-item.fi-active .fi-sidebar-item-badge-ctn .fi-badge{background:var(--gx-pine)!important}
.fi-main-sidebar .fi-sidebar-footer,.fi-main-sidebar .fi-sidebar-database-notifications-btn{color:rgb(255 255 255/.8)}

/* Cards: white, soft, no heavy borders */
.fi-section,.fi-ta-ctn,.fi-wi-stats-overview-stat,.fi-wi-chart{border-radius:16px}
.fi-header-heading{letter-spacing:-.02em}

/* Coloured stat cards: a tinted icon tile and a thin tone line on top */
.gx-stat{position:relative;overflow:hidden}
.gx-stat::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:var(--gx-tone)}
.gx-stat .fi-wi-stats-overview-stat-label-ctn>.fi-icon{width:34px;height:34px;padding:8px;border-radius:10px;background:color-mix(in oklab,var(--gx-tone) 16%,transparent);color:var(--gx-tone-ink,var(--gx-tone))}
.gx-stat .fi-wi-stats-overview-stat-value{letter-spacing:-.02em}
.gx-tone-green{--gx-tone:#16A34A}
.gx-tone-leaf{--gx-tone:var(--gx-leaf)}
.gx-tone-sky{--gx-tone:#0284C7}
.gx-tone-amber{--gx-tone:#D97706}
.gx-tone-rose{--gx-tone:#E11D48}
.gx-tone-violet{--gx-tone:#7C3AED}
.gx-tone-spark{--gx-tone:#7FB800;--gx-tone-ink:#4D7000}
.dark .gx-tone-leaf{--gx-tone:#7FB59F}
.dark .gx-tone-spark{--gx-tone-ink:var(--gx-spark)}

/* Welcome band */
.gx-hello{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px 24px;padding:24px 26px;border-radius:18px;background:var(--gx-leaf);color:#fff;position:relative;overflow:hidden}
.gx-hello h2{font-size:1.45rem;font-weight:600;letter-spacing:-.02em;margin:0}
.gx-hello p{margin:.25rem 0 0;color:rgb(255 255 255/.72);font-size:.92rem}
.gx-hello .gx-hello-actions{display:flex;flex-wrap:wrap;gap:8px}
.gx-hello a.gx-chip{display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border-radius:999px;font-size:.85rem;font-weight:600;background:rgb(255 255 255/.1);color:#fff;transition:background .15s}
.gx-hello a.gx-chip:hover{background:rgb(255 255 255/.18)}
.gx-hello a.gx-chip.gx-chip-main{background:var(--gx-spark);color:var(--gx-pine)}
.gx-hello a.gx-chip .fi-icon{width:16px;height:16px}

/* Quick links: coloured icon tiles */
.gx-links{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.gx-links a{display:flex;gap:12px;align-items:flex-start;padding:12px;border-radius:12px;transition:background .15s}
.gx-links a:hover{background:color-mix(in oklab,var(--gx-tone) 8%,transparent)}
.gx-links .gx-tile{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;flex-shrink:0;background:color-mix(in oklab,var(--gx-tone) 15%,transparent);color:var(--gx-tone-ink,var(--gx-tone))}
.gx-links .gx-tile .fi-icon{width:20px;height:20px}
.gx-links b{display:block;font-weight:600;font-size:.9rem}
.gx-links small{display:block;font-size:.78rem;opacity:.62;margin-top:2px;line-height:1.35}
</style>
