<?php

namespace App\Services;

use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tools with 'prices' => true keep their price table themselves. This copies it onto the product here and asks the tool what
 * a change of package costs in the middle of a term. See docs/online-tools.md.
 */
class ToolPrices
{
    private const PERIODS = [1 => 'monthly', 3 => 'quarterly', 6 => 'half_yearly', 12 => 'yearly'];

    private const NAMES = ['mobile' => ['Mobile', 'মোবাইল'], 'cloud' => ['Cloud', 'ক্লাউড'], 'both' => ['Mobile + Cloud', 'মোবাইল + ক্লাউড']];

    public function __construct(protected OnlineTools $tools) {}

    /** A tool that keeps its own prices and has not given any yet cannot be bought or opened: its page only takes enquiries. */
    public static function waiting(Product $product): bool
    {
        return config("tools.{$product->license_product_code}.prices") && $product->activePlans->isEmpty();
    }

    /**
     * What the packages hold, for the page of a tool that has no prices yet. It never says an amount.
     *
     * @return list<array{package: string, name: array, features: array, sizes: list<int>}>
     */
    public static function packages(Product $product): array
    {
        $sizes = config("tools.{$product->license_product_code}.sizes", []);

        return $sizes === [] ? [] : array_map(fn (string $p) => ['package' => $p, 'name' => array_combine(['en', 'bn'], self::NAMES[$p]), 'features' => self::features($p), 'sizes' => $sizes], array_keys(self::NAMES));
    }

    /** @return array{new: int, changed: int, hidden: int}|null null when the tool gave no usable answer; then nothing changes */
    public function sync(string $code): ?array
    {
        $product = Product::where('license_product_code', $code)->first();
        try {
            $rows = $product ? ($this->tools->call($code, 'site/plans')['rows'] ?? null) : null;
        } catch (Throwable $e) {
            Log::warning("Prices of $code were not read: ".$e->getMessage());

            return null;
        }
        if (! is_array($rows) || $rows === [] || collect($rows)->contains(fn ($r) => ! is_array($r) || ! isset(self::NAMES[$r['package'] ?? '']) || ! isset(self::PERIODS[$r['termMonths'] ?? 0])
            || ! is_int($r['workersUpTo'] ?? null) || ! is_int($r['price'] ?? null) || $r['price'] <= 0)) {
            return null;
        }

        return DB::transaction(function () use ($product, $rows) {
            $count = ['new' => 0, 'changed' => 0, 'hidden' => 0];
            $keep = [];
            // The catalogue sync may have made hidden packages without a price; they do not count.
            $opening = ! Plan::where(['product_id' => $product->id, 'is_trial' => false])->where('price_bdt', '>', 0)->exists();
            foreach (array_values($rows) as $i => $row) {
                $plan = Plan::firstOrNew(['product_id' => $product->id, 'license_plan' => "{$row['package']}-{$row['workersUpTo']}", 'license_months' => $row['termMonths'], 'is_trial' => false]);
                $new = ! $plan->exists || $plan->features === null;
                if ($new) {
                    $plan->fill($this->texts($row) + ['requires_license' => true, 'license_hosting' => 'cloud', 'is_popular' => $row['package'] === 'both' && $row['termMonths'] === 12]);
                }
                $plan->fill(['price_bdt' => $row['price'] / 100, 'billing_period' => self::PERIODS[$row['termMonths']], 'is_active' => true, 'sort' => $i + 2]);
                $count[$new ? 'new' : 'changed'] += $plan->isDirty() ? 1 : 0;
                $plan->save();
                $keep[] = $plan->id;
            }
            // The first prices open the sale, and with it the free trial. Later an administrator may switch the trial off.
            $opening && Plan::where(['product_id' => $product->id, 'is_trial' => true])->update(['is_active' => true]);
            $count['hidden'] = Plan::where(['product_id' => $product->id, 'is_trial' => false, 'is_active' => true])->whereNotIn('id', $keep)->update(['is_active' => false]);

            return $count;
        });
    }

    /** @param array<string, mixed> $row */
    private function texts(array $row): array
    {
        [$en, $bn] = self::NAMES[$row['package']];
        $workers = strtr((string) $row['workersUpTo'], ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']);   // also in the scheduler, where the language is English

        return [
            'name' => ['en' => "$en, up to {$row['workersUpTo']} workers", 'bn' => "$bn, $workers জন শ্রমিক পর্যন্ত"],
            'features' => self::features($row['package']),
        ];
    }

    private static function features(string $package): array
    {
        $line = fn (bool $included, string $en, string $bn) => ['text' => ['en' => $en, 'bn' => $bn], 'included' => $included];

        return [
            $line($package !== 'cloud', 'Android app, also without internet', 'Android অ্যাপ, নেট ছাড়াও চলে'),
            $line($package !== 'mobile', 'Every page in the browser of a computer', 'কম্পিউটারের ব্রাউজারে সব পাতা'),
            $line(true, 'All features and all staff accounts', 'সব ফিচার ও সব কর্মচারীর account'),
            $line(true, 'Your data stays when you change the package', 'প্যাকেজ বদলালেও সব হিসাব থাকে'),
        ];
    }

    /**
     * What it costs to go to this package now. Null when this is an ordinary purchase. `pay` is in Taka; null means not now.
     *
     * @return array{license: License, kind: string, pay: ?float, days: int}|null
     */
    public function change(Plan $plan, ?User $user): ?array
    {
        $code = (string) $plan->product?->license_product_code;
        if ($user === null || $plan->is_trial || ! config("tools.$code.prices") || ! preg_match('/^(mobile|cloud|both)-(\d+)$/', (string) $plan->license_plan, $m)) {
            return null;
        }
        $license = License::where(['user_id' => $user->id, 'product_code' => $code, 'type' => 'subscription'])->running()->where('expires_at', '>', now())->orderByDesc('expires_at')->first();
        if ($license === null || $license->plan_code === $plan->license_plan) {
            return null;
        }
        $none = ['license' => $license, 'kind' => 'silent', 'pay' => null, 'days' => 0];
        try {
            $answer = $this->tools->call($code, 'site/quote', ['user' => $user->id, 'package' => $m[1], 'workersUpTo' => (int) $m[2], 'termMonths' => $plan->termMonths()]);
        } catch (Throwable $e) {
            Log::warning("Package change of $code was not priced: ".$e->getMessage());

            return $none;
        }

        return match ($answer['kind'] ?? null) {
            'upgrade' => is_int($answer['pay'] ?? null) && $answer['pay'] > 0 ? ['kind' => 'upgrade', 'pay' => $answer['pay'] / 100, 'days' => (int) ($answer['daysLeft'] ?? 0)] + $none : $none,
            'later' => ['kind' => 'later'] + $none,
            default => $none,
        };
    }

    /** @param array{license: License, kind: string, pay: ?float, days: int} $change */
    public static function message(array $change): string
    {
        return __(['upgrade' => 'site.checkout.change', 'later' => 'site.checkout.change_later'][$change['kind']] ?? 'site.checkout.change_silent', [
            'id' => $change['license']->license_id, 'date' => $change['license']->expires_at->format('d M Y'), 'days' => app()->getLocale() === 'bn' ? bn_digits((string) $change['days']) : $change['days'],
        ]);
    }

    /** The same quote with this Taka amount instead of the package's price. */
    public static function apply(array $quote, float $pay): array
    {
        $shown = $quote['currency'] === 'BDT' ? $pay : round($pay / max(0.000001, $quote['fx_rate']), 2);

        return ['list' => $shown, 'list_bdt' => $pay, 'subtotal' => $shown, 'subtotal_bdt' => $pay, 'custom' => null] + $quote;
    }
}
