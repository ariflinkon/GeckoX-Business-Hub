<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\AdminNotification;
use App\Models\CheckoutCart;
use App\Models\Coupon;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Services\CartRecovery;
use App\Services\EpsGateway;
use App\Services\Mail\AccountMail;
use App\Services\Marketing\Contacts;
use App\Services\OrderFulfillment;
use App\Services\OrderLifecycle;
use App\Services\PlanChange;
use App\Services\Pricing;
use App\Services\ToolPrices;
use App\Services\Tracking;
use App\Support\CheckoutFields;
use App\Support\TrackEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CheckoutController extends Controller
{
    protected function available(Plan $plan): void
    {
        abort_unless($plan->is_active && $plan->product?->is_active, 404);
    }

    protected function methods(Plan $plan, EpsGateway $eps): array
    {
        if ((float) $plan->price_bdt <= 0) {
            return ['free'];
        }

        return array_values(array_filter([
            $eps->enabled() ? 'eps' : null,
            setting('payment.manual_enabled') && ! empty(setting('payment.manual_methods')) ? 'manual' : null,
        ]));
    }

    public function show(Request $request, Plan $plan, EpsGateway $eps)
    {
        $this->available($plan);
        if ($elsewhere = $this->insteadOf($request, $plan)) {
            return $elsewhere;
        }
        $data = $this->prepare($request, $plan, $eps);
        // Server copy of the checkout step, same event id as the browser pixel.
        $user = $request->user();
        app(Tracking::class)->send('InitiateCheckout', ['email' => $user?->email, 'phone' => $user?->phone, 'name' => $user?->name, 'id' => $user?->id], $data['trackEvents'][0]['data'], $data['trackEvents'][0]['id'], $request);

        return view('site.checkout', $data);
    }

    /** The order form saves itself (e-mail / phone typed) so an unfinished order can be followed up. */
    public function capture(Request $request, Plan $plan, CartRecovery $carts)
    {
        $this->available($plan);
        $data = $request->validate([
            'email' => 'nullable|string|max:190', 'phone' => 'nullable|string|max:30', 'name' => 'nullable|string|max:120',
            'coupon' => 'nullable|string|max:40', 'token' => 'nullable|string|max:40',
        ]);
        $cart = $carts->capture($request, $plan, $data);

        return response()->json(['token' => $cart?->token]);
    }

    /** Link in a reminder: back to the order form, filled in, with the reminder's coupon if it had one. */
    public function recover(Request $request, string $token)
    {
        $cart = CheckoutCart::with('plan.product')->where('token', $token)->firstOrFail();
        // Only a paid order ends the checkout: an unpaid one never blocks ordering again with full payment options.
        if ($cart->status === 'converted' && $cart->order?->isPaid()) {
            return redirect()->to($cart->order->statusUrl());
        }
        abort_unless($cart->plan?->is_active && $cart->plan->product?->is_active, 404);
        $cart->forceFill(['clicked_at' => $cart->clicked_at ?? now(), 'status' => $cart->status === 'lost' ? 'open' : $cart->status, 'last_activity_at' => now()])->save();
        $request->session()->put('cart_token', $cart->token);
        app()->setLocale($cart->locale);

        $coupon = $request->query('c') ?: $cart->coupon_code;

        return redirect()->to(route('checkout.show', $cart->plan).($coupon ? '?coupon='.urlencode($coupon) : ''))
            ->withInput(array_filter(['customer_name' => $cart->name, 'email' => $cart->email, 'phone' => $cart->phone, 'login_email' => $cart->email]));
    }

    public function stopReminders(string $token)
    {
        $cart = CheckoutCart::where('token', $token)->firstOrFail();
        if ($cart->status === 'open') {
            $cart->forceFill(['status' => 'stopped'])->save();
        }

        return request()->isMethod('post') ? response()->noContent() : view('site.message', ['heading' => __('site.recovery.stopped'), 'text' => __('site.recovery.stopped_text')]);
    }

    /** Everything the order form needs for one plan; also used by a product's sales page. */
    public function prepare(Request $request, Plan $plan, EpsGateway $eps): array
    {
        $plan->loadMissing('product');
        $methods = $this->methods($plan, $eps);
        $user = $request->user();
        if ($user && $request->isMethod('get')) {
            app(CartRecovery::class)->capture($request, $plan, ['coupon' => $request->query('coupon')]);
        }
        [$renewLicense, $autoRenew, $upgradeLicense] = $this->licenseTargets($request, $plan);
        $renewal = $renewLicense !== null || $autoRenew !== null || ($request->boolean('renew') && auth()->check());
        $trackEvents = [['event' => 'InitiateCheckout', 'data' => TrackEvents::plan($plan), 'id' => 'ic-'.$plan->id.'-'.substr(sha1($request->session()->getId()), 0, 12)]];

        $change = $this->planChange($request, $plan);
        $quote = $change ? app(PlanChange::class)->price($change) : app(Pricing::class)->quote($plan, $user, $renewal);
        // The same for a tool that keeps its own table of prices and says itself what is left to pay.
        $toolChange = $renewal || $upgradeLicense ? null : app(ToolPrices::class)->change($plan, $user);
        if ($toolChange && $toolChange['pay'] !== null) {
            $quote = ToolPrices::apply($quote, $toolChange['pay']);
        }
        $customPrice = $quote['custom'];
        $coupon = null;
        $couponError = null;
        // A code typed in, from a reminder link, or applied from a popup campaign (kept in the session).
        // The difference for days already paid takes no coupon.
        if (! $change && ! $toolChange && ($code = $request->query('coupon', old('coupon', $request->session()->get('coupon'))))) {
            $coupon = Coupon::findCode($code);
            $problem = $coupon ? $coupon->problemFor($plan, $this->couponContext($user, $renewal, $quote)) : 'invalid';
            if ($problem) {
                // A popup's coupon that does not fit this package is simply not shown.
                $couponError = $request->query('coupon', old('coupon')) ? Coupon::message($problem) : null;
                $coupon = null;
            }
        }
        // $discount and $total are in Taka (what EPS / bKash charge); $display is what the visitor sees (৳, ₹ or $).
        $discount = $coupon ? $coupon->discountOn($quote['subtotal_bdt'], 'BDT') : 0;
        $total = max(0, $quote['subtotal_bdt'] - $discount);
        $display = app(Pricing::class)->display($quote, $discount, $total);

        return compact('plan', 'methods', 'renewal', 'renewLicense', 'autoRenew', 'upgradeLicense', 'trackEvents', 'coupon', 'couponError', 'discount', 'total', 'display', 'customPrice', 'change', 'toolChange');
    }

    /** A bigger package for the running licence, unless they want a separate licence. */
    protected function planChange(Request $request, Plan $plan): ?array
    {
        return $request->boolean('new_license') ? null : app(PlanChange::class)->for($request->user(), $plan);
    }

    /** A running package that $plan cannot change now: to the same package for the term they have, or to their licence with the reason. */
    protected function insteadOf(Request $request, Plan $plan)
    {
        $found = $request->boolean('new_license') ? null : app(PlanChange::class)->instead($request->user(), $plan);

        return match (true) {
            $found === null => null,
            $found['plan'] !== null => redirect()->route('checkout.show', $found['plan']),
            default => redirect()->route('portal.license', $found['license']->license_id)
                ->with('status', __('portal.change_wait', ['plan' => $plan->tr('name'), 'date' => bn_digits($found['license']->expires_at->translatedFormat('d M Y'))])),
        };
    }

    /** What the coupon rules may look at (customer, renewal or new purchase, currency and amount). */
    protected function couponContext(?User $user, bool $renewal, array $quote, ?string $email = null): array
    {
        return ['user' => $user, 'email' => $user?->email ?? $email, 'renewal' => $renewal, 'currency' => $quote['currency'], 'amount' => $quote['subtotal'], 'amount_bdt' => $quote['subtotal_bdt']];
    }

    /**
     * Which existing license this purchase is for:
     *  [renew]   the license picked in the portal (?renew_license=LIC-…),
     *  [auto]    else the customer's own license of the same product that this plan can extend: buying the same package
     *            again adds its time onto that license instead of being refused (unless they tick "buy a separate license"),
     *  [upgrade] a trial being turned into a paid license (?upgrade=LIC-…).
     *
     * @return array{0: ?License, 1: ?License, 2: ?License}
     */
    protected function licenseTargets(Request $request, Plan $plan, ?string $renewId = null, ?string $upgradeId = null): array
    {
        $renew = $this->renewLicense($request, $plan, $renewId);
        $upgrade = $renew ? null : $this->upgradeLicense($request, $plan, $upgradeId);
        $auto = ($renew || $upgrade || $request->boolean('new_license')) ? null : $this->sameProductLicense($plan);

        return [$renew, $auto, $upgrade];
    }

    public function store(Request $request, Plan $plan, EpsGateway $eps, OrderFulfillment $fulfillment)
    {
        $this->available($plan);
        $methods = $this->methods($plan, $eps);
        abort_if(empty($methods), 422, __('site.checkout.unavailable'));

        // Buying always needs an account: the license is linked to it and shown in the customer portal.
        $guest = ! Auth::check();
        $mode = $request->input('account_mode') === 'login' ? 'login' : 'register';
        $data = $request->validate([
            'account_mode' => $guest ? 'required|in:register,login' : 'nullable',
            'login_email' => $guest && $mode === 'login' ? 'required|email' : 'nullable',
            'login_password' => $guest && $mode === 'login' ? 'required|string' : 'nullable',
            'customer_name' => $guest && $mode === 'login' ? 'nullable|string|max:120' : 'required|string|max:120',
            'email' => $guest && $mode === 'register' ? 'required|email|max:190' : 'nullable',
            'phone' => $guest && $mode === 'login' ? 'nullable|string|max:30' : 'required|string|min:6|max:30',
            'payment_method' => 'required|in:'.implode(',', $methods),
            'manual_method' => 'required_if:payment_method,manual|nullable|string|max:60',
            'manual_sender' => 'required_if:payment_method,manual|nullable|string|max:30',
            'manual_trx' => 'required_if:payment_method,manual|nullable|string|max:60',
            'password' => $guest && $mode === 'register' ? 'required|string|min:8|max:100' : 'nullable',
            'renew_license' => 'nullable|string|max:40',
            'upgrade_license' => 'nullable|string|max:40',
            'new_license' => 'nullable|boolean',
            'renew' => 'nullable|boolean',
            'coupon' => 'nullable|string|max:40',
            'pay_deposit' => 'nullable|boolean',
            'agree' => 'accepted',
        ] + CheckoutFields::rules($plan), [], collect(CheckoutFields::for($plan))->mapWithKeys(fn ($f) => ['f_'.$f['key'] => t($f['label'] ?? null)])->all());
        // Extra questions (Admin → Settings → Checkout form): business name and website on the order, the rest in orders.extra.
        [$columns, $extra] = CheckoutFields::split($plan, $request->all());
        $data['company'] = $columns['company'] ?? (mb_substr(trim((string) $request->input('company')), 0, 190) ?: null);
        $data['domain'] = $columns['domain'] ?? (mb_substr(trim((string) $request->input('domain')), 0, 190) ?: null);

        // A coupon that can never apply is refused before an account is made; it is checked again for the customer below.
        $coupon = null;
        $renewing = $this->renewLicense($request, $plan, $data['renew_license'] ?? null) !== null || $request->boolean('renew');
        $buyerEmail = $data['email'] ?? $data['login_email'] ?? null;
        if (filled($data['coupon'] ?? null)) {
            $coupon = Coupon::findCode($data['coupon']);
            $problem = $coupon ? $coupon->problemFor($plan, $this->couponContext(Auth::user(), $renewing, app(Pricing::class)->quote($plan, Auth::user(), $renewing), $buyerEmail)) : 'invalid';
            if ($problem) {
                return back()->withInput()->withErrors(['coupon' => Coupon::message($problem)]);
            }
        }

        $user = Auth::user();
        if (! $user && $mode === 'login') {
            if (! Auth::attempt(['email' => strtolower($data['login_email']), 'password' => $data['login_password']], true)) {
                return back()->withInput($request->except('login_password', 'password'))
                    ->withErrors(['login_email' => __('auth.failed')]);
            }
            $request->session()->regenerate();
            $user = Auth::user();
            TrackEvents::signedIn('email');
        } elseif (! $user) {
            if (User::where('email', strtolower($data['email']))->exists()) {
                return back()->withInput(array_merge($request->except('password', 'login_password'), ['account_mode' => 'login', 'login_email' => $data['email']]))
                    ->withErrors(['login_email' => __('site.checkout.email_taken')]);
            }
            $user = User::create([
                'name' => $data['customer_name'], 'email' => strtolower($data['email']), 'phone' => $data['phone'],
                'company' => $data['company'] ?? null, 'password' => $data['password'], 'role' => 'customer',
            ]);
            Auth::login($user, true);
            TrackEvents::registered($user, 'checkout');
            $request->session()->regenerate();
            AccountMail::registered($user, app()->getLocale());
        }
        // Profile fields the customer filled in at checkout fill gaps on the account.
        $user->fill(array_filter([
            'phone' => $user->phone ?: ($data['phone'] ?? null),
            'company' => $user->company ?: ($data['company'] ?? null),
        ]))->save();

        if ($elsewhere = $this->insteadOf($request, $plan)) {
            return $elsewhere;
        }
        $change = $this->planChange($request, $plan);
        if ($change && $guest) {
            return redirect()->route('checkout.show', $plan);      // signed in only now: first see the price for the days that are left
        }

        // Renewal / extension of a license they already have (picked, or the same package bought again), or a trial upgrade.
        [$renewLicense, $autoRenew, $upgradeLicense] = $this->licenseTargets($request, $plan, $data['renew_license'] ?? null, $data['upgrade_license'] ?? null);
        $extends = $renewLicense ?? $autoRenew;
        $renewal = $extends !== null || $request->boolean('renew');

        // Price for this customer (their own custom price first), coupon, and advance payment (e.g. 50% now, the rest on delivery).
        $pricing = app(Pricing::class);
        $quote = $change ? app(PlanChange::class)->price($change) : $pricing->quote($plan, $user, $renewal);
        $coupon = $change ? null : $coupon;
        // Another package in the middle of a term, for a tool with its own prices: only the difference for the days left, or not now.
        $toolChange = $renewal || $upgradeLicense ? null : app(ToolPrices::class)->change($plan, $user);
        if ($toolChange) {
            if ($toolChange['pay'] === null) {
                return back()->withInput($request->except('password', 'login_password'))->withErrors(['payment_method' => ToolPrices::message($toolChange)]);
            }
            $quote = ToolPrices::apply($quote, $toolChange['pay']);
            [$extends, $renewal, $coupon] = [$toolChange['license'], true, null];
        }
        $subtotal = $quote['subtotal_bdt'];
        // Customer rules (new / returning / listed, uses per customer) and this customer's price are checked again now that the buyer is known.
        if ($coupon && ($problem = $coupon->problemFor($plan, $this->couponContext($user, $renewal, $quote)))) {
            return back()->withInput($request->except('password', 'login_password'))->withErrors(['coupon' => Coupon::message($problem)]);
        }
        $discount = $coupon ? $coupon->discountOn($subtotal, 'BDT') : 0;
        $total = max(0, $subtotal - $discount);
        $deposit = ! $change && $plan->deposit_percent && $total > 0 && $request->boolean('pay_deposit');
        $amount = $deposit ? round($total * $plan->deposit_percent / 100) : $total;
        if ($amount <= 0) {
            $data['payment_method'] = 'free';
        }
        $display = $pricing->display($quote, $discount, $amount);

        $order = Order::create([
            'number' => Order::generateNumber(),
            'user_id' => $user?->id,
            'product_id' => $plan->product_id,
            'plan_id' => $plan->id,
            'item_name' => $plan->product->tr('name', 'en').' — '.$plan->tr('name', 'en').' ('.($change ? 'package change, '.$change['days'].' days' : $plan->billing_period).')',
            'customer_name' => ($data['customer_name'] ?? null) ?: $user->name,
            'email' => strtolower($user->email),
            'phone' => ($data['phone'] ?? null) ?: $user->phone,
            'company' => $data['company'] ?? null,
            'domain' => $data['domain'] ?? null,
            'extra' => $extra ?: null,
            'country' => $request->attributes->get('country') ?: 'BD',
            'locale' => app()->getLocale(),
            'currency' => 'BDT',
            'display_currency' => $display['currency'],
            'display_subtotal' => $display['subtotal'],
            'display_discount' => $display['discount'],
            'display_amount' => $display['charge'],
            'fx_rate' => $display['fx_rate'],
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon_code' => $coupon?->code,
            'custom_price_id' => $quote['custom']?->id,
            'is_deposit' => $deposit,
            'balance_due' => $deposit ? $total - $amount : 0,
            'amount' => $amount,
            'payment_method' => $data['payment_method'],
            'manual_method' => $data['manual_method'] ?? null,
            'manual_sender' => $data['manual_sender'] ?? null,
            'manual_trx' => isset($data['manual_trx']) ? strtoupper(trim($data['manual_trx'])) : null,
            'is_renewal' => $renewal,
            'renew_license_id' => $extends?->license_id,
            'extend_months' => $toolChange ? 0 : ($extends ? $plan->termMonths() : null),
            'upgrade_license_id' => $upgradeLicense?->license_id,
            'change_license_id' => $change ? $change['license']->license_id : null,
            'utm' => session('utm'),
            'tracking' => Tracking::browserIds($request) ?: null,
            'ip' => $request->ip(),
        ]);
        app(CartRecovery::class)->converted($order, $request->input('cart_token') ?: $request->session()->get('cart_token'));
        // A new order never waits behind an old unpaid one: their older unpaid orders for this plan are closed.
        app(OrderLifecycle::class)->supersede($order);
        if ($request->boolean('marketing_opt_in')) {
            app(Contacts::class)->touch(['email' => $order->email, 'phone' => $order->phone, 'name' => $order->customer_name, 'locale' => $order->locale, 'user_id' => $order->user_id, 'opt_in' => true]);
        }

        $coupon?->redeem($order, $discount);
        if ($coupon) {
            $request->session()->forget('coupon');
        }

        if ($order->payment_method === 'free') {
            $fulfillment->markPaid($order);

            return redirect()->to($order->statusUrl());
        }

        if ($order->payment_method === 'manual') {
            $this->notifyManual($order);

            return redirect()->to($order->statusUrl());
        }

        try {
            return redirect()->away($eps->initialize($order));
        } catch (Throwable $e) {
            Log::error('EPS init failed for '.$order->number.': '.$e->getMessage());
            $order->update(['payment_status' => 'failed', 'status' => 'failed', 'cancel_reason' => 'gateway_fail', 'notes' => 'EPS init: '.$e->getMessage()]);

            return back()->withInput()->withErrors(['payment_method' => __('site.errors.payment')]);
        }
    }

    /** A license of the signed-in customer that this plan can renew or extend (same product), from ?renew=LIC-… */
    protected function renewLicense(Request $request, Plan $plan, ?string $id = null): ?License
    {
        $id = strtoupper(trim((string) ($id ?? $request->query('renew_license', $request->query('renew')))));
        if (! Auth::check() || ! preg_match('/^LIC-[A-Z0-9]{4,30}$/', $id)) {
            return null;
        }
        $license = License::where('user_id', Auth::id())->where('license_id', $id)->first();
        if (! $license || ! $license->renewable() || $license->product_code !== $plan->product?->license_product_code) {
            return null;
        }
        // A tool with its own price table: another package is a change of package, never a renewal at that package's price.
        if (config("tools.{$license->product_code}.prices") && ! $license->canBeExtendedBy($plan)) {
            return null;
        }

        return $license;
    }

    /** The signed-in customer's trial this paid plan upgrades, from ?upgrade=LIC-… */
    protected function upgradeLicense(Request $request, Plan $plan, ?string $id = null): ?License
    {
        $id = strtoupper(trim((string) ($id ?? $request->query('upgrade'))));
        if (! Auth::check() || $plan->is_trial || (float) $plan->price_bdt <= 0 || ! preg_match('/^LIC-[A-Z0-9]{4,30}$/', $id)) {
            return null;
        }
        $license = License::where('user_id', Auth::id())->where('license_id', $id)->first();

        return $license && $license->upgradeable() && $license->product_code === $plan->product?->license_product_code ? $license : null;
    }

    /** The customer's existing license of this product that buying this plan again would extend (latest end date first). */
    protected function sameProductLicense(Plan $plan): ?License
    {
        if (! Auth::check() || $plan->is_trial || ! $plan->requires_license || ! $plan->product?->sellsLicense() || $plan->termMonths() === null) {
            return null;
        }

        return License::where('user_id', Auth::id())->where('product_code', $plan->product->license_product_code)
            ->whereIn('type', ['term', 'subscription'])->whereNotIn('status', ['revoked', 'converted'])
            ->orderByRaw('expires_at IS NULL')->orderByDesc('expires_at')->get()
            ->first(fn (License $l) => $l->canBeExtendedBy($plan));
    }

    public function epsCallback(Request $request, string $status, EpsGateway $eps, OrderFulfillment $fulfillment)
    {
        $txn = (string) ($request->input('merchantTransactionId') ?? $request->input('MerchantTransactionId') ?? $request->input('merchant_transaction_id') ?? '');
        $order = $txn !== '' ? Order::where('merchant_txn_id', $txn)->first() : null;
        abort_unless($order, 404);

        $payload = (array) $order->payment_payload;
        $payload['callback_'.$status] = $request->except(['_token']);

        if ($order->isPaid()) {
            return redirect()->to($order->statusUrl());
        }

        // Never trust the redirect alone: ask EPS for the real status.
        try {
            $verify = $eps->verify($txn);
            $payload['verify'] = $verify;
            $order->update(['payment_payload' => $payload]);
            if ($eps->isSuccessful($verify, $order)) {
                $fulfillment->markPaid($order, $verify, (string) ($verify['EpsTransactionId'] ?? $verify['epsTransactionId'] ?? ''));
                Tracking::flash('Purchase', TrackEvents::order($order), 'purchase-'.$order->number);
                foreach (TrackEvents::orderExtras($order) as $event => $id) {
                    Tracking::flash($event, TrackEvents::order($order), $id);
                }

                return redirect()->to($order->statusUrl());
            }
        } catch (Throwable $e) {
            Log::error('EPS verify failed for '.$order->number.': '.$e->getMessage());
            $order->update(['payment_payload' => $payload, 'notes' => 'EPS verify: '.$e->getMessage()]);
        }

        // Closed, cancelled or failed at EPS: the order says so at once, and the customer can pay again or order again.
        if ($status !== 'success') {
            app(OrderLifecycle::class)->gatewayClosed($order, $status);
        }

        return redirect()->to($order->statusUrl());
    }

    public function order(Request $request, string $order)
    {
        $order = Order::where('number', $order)->with('plan.product')->firstOrFail();
        $owner = auth()->check() && (auth()->id() === $order->user_id || auth()->user()->isStaff());
        abort_unless($owner || $request->hasValidSignature(), 403);

        return view('site.order', compact('order'));
    }

    /**
     * Payment link sent from the mobile app (geckox.net/p/<token>): opens EPS for this unpaid order. A paid order, or a site
     * without EPS, lands on the order page instead.
     */
    public function payLink(string $token, EpsGateway $eps)
    {
        $order = Order::where('pay_token', $token)->firstOrFail();
        if (! $order->canBePaidOnline() || ! $eps->enabled()) {
            return redirect()->to($order->statusUrl());
        }
        try {
            $order->forceFill(['payment_method' => 'eps', 'payment_status' => 'pending', 'status' => 'pending', 'cancel_reason' => null, 'cancelled_at' => null])->save();

            return redirect()->away($eps->initialize($order));
        } catch (Throwable $e) {
            Log::error('EPS init failed for pay link '.$order->number.': '.$e->getMessage());

            return redirect()->to($order->statusUrl());
        }
    }

    /** Printable invoice (browser "Save as PDF"), same access rule as the order page. */
    public function invoice(Request $request, string $order)
    {
        $order = Order::where('number', $order)->with('plan.product')->firstOrFail();
        $owner = auth()->check() && (auth()->id() === $order->user_id || auth()->user()->isStaff());
        abort_unless($owner || $request->hasValidSignature(), 403);

        return view('site.invoice', compact('order'));
    }

    public function notifyManual(Order $order): void
    {
        if (! ($to = setting('mail.admin_email'))) {
            return;
        }
        try {
            Mail::to($to)->send(new AdminNotification('Verify manual payment '.$order->number, [
                'Order' => $order->number, 'Item' => $order->item_name, 'Amount' => 'BDT '.$order->amount,
                'Method' => $order->manual_method, 'Sender' => $order->manual_sender, 'Transaction ID' => $order->manual_trx,
                'Customer' => $order->customer_name.' <'.$order->email.'> '.$order->phone,
            ] + $order->businessDetails(), $order->adminUrl()));
        } catch (Throwable $e) {
            Log::warning('Manual payment email failed: '.$e->getMessage());
        }
    }
}
