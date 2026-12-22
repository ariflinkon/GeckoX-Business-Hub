<?php

namespace App\Services;

use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Connects the website with its online tools (config/tools.php): one account, one checkout, one licence.
 *
 * Signing in: the tool sends the visitor here with a random state; a signed-in customer goes back with a one-time code,
 * and the tool swaps that code for the account and its access over a signed server call. No personal data is in a link.
 */
class OnlineTools
{
    public const CODE_SECONDS = 60;

    public function __construct(protected LicenseSync $licenses) {}

    public static function is(?string $code): bool
    {
        return $code !== null && $code !== '' && config("tools.$code") !== null;
    }

    public function ready(string $code): bool
    {
        return self::is($code) && filled(config("tools.$code.secret"));
    }

    /** Where "Open" buttons lead. The tool starts the sign-in itself, so it can tie the answer to this browser. */
    public static function url(string $code, string $path = ''): string
    {
        return rtrim((string) config("tools.$code.url"), '/').'/'.ltrim($path, '/');
    }

    // ------------------------------------------------------------------ sign-in

    /** @param 'app'|'admin' $area */
    public function returnUrl(string $code, User $user, string $state, string $area): string
    {
        $ticket = Str::random(48);
        Cache::put('tool-code:'.hash('sha256', $ticket), ['tool' => $code, 'user' => $user->id, 'area' => $area], self::CODE_SECONDS);

        return self::url($code, 'sso').'?'.http_build_query(['code' => $ticket, 'state' => $state]);
    }

    /** @return array<string, mixed>|null null when the code is unknown, used, too old or another tool's */
    public function redeem(string $code, string $ticket): ?array
    {
        $found = Cache::pull('tool-code:'.hash('sha256', $ticket));
        $user = is_array($found) && $found['tool'] === $code ? User::find($found['user']) : null;
        if (! $user || ($found['area'] === 'admin' && $user->role !== 'admin')) {
            return null;
        }

        return [
            'area' => $found['area'],
            'user' => [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'email_verified' => $user->email_verified_at !== null,
                'phone' => $user->phone, 'company' => $user->company, 'locale' => app()->getLocale(), 'admin' => $user->role === 'admin',
            ],
            'access' => $this->access($code, $user),
        ];
    }

    // ------------------------------------------------------------------ access

    /**
     * What this customer may use now: a running paid licence before a trial, the bigger plan before the smaller one.
     * Without a running licence, the one that ended last, so the tool can say when it ended.
     *
     * @return array{license: string, plan: ?string, trial: bool, starts_at: ?int, ends_at: ?int, active: bool}|null
     */
    public function access(string $code, User $user): ?array
    {
        $this->licenses->refreshIfStale($user);
        $rank = Plan::query()->whereHas('product', fn ($q) => $q->where('license_product_code', $code))->where('is_trial', false)
            ->orderBy('price_bdt')->pluck('license_plan')->unique()->values()->flip();
        $running = fn (License $l): bool => in_array($l->state(), ['active', 'expiring'], true) && $l->expires_at !== null;
        $best = License::query()->where('user_id', $user->id)->where('product_code', $code)->whereIn('type', ['subscription', 'trial'])->get()
            ->sortByDesc(fn (License $l) => [(int) $running($l), (int) ! $l->isTrial(), (int) ($running($l) ? $rank->get($l->plan_code, 0) : 0), $l->expires_at?->timestamp ?? 0])->first();

        return $best === null ? null : [
            'license' => $best->license_id, 'plan' => $best->plan_code, 'trial' => $best->isTrial(),
            'starts_at' => ($best->activated_at ?? $best->issued_at)?->timestamp, 'ends_at' => $best->expires_at?->timestamp, 'active' => $running($best),
        ];
    }

    // ------------------------------------------------------------------ signed server calls

    /** Both directions sign the same way; the first word keeps a call for one direction from working in the other. */
    public static function signature(string $secret, string $direction, string $path, string $timestamp, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [$direction, $path, $timestamp, hash('sha256', $body)]), $secret);
    }

    /** A call from the tool to this website. */
    public function verify(string $code, Request $request): bool
    {
        $timestamp = (string) $request->header('X-GX-Timestamp');

        return $this->ready($code) && ctype_digit($timestamp) && abs(time() - (int) $timestamp) <= 60
            && hash_equals(self::signature((string) config("tools.$code.secret"), 'tool-to-site', '/'.$request->path(), $timestamp, $request->getContent()), strtolower((string) $request->header('X-GX-Signature')));
    }

    /** The sign-out link of the tool, made for one customer and good for a minute. */
    public function closes(string $code, User $user, string $time, string $signature): bool
    {
        return ctype_digit($time) && abs(time() - (int) $time) <= 60
            && hash_equals(self::signature((string) config("tools.$code.secret"), 'tool-to-site', "close/{$user->id}", $time, ''), strtolower($signature));
    }

    /**
     * Reads something public from the tool, such as the open tenders. Kept a few minutes; when the tool does not answer,
     * the last good answer is shown.
     *
     * @return array<string, mixed>|null
     */
    public function fetch(string $code, string $path, array $query = [], int $seconds = 300): ?array
    {
        if (! $this->ready($code)) {
            return null;
        }
        ksort($query);
        $key = 'tool-data:'.$code.':'.sha1($path.'?'.http_build_query($query));
        $kept = Cache::get($key);
        if (is_array($kept) && $kept['at'] > time() - $seconds) {
            return $kept['data'];
        }
        try {
            $body = json_encode((object) $query, JSON_UNESCAPED_UNICODE);
            $timestamp = (string) time();
            $response = Http::timeout(8)->connectTimeout(3)->acceptJson()->withHeaders([
                'X-GX-Timestamp' => $timestamp,
                'X-GX-Signature' => self::signature((string) config("tools.$code.secret"), 'site-to-tool', '/'.ltrim($path, '/'), $timestamp, $body),
            ])->withBody($body, 'application/json')->post(self::url($code, $path));
            if ($response->status() === 404) {
                return null;
            }
            $data = $response->throw()->json();
            if (! is_array($data)) {
                return $kept['data'] ?? null;
            }
            Cache::put($key, ['at' => time(), 'data' => $data], 86400);

            return $data;
        } catch (Throwable $e) {
            Log::warning("Online tool $code did not answer $path: ".$e->getMessage());

            return $kept['data'] ?? null;
        }
    }
}
