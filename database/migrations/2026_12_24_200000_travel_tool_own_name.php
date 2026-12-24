<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The travel software has a name of its own, and its messages are no longer part of every package (Catalog, Software, the tool, Channel control).
 * Only texts that still are as the first migration wrote them are changed. What an administrator typed stays.
 */
return new class extends Migration
{
    private const CODE = 'geckox-travel';

    private const NAMES = [['GeckoX Travel', 'Travel & Umrah'], ['GeckoX ট্রাভেল', 'ট্রাভেল ও উমরাহ']];

    /** The count of messages in a line of a package. Business was changed from 10,000 to 3,000 by hand after going live. */
    private const MESSAGES = ['/^(\d+ GB for papers), [\d,]+ messages a month$/u', '/^(কাগজপত্রে [০-৯\d]+ GB), মাসে [০-৯\d,]+(?:টি)? মেসেজ$/u'];

    public function up(): void
    {
        $product = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($product === null) {
            return;
        }
        $name = json_decode((string) $product->name, true) ?: [];
        $new = str_replace(array_column(self::NAMES, 0), array_column(self::NAMES, 1), $name);
        // The hourly sync gives a new product its English name in both languages.
        ($new['bn'] ?? null) === self::NAMES[0][1] && $new['bn'] = self::NAMES[1][1];
        if ($new !== $name) {
            DB::table('products')->where('id', $product->id)->update(['name' => json_encode($new, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
        foreach (DB::table('plans')->where('product_id', $product->id)->get(['id', 'features']) as $plan) {
            $lines = json_decode((string) $plan->features, true) ?: [];
            $changed = array_map(function ($line) {
                if (is_array($line['text'] ?? null)) {
                    $line['text'] = array_map(fn ($text) => is_string($text) ? preg_replace(self::MESSAGES, '$1', $text) : $text, $line['text']);
                }

                return $line;
            }, $lines);
            if ($changed !== $lines) {
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode($changed, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }
        Menu::flush();
    }

    public function down(): void
    {
        // Texts only. Nothing depends on them.
    }
};
