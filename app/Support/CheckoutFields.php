<?php

namespace App\Support;

use App\Models\Plan;
use Illuminate\Validation\Rule;

/** The extra checkout questions from Admin → Settings → Checkout form, for one plan. */
class CheckoutFields
{
    /** company and domain are stored on the order itself; everything else goes into orders.extra. */
    public const COLUMNS = ['company', 'domain'];

    /** @return list<array<string, mixed>> */
    public static function for(Plan $plan): array
    {
        $kind = $plan->product?->type === 'package' ? 'packages' : 'software';

        return array_values(array_filter((array) setting('checkout.fields', []), fn ($f) => ! empty($f['enabled']) && ! empty($f['key'])
            && in_array($f['for'] ?? 'all', ['all', $kind], true)));
    }

    public static function options(array $field): array
    {
        $lines = fn ($text) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text))));
        $en = $lines($field['options']['en'] ?? '');
        $bn = $lines($field['options']['bn'] ?? '');

        // The English choice is stored, so reports read the same whatever language the buyer used.
        return collect($en)->mapWithKeys(fn ($v, $i) => [$v => is_bn() ? ($bn[$i] ?? $v) : $v])->all();
    }

    /** Validation rules, keyed by the input name. */
    public static function rules(Plan $plan): array
    {
        $rules = [];
        foreach (self::for($plan) as $f) {
            $r = [! empty($f['required']) ? 'required' : 'nullable'];
            $r[] = match ($f['type'] ?? 'text') {
                'email' => 'email',
                'number' => 'numeric',
                'select' => Rule::in(array_map('strval', array_keys(self::options($f)))),
                'textarea' => 'string',
                default => 'string',
            };
            $r[] = 'max:'.(($f['type'] ?? '') === 'textarea' ? 2000 : 190);
            $rules['f_'.$f['key']] = $r;
        }

        return $rules;
    }

    /** [order columns, extra answers keyed by the English question]. */
    public static function split(Plan $plan, array $input): array
    {
        $columns = [];
        $extra = [];
        foreach (self::for($plan) as $f) {
            $v = trim((string) ($input['f_'.$f['key']] ?? ''));
            if ($v === '') {
                continue;
            }
            if (in_array($f['key'], self::COLUMNS, true)) {
                $columns[$f['key']] = $v;
            } else {
                $extra[(string) ($f['label']['en'] ?? $f['key'])] = $v;
            }
        }

        return [$columns, $extra];
    }
}
