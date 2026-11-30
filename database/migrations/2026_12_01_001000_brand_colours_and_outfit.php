<?php

use App\Services\FontKit;
use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brand look of 2026-12-01 (ajl): black and white with Pine, Leaf, Spark and Cloud, and Outfit for English text.
 * A value is replaced only while it still has the previous default, so anything chosen in Admin → Theme & colours stays.
 */
return new class extends Migration
{
    private const OLD = [
        'primary' => '#4E7A1C', 'accent' => '#A3C83A', 'ink' => '#141A0E', 'paper' => '#F6F6F1', 'muted' => '#5C6552',
        'line' => '#E3E6DA', 'dark' => '#0B0F08', 'studio' => '#A3C83A', 'technology' => '#62902C',
        'font_display_en' => 'Geist', 'font_body_en' => 'Geist',
    ];

    private const NEW = [
        'primary' => '#2A4E45', 'accent' => '#D8FF85', 'ink' => '#0B0D0C', 'paper' => '#FFFFFF', 'muted' => '#5A625F',
        'line' => '#E5E8E3', 'dark' => '#0A211F', 'studio' => '#D8FF85', 'technology' => '#2A4E45',
        'font_display_en' => 'Outfit', 'font_body_en' => 'Outfit',
    ];

    public function up(): void
    {
        $this->swap(self::OLD, self::NEW);
        $this->badge('light', 'dark');
        $this->fonts();
    }

    public function down(): void
    {
        $this->swap(self::NEW, self::OLD);
        $this->badge('dark', 'light');
        $this->fonts();
    }

    /** Self-host the new font set (on failure the pages fall back to the Google Fonts link until Admin saves again). */
    private function fonts(): void
    {
        if (! app()->runningUnitTests()) {
            app(FontKit::class)->rebuild();
        }
    }

    /** The footer is deep green now, so the payment banner uses its dark version (still a choice in Admin → Payments). */
    private function badge(string $from, string $to): void
    {
        $row = DB::table('settings')->where('key', 'payment')->first();
        $payment = $row ? (json_decode((string) $row->value, true) ?: []) : null;
        if ($payment && ($payment['footer_badge_style'] ?? null) === $from) {
            $payment['footer_badge_style'] = $to;
            DB::table('settings')->where('key', 'payment')->update(['value' => json_encode($payment, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            app(Settings::class)->flush();
        }
    }

    private function swap(array $from, array $to): void
    {
        $row = DB::table('settings')->where('key', 'theme')->first();
        if (! $row) {
            return;
        }
        $theme = json_decode((string) $row->value, true) ?: [];
        foreach ($from as $k => $v) {
            if (isset($theme[$k]) && strcasecmp((string) $theme[$k], (string) $v) === 0) {
                $theme[$k] = $to[$k];
            }
        }
        DB::table('settings')->where('key', 'theme')->update(['value' => json_encode($theme, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        app(Settings::class)->flush();
    }
};
