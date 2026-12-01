<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Division colours move into the brand family (ajl, 2026-11-30: no off-brand orange/blue next to the olive palette).
 * Only replaced where they still have the old defaults; colours chosen in Admin → Appearance are kept.
 */
return new class extends Migration
{
    private const OLD = ['studio' => '#FF5B24', 'technology' => '#2E5BFF'];

    private const NEW = ['studio' => '#A3C83A', 'technology' => '#62902C'];

    public function up(): void
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(array $from, array $to): void
    {
        $row = DB::table('settings')->where('key', 'theme')->first();
        if (! $row) {
            return;
        }
        $theme = json_decode((string) $row->value, true) ?: [];
        foreach ($from as $k => $v) {
            if (isset($theme[$k]) && strcasecmp($theme[$k], $v) === 0) {
                $theme[$k] = $to[$k];
            }
        }
        DB::table('settings')->where('key', 'theme')->update(['value' => json_encode($theme, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        app(Settings::class)->flush();
    }
};
