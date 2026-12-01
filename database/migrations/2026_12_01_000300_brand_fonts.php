<?php

use App\Services\FontKit;
use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New default fonts (ajl, 2026-11-30): Geist for English, Anek Bangla headings + Noto Sans Bengali text for Bangla.
 * Hind Siliguri is replaced wherever it is set; the other fonts change only if they still have the old defaults.
 * Then the fonts are copied to the site (if the server cannot reach Google, pages keep the Google link until
 * Admin → Appearance is saved).
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'theme')->first();
        if ($row) {
            $theme = json_decode((string) $row->value, true) ?: [];
            $old = ['font_display_en' => 'Bricolage Grotesque', 'font_body_en' => 'Instrument Sans'];
            foreach ($old as $k => $v) {
                if (($theme[$k] ?? $v) === $v) {
                    $theme[$k] = 'Geist';
                }
            }
            foreach (['font_display_bn' => 'Anek Bangla', 'font_body_bn' => 'Noto Sans Bengali'] as $k => $v) {
                if (($theme[$k] ?? 'Hind Siliguri') === 'Hind Siliguri') {
                    $theme[$k] = $v;
                }
            }
            DB::table('settings')->where('key', 'theme')->update(['value' => json_encode($theme, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
        app(Settings::class)->flush();

        if (! app()->runningUnitTests()) {
            app(FontKit::class)->rebuild();
        }
    }

    public function down(): void {}
};
