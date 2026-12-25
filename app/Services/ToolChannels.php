<?php

namespace App\Services;

use App\Models\License;
use App\Models\Plan;
use App\Models\ToolMessage;
use App\Support\Settings;

/**
 * Which ways of sending through this website the customers of an online tool have, by package and with a number a month. Only for a tool
 * whose messages leave from here ("messages" in config/tools.php) and that keeps no channels of its own. Until an administrator
 * chooses something on Channel control everything stays open, as it was before this existed.
 */
class ToolChannels
{
    private const GROUP = 'tool_channels';

    public static function keeps(string $code): bool
    {
        return (bool) config("tools.$code.channels_here");
    }

    /** @return list<string> */
    public static function plans(string $code): array
    {
        return Plan::query()->whereNotNull('license_plan')->whereHas('product', fn ($query) => $query->where('license_product_code', $code))->orderBy('sort')->pluck('license_plan')->unique()->values()->all();
    }

    /** @return array<string, array{mode: string, plans: array<string, array{on: bool, quota: int|null}>}> */
    public static function of(string $code): array
    {
        $kept = app(Settings::class)->group(self::GROUP)[$code] ?? [];
        $channels = [];
        foreach (ToolMessages::CHANNELS as $channel) {
            $channels[$channel] = ['mode' => $kept[$channel]['mode'] ?? 'on', 'plans' => []];
            foreach (self::plans($code) as $plan) {
                $channels[$channel]['plans'][$plan] = ($kept[$channel]['plans'][$plan] ?? []) + ['on' => true, 'quota' => null];
            }
        }

        return $channels;
    }

    /** @param array<string, array{mode: string, plans: array<string, array{on: bool, quota: int|null}>}> $channels */
    public static function save(string $code, array $channels): void
    {
        $settings = app(Settings::class);
        $settings->setGroup(self::GROUP, [$code => $channels] + $settings->group(self::GROUP));
    }

    /** Why this licence may not send this way now, or null. */
    public static function refusal(string $code, License $license, string $channel): ?string
    {
        $one = self::keeps($code) ? app(Settings::class)->group(self::GROUP)[$code][$channel] ?? null : null;
        if ($one === null) {
            return null;
        }
        $plan = ($one['plans'][$license->plan_code] ?? []) + ['on' => true, 'quota' => null];
        if ($one['mode'] === 'off' || ! $plan['on']) {
            return 'CHANNEL_OFF';
        }
        // The month of Dhaka, where the customers are.
        $since = now('Asia/Dhaka')->startOfMonth()->setTimezone(config('app.timezone'));

        return $plan['quota'] !== null && ToolMessage::query()->where(['product_code' => $code, 'license_id' => $license->license_id, 'channel' => $channel])
            ->where('state', '!=', 'refused')->where('created_at', '>=', $since)->count() >= $plan['quota'] ? 'MONTH_LIMIT' : null;
    }
}
