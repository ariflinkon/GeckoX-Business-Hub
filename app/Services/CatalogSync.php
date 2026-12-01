<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pulls the License Panel catalog into the website.
 *
 * - A panel product becomes a website product (matched by license_product_code). New ones start hidden,
 *   so nothing goes on sale before it has a price and a landing page.
 * - Subscription products get one plan per panel plan (plus a "free trial" plan when the panel plan has trial days).
 * - Device products (Excel / desktop / Android) get one plan per license option (lifetime, term:N, trial:MIN).
 * - New plans start hidden with price 0; prices, texts and pictures are only ever edited on the website.
 * - A plan or product that disappears from the panel is hidden here (selling it would fail at delivery).
 */
class CatalogSync
{
    public function __construct(protected StoreApi $api) {}

    /** @return array{created:int, updated:int, plans_created:int, hidden:int} */
    public function run(): array
    {
        $catalog = $this->api->catalog();
        $stats = ['created' => 0, 'updated' => 0, 'plans_created' => 0, 'hidden' => 0];

        DB::transaction(function () use ($catalog, &$stats) {
            $seen = [];
            foreach ($catalog as $p) {
                $code = (string) ($p['code'] ?? '');
                if ($code === '') {
                    continue;
                }
                $seen[] = $code;
                $product = Product::where('license_product_code', $code)->first();
                $kind = ($p['kind'] ?? 'device') === 'subscription' ? 'subscription' : 'device';
                if (! $product) {
                    $product = Product::create([
                        'division' => 'technology',
                        'type' => 'saas',
                        'source' => 'license',
                        'name' => ['en' => $p['name'] ?? $code, 'bn' => $p['name'] ?? $code],
                        'slug' => $this->uniqueSlug((string) ($p['name'] ?? $code)),
                        'license_product_code' => $code,
                        'is_active' => false,
                        'sort' => 100,
                    ]);
                    $stats['created']++;
                } else {
                    $stats['updated']++;
                }
                $product->forceFill([
                    // File new products under the matching category; an admin's choice is kept afterwards.
                    'product_category_id' => $product->product_category_id ?? ProductCategory::forLicenseCategories((array) ($p['categories'] ?? []))?->id,
                    'hosting' => in_array($p['hosting'] ?? null, ['cloud', 'self_hosted', 'both'], true) ? $p['hosting'] : $product->hosting,
                    'source' => 'license',
                    'license_kind' => $kind,
                    'license_snapshot' => $p,
                    'license_synced_at' => now(),
                ])->save();

                $stats['plans_created'] += $kind === 'subscription'
                    ? $this->syncServerPlans($product, (array) ($p['plans'] ?? []))
                    : $this->syncDevicePlans($product, (array) ($p['license_options'] ?? []));
            }

            // Products the panel no longer sells.
            $stats['hidden'] += Product::where('source', 'license')->whereNotNull('license_product_code')
                ->whereNotIn('license_product_code', $seen)->where('is_active', true)->update(['is_active' => false]);
        });

        cache()->forever('geckox.catalog_synced_at', now()->toIso8601String());
        Menu::flush(); // the bulk "hide" above fires no model events

        return $stats;
    }

    protected function syncServerPlans(Product $product, array $plans): int
    {
        $created = 0;
        $codes = [];
        foreach ($plans as $i => $pl) {
            $code = (string) ($pl['code'] ?? '');
            if ($code === '') {
                continue;
            }
            $codes[] = $code;
            $months = max(1, (int) ($pl['billing_months'] ?? 12));
            $paid = Plan::where('product_id', $product->id)->where('license_plan', $code)->where('is_trial', false)->first();
            if (! $paid) {
                Plan::create([
                    'product_id' => $product->id,
                    'name' => ['en' => $pl['name'] ?? Str::headline($code), 'bn' => $pl['name'] ?? Str::headline($code)],
                    'price_bdt' => 0,
                    'billing_period' => $this->periodFor($months),
                    'duration_days' => in_array($months, [1, 3, 6, 12], true) ? null : $months * 30,
                    'license_plan' => $code,
                    'license_months' => $months,
                    'requires_license' => true,
                    'is_active' => false,
                    'sort' => 10 + $i * 10,
                ]);
                $created++;
            }
            if ((int) ($pl['trial_days'] ?? 0) > 0
                && ! Plan::where('product_id', $product->id)->where('license_plan', $code)->where('is_trial', true)->exists()) {
                Plan::create([
                    'product_id' => $product->id,
                    'name' => ['en' => ($pl['name'] ?? Str::headline($code)).' — free trial', 'bn' => ($pl['name'] ?? Str::headline($code)).' — ফ্রি ট্রায়াল'],
                    'summary' => ['en' => (int) $pl['trial_days'].' days free', 'bn' => (int) $pl['trial_days'].' দিন ফ্রি'],
                    'price_bdt' => 0,
                    'billing_period' => 'one_time',
                    'duration_days' => (int) $pl['trial_days'],
                    'license_plan' => $code,
                    'is_trial' => true,
                    'requires_license' => true,
                    'is_active' => false,
                    'sort' => 5 + $i * 10,
                ]);
                $created++;
            }
        }
        Plan::where('product_id', $product->id)->whereNotNull('license_plan')->whereNotIn('license_plan', $codes)->update(['is_active' => false]);

        return $created;
    }

    protected function syncDevicePlans(Product $product, array $options): int
    {
        $created = 0;
        foreach ($options as $i => $opt) {
            $opt = (string) $opt;
            if (Plan::where('product_id', $product->id)->where('license_plan_code', $opt)->exists()) {
                continue;
            }
            [$en, $bn, $period, $days] = $this->describeOption($opt);
            Plan::create([
                'product_id' => $product->id,
                'name' => ['en' => $en, 'bn' => $bn],
                'price_bdt' => 0,
                'billing_period' => $period,
                'duration_days' => $days,
                'license_plan_code' => $opt,
                'is_trial' => str_starts_with($opt, 'trial:'),
                'requires_license' => true,
                'is_active' => false,
                'sort' => 10 + $i * 10,
            ]);
            $created++;
        }
        Plan::where('product_id', $product->id)->whereNull('license_plan')->whereNotNull('license_plan_code')
            ->whereNotIn('license_plan_code', $options ?: ['-'])->update(['is_active' => false]);

        return $created;
    }

    /** @return array{0:string,1:string,2:string,3:?int} */
    protected function describeOption(string $opt): array
    {
        if ($opt === 'lifetime') {
            return ['Lifetime license', 'লাইফটাইম লাইসেন্স', 'lifetime', null];
        }
        if (preg_match('/^term:(\d+)$/', $opt, $m)) {
            $n = (int) $m[1];

            return [$n === 12 ? '1 year' : ($n === 24 ? '2 years' : $n.' month'.($n > 1 ? 's' : '')),
                $n === 12 ? '১ বছর' : ($n === 24 ? '২ বছর' : bn_digits($n).' মাস'), $this->periodFor($n), in_array($n, [1, 3, 6, 12], true) ? null : $n * 30];
        }
        if (preg_match('/^trial:(\d+)$/', $opt, $m)) {
            $min = (int) $m[1];
            $label = $min % 1440 === 0 ? ($min / 1440).' day' . ($min / 1440 > 1 ? 's' : '') : round($min / 60).' hours';
            $bn = $min % 1440 === 0 ? bn_digits($min / 1440).' দিন' : bn_digits(round($min / 60)).' ঘণ্টা';

            return ['Free trial — '.$label, 'ফ্রি ট্রায়াল — '.$bn, 'one_time', max(1, (int) ceil($min / 1440))];
        }

        return [$opt, $opt, 'one_time', null];
    }

    protected function periodFor(int $months): string
    {
        return match ($months) {
            1 => 'monthly', 3 => 'quarterly', 6 => 'half_yearly', 12 => 'yearly', default => 'one_time',
        };
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        for ($i = 2; Product::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
