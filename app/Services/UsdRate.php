<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps Admin → Settings → Payment → "Exchange rate (৳ for $1)" in step with the market.
 * Runs daily (routes/console.php) and from the "Update USD rate now" button. The sources, the
 * sane range and the biggest accepted daily jump are in config/geckox.php → usd_rate; the admin
 * turns it on or off and can add or subtract a few Taka (e.g. to cover card conversion fees).
 */
class UsdRate
{
    /** @return array{ok: bool, rate?: float, market?: float, source?: string, message: string} */
    public function refresh(bool $manual = false): array
    {
        $pay = app(Settings::class)->group('payment');
        if (! $manual && ! ($pay['usd_auto'] ?? true)) {
            return ['ok' => false, 'message' => 'Automatic exchange rate is off.'];
        }

        [$market, $source, $inrPerUsd] = $this->market();
        if ($market === null) {
            Log::warning('USD rate: no source answered with a usable BDT rate; the rate was left as it is.');

            return ['ok' => false, 'message' => 'Could not get the rate from any source. The current rate stays.'];
        }

        $rate = round($market + (float) ($pay['usd_rate_adjust'] ?? 0), 2);
        $old = (float) ($pay['usd_rate'] ?? 0);
        $jump = (float) config('geckox.usd_rate.max_jump', 0.15);
        if (! $manual && $old > 0 && abs($rate - $old) / $old > $jump) {
            Log::warning("USD rate: {$source} says {$market}, more than ".($jump * 100)."% away from the current {$old}; not applied (use Update USD rate now to accept it).");
            $this->save(['usd_rate_checked_at' => now()->toIso8601String(), 'usd_rate_held' => $rate]);

            return ['ok' => false, 'message' => "The new rate ৳{$rate} is far from the current ৳{$old}, so it was not applied automatically."];
        }

        // Taka per Rupee from the same source (Taka per dollar ÷ Rupees per dollar), kept only inside its sane range.
        $inr = $inrPerUsd ? round($market / $inrPerUsd, 4) : null;
        $inrOk = $inr !== null && $inr >= (float) config('geckox.usd_rate.inr_min', 0.5) && $inr <= (float) config('geckox.usd_rate.inr_max', 5);

        $this->save(['usd_rate' => $rate, 'usd_rate_market' => $market, 'usd_rate_source' => $source,
            'usd_rate_checked_at' => now()->toIso8601String(), 'usd_rate_held' => null] + ($inrOk ? ['inr_rate' => $inr] : []));

        return ['ok' => true, 'rate' => $rate, 'market' => $market, 'source' => $source, 'message' => "৳{$rate} for \$1 (market ৳{$market}, {$source})."];
    }

    /** @return array{0: ?float, 1: ?string, 2: ?float} the first source's BDT-per-USD rate inside the sane range, and its INR-per-USD rate */
    protected function market(): array
    {
        [$min, $max] = [(float) config('geckox.usd_rate.min', 50), (float) config('geckox.usd_rate.max', 500)];
        foreach ((array) config('geckox.usd_rate.sources', []) as $name => $src) {
            try {
                $res = Http::timeout(10)->acceptJson()->get($src['url']);
                $v = $res->successful() ? (float) data_get($res->json(), $src['path']) : 0.0;
            } catch (Throwable $e) {
                Log::info("USD rate: {$name} failed: ".$e->getMessage());

                continue;
            }
            if ($v >= $min && $v <= $max) {
                $inr = isset($src['inr_path']) ? (float) data_get($res->json(), $src['inr_path']) : 0.0;

                return [round($v, 2), (string) $name, $inr > 0 ? $inr : null];
            }
        }

        return [null, null, null];
    }

    /** Writes only these keys into the payment group (the rest stays as the admin saved it). */
    protected function save(array $values): void
    {
        $stored = json_decode((string) Setting::where('key', 'payment')->value('value'), true) ?: [];
        app(Settings::class)->setGroup('payment', array_replace($stored, $values));
    }
}
