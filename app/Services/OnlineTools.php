<?php

namespace App\Services;

use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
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

    /** Where every "Open" button leads: the same way in for every tool (ToolController::start). */
    public static function openUrl(string $code): string
    {
        return route('tools.start', $code);
    }

    /** Whether the tool answers one of the signed admin addresses, so the page in Products shows live data. */
    public static function answers(?string $code, string $section): bool
    {
        return self::is($code) && in_array($section, (array) config("tools.$code.admin"), true);
    }

    public static function url(string $code, string $path = ''): string
    {
        return rtrim((string) config("tools.$code.url"), '/').'/'.ltrim($path, '/');
    }

    /** The video that shows how to use the tool, without its extension. */
    public static function video(?string $code): ?string
    {
        return self::is($code) ? config("tools.$code.video") : null;
    }

    /** A text of the shared pages: the tool's own words when it has them, else the ones all tools share (lang/{locale}/tools.php). */
    public static function text(string $code, string $key): string
    {
        return Lang::has("tools.$code.$key") ? __("tools.$code.$key") : __("tools.shared.$key");
    }

    // ------------------------------------------------------------------ sign-in

    /** @param 'app'|'admin' $area */
    public function returnUrl(string $code, User $user, string $state, string $area): string
    {
        $ticket = Str::random(48);
        Cache::put('tool-code:'.hash('sha256', $ticket), ['tool' => $code, 'user' => $user->id, 'area' => $area, 'locale' => app()->getLocale()], self::CODE_SECONDS);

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
            'user' => $this->account($code, $user, $found['locale'] ?? app()->getLocale()),
            'access' => $this->access($code, $user),
        ] + $this->licenses($code, $user);
    }

    /** @return array<string, mixed> what a tool learns about a person */
    protected function account(string $code, User $user, string $locale): array
    {
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'email_verified' => $user->email_verified_at !== null,
            'phone' => $user->phone, 'company' => $user->company, 'locale' => config("tools.$code.visitor_locale") ? $locale : app()->getLocale(), 'admin' => $user->role === 'admin',
            'two_factor' => $user->two_factor_at !== null,
        ];
    }

    // ------------------------------------------------------------------ first setup

    /**
     * Asks the tool what it needs to know before this customer can start. The page for it is here, the same for every tool.
     *
     * @return array{ready: bool, member?: bool, fields?: list<array<string, mixed>>}|null null when the tool has no setup to show here
     *
     * @throws Throwable when the tool does not answer
     */
    public function setup(string $code, User $user): ?array
    {
        $response = $this->send($code, 'site/setup', $this->person($code, $user), 8);

        return $response->status() === 404 ? null : $this->answer($response);
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, list<string>> what the tool did not accept, by answer; empty when it is done
     *
     * @throws Throwable when the tool does not answer
     */
    public function saveSetup(string $code, User $user, array $answers): array
    {
        // A tool may prepare its first page now, such as finding the matching tenders.
        $response = $this->send($code, 'site/setup/save', $this->person($code, $user) + ['answers' => $answers], 40);
        if ($response->status() === 422) {
            return $response->json('errors') ?: throw new RuntimeException('The tool refused the setup without a reason.');
        }
        $this->answer($response);

        return [];
    }

    /** @return array<string, mixed> */
    protected function person(string $code, User $user): array
    {
        return ['user' => $this->account($code, $user, app()->getLocale()), 'access' => $this->access($code, $user), 'locale' => app()->getLocale()] + $this->licenses($code, $user);
    }

    // ------------------------------------------------------------------ access

    /**
     * What this customer may use now: a running paid licence before a trial, the bigger plan before the smaller one.
     * Without a running licence, the one that ended last, so the tool can say when it ended.
     *
     * `status` is active, grace, expired, suspended or revoked. `entitlements` is what the plan allows, or null when the
     * License Panel has not told us.
     *
     * @return array{license: string, plan: ?string, trial: bool, starts_at: ?int, ends_at: ?int, active: bool, plan_name: ?string, status: string, grace_until: ?int, entitlements: array<string, mixed>|null}|null
     */
    public function access(string $code, User $user): ?array
    {
        $this->licenses->refreshIfStale($user);
        $rank = Plan::query()->whereHas('product', fn ($q) => $q->where('license_product_code', $code))->where('is_trial', false)
            ->orderBy('price_bdt')->pluck('license_plan')->unique()->values()->flip();
        $running = fn (License $l): bool => in_array($l->state(), ['active', 'expiring'], true) && $l->expires_at !== null;
        $all = License::query()->where('user_id', $user->id)->where('product_code', $code)->whereIn('type', ['subscription', 'trial'])->get();
        // The package that is given away is no paid one: it neither ends a trial nor goes before it.
        $paid = fn (License $l): bool => ! $l->isTrial() && $l->plan_code !== (config("tools.$code.free_plan") ?? '');
        if (config("tools.$code.paid_ends_trial") && $all->contains($paid)) {
            $all = $all->reject(fn (License $l) => $l->isTrial());
        }
        $best = $all
            ->sortByDesc(fn (License $l) => [(int) $running($l), (int) $paid($l), (int) ($running($l) ? $rank->get($l->plan_code, 0) : 0), $l->expires_at?->timestamp ?? 0])->first();

        return $best === null ? null : $this->shape($best, $running($best));
    }

    /**
     * Every licence of this customer, for a tool where one person has several businesses (`many`). Nothing for other tools.
     *
     * @return array{licenses?: list<array<string, mixed>>}
     */
    public function licenses(string $code, User $user): array
    {
        if (! config("tools.$code.many")) {
            return [];
        }

        return ['licenses' => License::query()->where('user_id', $user->id)->where('product_code', $code)->whereIn('type', ['subscription', 'trial'])->orderBy('id')->get()
            ->reject(fn (License $l): bool => $l->state() === 'converted')
            ->map(fn (License $l): array => $this->shape($l, in_array($l->state(), ['active', 'expiring'], true) && $l->expires_at !== null))->values()->all()];
    }

    /** @return array<string, mixed> one licence as a tool reads it */
    private function shape(License $best, bool $running): array
    {
        return [
            'license' => $best->license_id, 'plan' => $best->plan_code, 'trial' => $best->isTrial(),
            'starts_at' => ($best->activated_at ?? $best->issued_at)?->timestamp, 'ends_at' => $best->expires_at?->timestamp, 'active' => $running,
            'plan_name' => $best->plan_name, 'status' => match ($best->state()) {
                'active', 'expiring', 'pending' => 'active',
                'converted' => 'expired',
                default => $best->state(),
            }, 'grace_until' => $best->grace_until?->timestamp, 'entitlements' => $this->entitlements($best),
        ];
    }

    /**
     * From the licence itself, or from the last catalogue when the licence was read before the panel sent them.
     *
     * @return array<string, mixed>|null
     */
    protected function entitlements(License $license): ?array
    {
        $own = $license->raw['plan']['entitlements'] ?? null;
        if (is_array($own) && $own !== []) {
            return $own;
        }
        $plans = Product::where('license_product_code', $license->product_code)->first()?->license_snapshot['plans'] ?? [];

        return collect($plans)->firstWhere('code', $license->plan_code)['entitlements'] ?? null;
    }

    /** Tells the tool that a customer's licence changed. Best effort: the tool also asks by itself every 15 minutes. */
    public function changed(string $code, User $user): void
    {
        if (! self::is($code) || ! config("tools.$code.push") || ! $this->ready($code)) {
            return;
        }
        try {
            $this->call($code, 'site/access-changed', ['user' => $user->id], 3);
        } catch (Throwable $e) {
            Log::info("Online tool $code was not told about a licence change: ".$e->getMessage());
        }
    }

    /** "Sign out other devices" also ends the sessions in the tools. The device in hand is signed in again by itself. Best effort. */
    public function signOut(User $user): void
    {
        foreach (array_keys(array_filter((array) config('tools'), fn (array $tool) => $tool['sign_out'] ?? false)) as $code) {
            try {
                $this->ready($code) && $this->call($code, 'site/sign-out', ['user' => $user->id], 5);
            } catch (Throwable $e) {
                Log::warning("Online tool $code did not sign a customer out: ".$e->getMessage());
            }
        }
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
     * A signed call that is never kept: licence changes and the admin screens.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws Throwable when the tool is not set up, does not answer or refuses
     */
    public function call(string $code, string $path, array $data = [], int $seconds = 8): array
    {
        if (! $this->ready($code)) {
            throw new RuntimeException('The shared secret of this tool is not set.');
        }

        return $this->answer($this->send($code, $path, $data, $seconds));
    }

    /** @return array<string, mixed> */
    protected function answer(Response $response): array
    {
        $answer = $response->throw()->json();

        return is_array($answer) ? $answer : throw new RuntimeException('The tool gave an unreadable answer.');
    }

    /** @param array<string, mixed> $data */
    protected function send(string $code, string $path, array $data, int $seconds): Response
    {
        $body = json_encode((object) $data, JSON_UNESCAPED_UNICODE);
        $timestamp = (string) time();

        return Http::timeout($seconds)->connectTimeout(3)->acceptJson()->withHeaders([
            'X-GX-Timestamp' => $timestamp,
            'X-GX-Signature' => self::signature((string) config("tools.$code.secret"), 'site-to-tool', '/'.ltrim($path, '/'), $timestamp, $body),
        ])->withBody($body, 'application/json')->post(self::url($code, $path));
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
            $response = $this->send($code, $path, $query, 8);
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
