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
use App\Services\Marketing\Contacts;
use App\Services\OrderFulfillment;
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
        if ($cart->status === 'converted' && $cart->order) {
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
        if ($request->user() && $request->isMethod('get')) {
            app(CartRecovery::class)->capture($request, $plan, ['coupon' => $request->query('coupon')]);
        }
        $renewLicense = $this->renewLicense($request, $plan);
        $renewal = $renewLicense !== null || ($request->boolean('renew') && auth()->check());
        $trackEvents = [['event' => 'InitiateCheckout', 'data' => TrackEvents::plan($plan), 'id' => 'ic-'.$plan->id.'-'.substr(sha1($request->session()->getId()), 0, 12)]];

        $coupon = null;
        $couponError = null;
        // A code typed in, from a reminder link, or applied from a popup campaign (kept in the session).
        if ($code = $request->query('coupon', old('coupon', $request->session()->get('coupon')))) {
            $coupon = Coupon::findCode($code);
            $problem = $coupon ? $coupon->problemFor($plan, ['user' => $request->user(), 'renewal' => $renewal, 'currency' => 'BDT', 'amount_bdt' => (float) $plan->price_bdt]) : 'invalid';
            if ($problem) {
                // A popup's coupon that does not fit this package is simply not shown.
                $couponError = $request->query('coupon', old('coupon')) ? Coupon::message($problem) : null;
                $coupon = null;
            }
        }
        $discount = $coupon ? $coupon->discountOn((float) $plan->price_bdt) : 0;
        $total = max(0, (float) $plan->price_bdt - $discount);

        return compact('plan', 'methods', 'renewal', 'renewLicense', 'trackEvents', 'coupon', 'couponError', 'discount', 'total');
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
            'renew' => 'nullable|boolean',
            'coupon' => 'nullable|string|max:40',
            'pay_deposit' => 'nullable|boolean',
            'agree' => 'accepted',
        ] + CheckoutFields::rules($plan), [], collect(CheckoutFields::for($plan))->mapWithKeys(fn ($f) => ['f_'.$f['key'] => t($f['label'] ?? null)])->all());
        // Extra questions (Admin → Settings → Checkout form): business name and website on the order, the rest in orders.extra.
        [$columns, $extra] = CheckoutFields::split($plan, $request->all());
        $data['company'] = $columns['company'] ?? (mb_substr(trim((string) $request->input('company')), 0, 190) ?: null);
        $data['domain'] = $columns['domain'] ?? (mb_substr(trim((string) $request->input('domain')), 0, 190) ?: null);

        // Coupon and advance payment (e.g. 50% now, the rest on delivery).
        $subtotal = (float) $plan->price_bdt;
        $coupon = null;
        $renewing = $this->renewLicense($request, $plan, $data['renew_license'] ?? null) !== null || $request->boolean('renew');
        $couponCtx = fn ($user = null) => ['user' => $user, 'email' => $user?->email ?? ($data['email'] ?? $data['login_email'] ?? null), 'renewal' => $renewing, 'currency' => 'BDT', 'amount_bdt' => $subtotal];
        if (filled($data['coupon'] ?? null)) {
            $coupon = Coupon::findCode($data['coupon']);
            $problem = $coupon ? $coupon->problemFor($plan, $couponCtx(Auth::user())) : 'invalid';
            if ($problem) {
                return back()->withInput()->withErrors(['coupon' => Coupon::message($problem)]);
            }
        }
        $discount = $coupon ? $coupon->discountOn($subtotal) : 0;
        $total = max(0, $subtotal - $discount);
        $deposit = $plan->deposit_percent && $total > 0 && $request->boolean('pay_deposit');
        $amount = $deposit ? round($total * $plan->deposit_percent / 100) : $total;
        if ($amount <= 0) {
            $data['payment_method'] = 'free';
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
        }
        // Customer rules (new / returning / listed, uses per customer) are checked again now that the buyer is known.
        if ($coupon && ($problem = $coupon->problemFor($plan, $couponCtx($user)))) {
            return back()->withInput($request->except('password', 'login_password'))->withErrors(['coupon' => Coupon::message($problem)]);
        }
        // Profile fields the customer filled in at checkout fill gaps on the account.
        $user->fill(array_filter([
            'phone' => $user->phone ?: ($data['phone'] ?? null),
            'company' => $user->company ?: ($data['company'] ?? null),
        ]))->save();

        $renewLicense = $this->renewLicense($request, $plan, $data['renew_license'] ?? null);

        $order = Order::create([
            'number' => Order::generateNumber(),
            'user_id' => $user?->id,
            'product_id' => $plan->product_id,
            'plan_id' => $plan->id,
            'item_name' => $plan->product->tr('name', 'en').' — '.$plan->tr('name', 'en').' ('.$plan->billing_period.')',
            'customer_name' => ($data['customer_name'] ?? null) ?: $user->name,
            'email' => strtolower($user->email),
            'phone' => ($data['phone'] ?? null) ?: $user->phone,
            'company' => $data['company'] ?? null,
            'domain' => $data['domain'] ?? null,
            'extra' => $extra ?: null,
            'country' => $request->attributes->get('country') ?: 'BD',
            'locale' => app()->getLocale(),
            'currency' => 'BDT',
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon_code' => $coupon?->code,
            'is_deposit' => $deposit,
            'balance_due' => $deposit ? $total - $amount : 0,
            'amount' => $amount,
            'payment_method' => $data['payment_method'],
            'manual_method' => $data['manual_method'] ?? null,
            'manual_sender' => $data['manual_sender'] ?? null,
            'manual_trx' => isset($data['manual_trx']) ? strtoupper(trim($data['manual_trx'])) : null,
            'is_renewal' => $renewLicense !== null || $request->boolean('renew'),
            'renew_license_id' => $renewLicense?->license_id,
            'utm' => session('utm'),
            'tracking' => Tracking::browserIds($request) ?: null,
            'ip' => $request->ip(),
        ]);
        app(CartRecovery::class)->converted($order, $request->input('cart_token') ?: $request->session()->get('cart_token'));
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
            $order->update(['payment_status' => 'failed', 'notes' => 'EPS init: '.$e->getMessage()]);

            return back()->withInput()->withErrors(['payment_method' => __('site.errors.payment')]);
        }
    }

    /** A license of the signed-in customer that this plan can renew (same product), from ?renew=LIC-… */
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

        return $license;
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

        if ($status !== 'success') {
            $order->update(['payment_status' => $status === 'cancel' ? 'cancelled' : 'failed']);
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
            $order->forceFill(['payment_method' => 'eps', 'payment_status' => 'pending'])->save();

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
