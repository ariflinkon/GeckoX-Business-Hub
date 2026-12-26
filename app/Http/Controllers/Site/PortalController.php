<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Services\LicenseSync;
use App\Services\PlanChange;
use App\Services\Pricing;
use App\Services\StoreApi;
use App\Services\StoreApiException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Throwable;

/**
 * Customer portal: licenses (from the License Panel, cached locally), devices, renewals, orders and profile.
 * Pages read the local copy; it is refreshed by webhooks and, as a fallback, when it is older than a few minutes.
 */
class PortalController extends Controller
{
    public function __construct(protected StoreApi $api, protected LicenseSync $sync) {}

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $this->sync->refreshIfStale($user);
        $licenses = $user->licenses()->with('product.category')->get();
        $orders = $this->orders($request)->take(5)->get();
        $attention = $licenses->filter(fn (License $l) => in_array($l->state(), ['expiring', 'grace', 'expired'], true) && $l->renewable());

        return view('portal.dashboard', [
            'user' => $user,
            'licenses' => $licenses,
            'attention' => $attention,
            'orders' => $orders,
            'stats' => [
                'active' => $licenses->filter(fn ($l) => in_array($l->state(), ['active', 'expiring', 'pending'], true))->count(),
                'expiring' => $licenses->filter(fn ($l) => $l->state() === 'expiring')->count(),
                'devices' => $licenses->sum('active_devices'),
                'orders' => $this->orders($request)->count(),
            ],
        ]);
    }

    public function subscriptions(Request $request)
    {
        return $this->list($request, true);
    }

    public function licenses(Request $request)
    {
        return $this->list($request, false);
    }

    protected function list(Request $request, bool $subscriptions)
    {
        $user = $request->user();
        $this->sync->refreshIfStale($user);
        [$licenses, $others] = $user->licenses()->with('product.category')->get()->partition(fn (License $l) => $l->soldAsSubscription() === $subscriptions);
        if ($licenses->isEmpty() && $others->isNotEmpty()) {
            // An older link or e-mail: everything this customer has is on the other list.
            $request->session()->reflash();

            return redirect()->route($subscriptions ? 'portal.licenses' : 'portal.subscriptions', $request->query());
        }
        $filter = (string) $request->query('state', '');
        if ($filter !== '') {
            $licenses = $licenses->filter(fn (License $l) => $l->state() === $filter);
        }

        return view('portal.licenses', compact('user', 'licenses', 'filter', 'subscriptions'));
    }

    public function license(Request $request, string $licenseId)
    {
        $user = $request->user();
        $license = $this->find($request, $licenseId);

        // Devices change on the customer's computers, so re-read this one license when the copy is not fresh.
        if ($this->api->configured() && (! $license->synced_at || $license->synced_at->lt(now()->subMinutes((int) setting('license.device_refresh_minutes', 2))))) {
            try {
                $license = $this->sync->store($user, $this->api->license($user, $license->license_id));
            } catch (StoreApiException $e) {
                if ($e->errorCode === 'NOT_FOUND') {
                    $license->delete();

                    return redirect()->route('portal.licenses')->with('status', __('portal.gone'));
                }
                Log::warning('Portal license refresh failed: '.$e->getMessage());
            } catch (Throwable $e) {
                Log::warning('Portal license refresh failed: '.$e->getMessage());
            }
        }

        $renewPlans = $license->renewPlans();
        $upgradePlans = $license->upgradePlans();
        // Prices in the visitor's currency, with the customer's own (e.g. kept renewal) price when they have one.
        $pricing = app(Pricing::class);
        $quotes = $renewPlans->mapWithKeys(fn (Plan $p) => [$p->id => $pricing->quote($p, $user, true)])->all()
            + $upgradePlans->mapWithKeys(fn (Plan $p) => [$p->id => $pricing->quote($p, $user, false)])->all();

        return view('portal.license', [
            'user' => $user,
            'license' => $license,
            'renewPlans' => $renewPlans,
            'upgradePlans' => $upgradePlans,
            'quotes' => $quotes,
            'changes' => app(PlanChange::class)->offers($license),
            'orders' => Order::where('user_id', $user->id)->where(fn ($q) => $q->where('renew_license_id', $license->license_id)->orWhere('change_license_id', $license->license_id)->orWhere('id', $license->order_id))->latest()->get(),
        ]);
    }

    /**
     * One-click renewal link from a reminder (e-mail, SMS, WhatsApp): signs the customer in and opens checkout for the
     * renewal, or for a trial the upgrade. Signed, valid 30 days, and void once the password changes (like the order e-mail link).
     */
    public function quickRenew(Request $request, string $licenseId)
    {
        $license = License::with('user')->where('license_id', strtoupper($licenseId))->firstOrFail();
        $user = $license->user;
        if (! $request->hasValidSignature() || ! $user || $user->isStaff() || ! hash_equals($user->magicHash(), (string) $request->query('h'))) {
            return redirect()->route('login')->with('status', __('site.mail.magic_expired'));
        }
        if (Auth::id() !== $user->id) {
            Auth::login($user, true);
            $request->session()->regenerate();
        }
        if ($license->upgradeable() && ($plan = $license->upgradePlans()->first())) {
            return redirect()->route('checkout.show', ['plan' => $plan->id, 'upgrade' => $license->license_id]);
        }
        if ($plan = $license->bestRenewPlan()) {
            return redirect()->route('checkout.show', ['plan' => $plan->id, 'renew_license' => $license->license_id]);
        }

        return redirect()->to($license->portalUrl());
    }

    public function resetKey(Request $request, string $licenseId)
    {
        $user = $request->user();
        $license = $this->find($request, $licenseId);
        $request->validate(['confirm' => 'accepted']);

        try {
            $res = $this->api->resetKey($user, $license->license_id);
            $this->sync->store($user, (array) ($res['license'] ?? $license->raw ?? []) + ['license_id' => $license->license_id], (string) ($res['key'] ?? ''));
        } catch (Throwable $e) {
            return back()->withErrors(['portal' => $this->message($e)]);
        }

        return back()->with('status', __('portal.key_reset_done'))->with('reveal', true);
    }

    public function releaseDevice(Request $request, string $licenseId, int $deviceId)
    {
        $user = $request->user();
        $license = $this->find($request, $licenseId);

        try {
            $res = $this->api->releaseDevice($user, $license->license_id, $deviceId);
            if (! empty($res['license'])) {
                $this->sync->store($user, (array) $res['license']);
            } else {
                $license->forceFill(['synced_at' => null])->save();   // re-read on the next page view
            }
        } catch (Throwable $e) {
            return back()->withErrors(['portal' => $this->message($e)]);
        }

        $left = $res['releases_left'] ?? null;

        return back()->with('status', __('portal.device_released').($left !== null ? ' '.trans_choice('portal.releases_left', (int) $left, ['n' => bn_digits((string) $left)]) : ''));
    }

    public function refresh(Request $request)
    {
        try {
            $this->sync->refresh($request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['portal' => $this->message($e)]);
        }

        return back()->with('status', __('portal.refreshed'));
    }

    public function orderList(Request $request)
    {
        return view('portal.orders', ['user' => $request->user(), 'orders' => $this->orders($request)->with('plan.product')->paginate(20)]);
    }

    public function profile(Request $request)
    {
        return view('portal.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|min:6|max:30',
            'company' => 'nullable|string|max:190',
        ]);
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'], 'company' => $data['company'] ?? null]);
        if ($user->isDirty('phone')) {
            $user->phone_verified_at = null;
        }
        $user->save();

        if ($this->api->configured()) {
            try {
                $this->api->upsertCustomer($user);
            } catch (Throwable $e) {
                Log::warning('Customer upsert failed for user '.$user->id.': '.$e->getMessage());
            }
        }

        return back()->with('status', __('portal.saved'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->forceFill(['password' => Hash::make($request->input('password'))])->save();
        $request->session()->regenerate();

        return back()->with('status', __('portal.password_changed'));
    }

    // ------------------------------------------------------------------ helpers

    protected function find(Request $request, string $licenseId): License
    {
        return License::where('user_id', $request->user()->id)->where('license_id', strtoupper($licenseId))->firstOrFail();
    }

    protected function orders(Request $request)
    {
        $user = $request->user();

        return Order::where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->latest();
    }

    protected function message(Throwable $e): string
    {
        if ($e instanceof StoreApiException) {
            return match ($e->errorCode) {
                'RATE_LIMITED', 'LIMIT_REACHED' => __('portal.limit_reached'),
                'NETWORK', 'BAD_RESPONSE', 'NOT_CONFIGURED' => __('portal.server_unreachable'),
                default => $e->getMessage(),
            };
        }
        report($e);

        return __('portal.server_unreachable');
    }
}
