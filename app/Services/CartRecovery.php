<?php

namespace App\Services;

use App\Mail\CartRecoveryMail;
use App\Models\CheckoutCart;
use App\Models\MessageTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Support\Wording;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Abandoned checkouts. The order form saves a cart as soon as it has an e-mail or phone;
 * paying turns it into "Bought". Carts left open get the reminder steps set in
 * Outreach → Cart recovery → Reminder steps (e-mail, SMS and / or WhatsApp, each from a template in
 * Outreach → Templates, optional coupon), then become "Lost".
 */
class CartRecovery
{
    public function __construct(protected SmsGateway $sms) {}

    public function capture(Request $request, Plan $plan, array $data): ?CheckoutCart
    {
        $email = filter_var($data['email'] ?? null, FILTER_VALIDATE_EMAIL) ? strtolower(trim($data['email'])) : null;
        $phone = preg_replace('/[^\d+]/', '', (string) ($data['phone'] ?? '')) ?: null;
        $user = $request->user();
        if (! $email && (! $phone || strlen($phone) < 10) && ! $user) {
            return null;
        }

        $cart = null;
        if ($token = $data['token'] ?? $request->session()->get('cart_token')) {
            $cart = CheckoutCart::where('token', $token)->where('status', 'open')->first();
        }
        $cart ??= CheckoutCart::where('status', 'open')->where('plan_id', $plan->id)->where('created_at', '>=', now()->subDays($this->lostAfterDays()))
            ->where(fn ($q) => $q->when($user, fn ($q) => $q->where('user_id', $user->id))->when($email, fn ($q) => $q->orWhere('email', $email)))
            ->when(! $user && ! $email, fn ($q) => $q->whereRaw('1 = 0'))
            ->latest()->first();
        $cart ??= new CheckoutCart(['ip' => $request->ip(), 'utm' => session('utm')]);

        $cart->fill(array_filter([
            'plan_id' => $plan->id,
            'product_id' => $plan->product_id,
            'user_id' => $user?->id,
            'name' => mb_substr(trim((string) ($data['name'] ?? '')), 0, 120) ?: $user?->name,
            'email' => $email ?: $user?->email,
            'phone' => $phone ?: $user?->phone,
            'locale' => app()->getLocale(),
            'amount' => (float) $plan->price_bdt,
            'coupon_code' => isset($data['coupon']) ? mb_strtoupper(mb_substr(trim((string) $data['coupon']), 0, 40)) : null,
        ], fn ($v) => $v !== null && $v !== ''))->forceFill(['last_activity_at' => now()])->save();

        $request->session()->put('cart_token', $cart->token);

        return $cart;
    }

    /** The order went through: close this visitor's open carts for the plan. */
    public function converted(Order $order, ?string $token = null): void
    {
        CheckoutCart::where('status', 'open')
            ->where(fn ($q) => $q->when($token, fn ($q) => $q->orWhere('token', $token))
                ->orWhere(fn ($q) => $q->where('plan_id', $order->plan_id)->where(fn ($q) => $q->where('email', $order->email)->when($order->user_id, fn ($q) => $q->orWhere('user_id', $order->user_id)))))
            ->get()
            ->each(fn (CheckoutCart $c) => $c->forceFill([
                'status' => 'converted', 'order_id' => $order->id, 'converted_at' => now(),
                'recovered' => $c->step > 0 || $c->clicked_at !== null,
            ])->save());
        session()->forget('cart_token');
    }

    public function enabled(): bool
    {
        return (bool) setting('recovery.enabled', false);
    }

    public function lostAfterDays(): int
    {
        return max(1, (int) setting('recovery.lost_after_days', 7));
    }

    /** @return array{emails:int, sms:int, lost:int, bought:int} */
    public function run(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $out = ['emails' => 0, 'sms' => 0, 'lost' => 0, 'bought' => 0];

        // Too old: stop chasing.
        $out['lost'] = CheckoutCart::where('status', 'open')->where('created_at', '<', $now->copy()->subDays($this->lostAfterDays()))->update(['status' => 'lost']);
        if (! $this->enabled()) {
            return $out;
        }
        $steps = array_values(array_filter((array) setting('recovery.steps', []), fn ($s) => ! empty($s['after_minutes'])));

        CheckoutCart::with(['plan.product', 'user'])->where('status', 'open')->where('step', '<', count($steps))->orderBy('id')->limit(200)->get()
            ->each(function (CheckoutCart $cart) use ($steps, $now, &$out) {
                // Bought some other way (another tab, the admin, a manual payment)?
                $paid = Order::where('plan_id', $cart->plan_id)->where('created_at', '>=', $cart->created_at)
                    ->where(fn ($q) => $q->where('email', $cart->email)->when($cart->user_id, fn ($q) => $q->orWhere('user_id', $cart->user_id)))->first();
                if ($paid) {
                    $cart->forceFill(['status' => 'converted', 'order_id' => $paid->id, 'converted_at' => $now])->save();
                    $out['bought']++;

                    return;
                }
                $step = $steps[$cart->step];
                if (! $cart->last_activity_at || $cart->last_activity_at->gt($now->copy()->subMinutes((int) $step['after_minutes']))) {
                    return;
                }
                [$mailed, $texted] = $this->remind($cart, $step);
                $out['emails'] += $mailed;
                $out['sms'] += $texted;
                $cart->forceFill(['step' => $cart->step + 1, 'reminded_at' => $now])->save();
            });

        return $out;
    }

    /** @return array{0:int,1:int} e-mails, and SMS + WhatsApp messages queued */
    public function remind(CheckoutCart $cart, array $step): array
    {
        if (! $cart->plan?->product) {
            return [0, 0];
        }
        $vars = $this->vars($cart, $step);
        $mailed = $texted = 0;
        if (! empty($step['email']) && $cart->email) {
            try {
                Mail::to($cart->email)->send(new CartRecoveryMail($cart, $step, $vars));
                $mailed = 1;
            } catch (Throwable $e) {
                report($e);
            }
        }
        foreach (['sms', 'whatsapp'] as $channel) {
            $text = $this->text($cart, $step, $channel, $vars);
            if (! empty($step[$channel]) && $cart->phone && $text !== '' && $this->sms->queue($cart->phone, $text, 'marketing', ['related' => $cart, 'user' => $cart->user, 'channel' => $channel])) {
                $texted++;
            }
        }

        return [$mailed, $texted];
    }

    /**
     * The SMS / WhatsApp text of a step: the step's own text when it has one, else its template from Outreach → Templates
     * (by default "Cart reminder 1, 2, 3" for steps 1, 2, 3).
     */
    public function text(CheckoutCart $cart, array $step, string $channel, array $vars): string
    {
        $locale = $cart->locale === 'en' ? 'en' : 'bn';
        $text = trim((string) t($step['sms_text'] ?? null, $locale));
        if ($text === '') {
            $text = MessageTemplate::textFor($channel, $step[$channel.'_template'] ?? self::defaultTemplate((int) $cart->step), $locale);
        }
        $text = strtr(Wording::for($cart->plan->product->isSubscription(), $text), $vars + ['{site_name}' => t(setting('general.site_name'), $locale) ?: (string) config('app.name')]);

        return trim((string) preg_replace('/\{[a-z][a-z0-9_]{1,40}\}/', '', $text));
    }

    /** "cart_reminder_1" … "_3" for the step about to be sent (0-based). */
    public static function defaultTemplate(int $step): string
    {
        return 'cart_reminder_'.min(3, max(1, $step + 1));
    }

    /** Placeholders for the e-mail and SMS texts. */
    public function vars(CheckoutCart $cart, array $step = []): array
    {
        $first = trim(explode(' ', (string) $cart->name)[0] ?? '');

        return [
            '{name}' => $first ?: ($cart->locale === 'bn' ? 'আপনি' : 'there'),
            '{product}' => $cart->plan->product->tr('name', $cart->locale),
            '{plan}' => $cart->plan->tr('name', $cart->locale),
            '{amount}' => money((float) $cart->amount),
            '{link}' => $cart->recoverUrl().(! empty($step['coupon']) ? '?c='.urlencode($step['coupon']) : ''),
            '{coupon}' => (string) ($step['coupon'] ?? ''),
        ];
    }
}
