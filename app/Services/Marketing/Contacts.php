<?php

namespace App\Services\Marketing;

use App\Models\CheckoutCart;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\Subscriber;
use App\Models\User;
use Throwable;

/**
 * Keeps one contact per person, fed by accounts, orders, the newsletter form, enquiries and
 * unfinished checkouts. Only people who opted in (or customers, when a campaign allows it) get
 * marketing; anyone can unsubscribe with one click.
 */
class Contacts
{
    /** Hook the contact list to the models that feed it. Errors never break the original save. */
    public static function listen(): void
    {
        $safe = fn (callable $fn) => function ($model) use ($fn) {
            try {
                $fn(app(self::class), $model);
            } catch (Throwable $e) {
                report($e);
            }
        };

        User::created($safe(fn (self $c, User $u) => $u->role === 'admin' ? null : $c->touch(['email' => $u->email, 'phone' => $u->phone, 'name' => $u->name, 'company' => $u->company, 'user_id' => $u->id], 'account')));
        // A corrected name or business on the account (portal profile, admin) reaches the contact too.
        User::updated($safe(fn (self $c, User $u) => $u->role !== 'admin' && $u->wasChanged(['name', 'company'])
            ? $c->touch(['email' => $u->email, 'name' => $u->name, 'company' => $u->company, 'user_id' => $u->id], 'account') : null));
        Subscriber::saved($safe(fn (self $c, Subscriber $s) => ($s->is_active ?? true)
            ? $c->touch(['email' => $s->email, 'locale' => $s->locale, 'opt_in' => true], 'subscriber')
            : (($contact = Contact::where('email', strtolower($s->email))->first()) ? $c->unsubscribe($contact) : null)));
        Lead::created($safe(fn (self $c, Lead $l) => $c->touch(['email' => $l->email, 'phone' => $l->phone, 'name' => $l->name, 'company' => $l->company, 'locale' => $l->locale], 'lead')));
        CheckoutCart::created($safe(fn (self $c, CheckoutCart $k) => $c->touch(['email' => $k->email, 'phone' => $k->phone, 'name' => $k->name, 'locale' => $k->locale, 'user_id' => $k->user_id], 'cart')));
        Order::saved($safe(function (self $c, Order $o) {
            if ($o->payment_status === 'paid' && $o->wasChanged('payment_status') || ($o->wasRecentlyCreated && $o->payment_status === 'paid')) {
                $c->recordOrder($o);
            }
        }));
    }

    /**
     * Find or create the contact and merge what we learned.
     *
     * The person's name and their business are kept apart: "name" is always the person, "company" the business.
     * A name from the account or an order (the person typed it themselves) replaces one from an enquiry or cart, and a
     * name that only repeats the business name is replaced as soon as a real one is known.
     *
     * @param  array{email?:?string, phone?:?string, name?:?string, company?:?string, locale?:?string, user_id?:?int, opt_in?:bool}  $d
     */
    public function touch(array $d, ?string $source = null): ?Contact
    {
        $email = filter_var($d['email'] ?? null, FILTER_VALIDATE_EMAIL) ? strtolower(trim($d['email'])) : null;
        $phone = preg_replace('/[^\d+]/', '', (string) ($d['phone'] ?? '')) ?: null;
        if (! $email && (! $phone || strlen($phone) < 10)) {
            return null;
        }

        $contact = ($email ? Contact::where('email', $email)->first() : null)
            ?? (! empty($d['user_id']) ? Contact::where('user_id', $d['user_id'])->first() : null)
            ?? ($phone && ! $email ? Contact::where('phone', $phone)->whereNull('email')->first() : null)
            ?? new Contact(['locale' => in_array($d['locale'] ?? null, ['bn', 'en'], true) ? $d['locale'] : (string) setting('locale.default', 'en')]);

        $contact->email ??= $email;
        $contact->phone ??= $phone;
        $company = mb_substr(trim((string) ($d['company'] ?? '')), 0, 190) ?: null;
        $name = mb_substr(trim((string) ($d['name'] ?? '')), 0, 120) ?: null;
        if ($name && $company && self::same($name, $company)) {
            $name = null;                               // the business name typed where the person's name belongs
        }
        $trusted = in_array($source, ['account', 'customer'], true);
        if ($name && (! $contact->name || $trusted || self::same($contact->name, $contact->company ?? $company))) {
            $contact->name = $name;
        }
        if ($company && (! $contact->company || $trusted)) {
            $contact->company = $company;
        }
        $contact->user_id ??= $d['user_id'] ?? null;
        if ($source) {
            $contact->sources = array_values(array_unique([...($contact->sources ?? []), $source]));
        }
        // Opting in again (newsletter, order form) lifts an unsubscribe; an admin import never does.
        if (! empty($d['opt_in']) && ! ($source === 'import' && $contact->unsubscribed_at)) {
            $contact->email_opt_in = true;
            $contact->opted_in_at ??= now();
            $contact->unsubscribed_at = null;
        }
        $contact->save();

        return $contact;
    }

    /** A paid order: the buyer is a customer, with fresh totals. */
    public function recordOrder(Order $order): ?Contact
    {
        $contact = $this->touch(['email' => $order->email, 'phone' => $order->phone, 'name' => $order->customer_name, 'company' => $order->company, 'locale' => $order->locale, 'user_id' => $order->user_id], 'customer');
        if (! $contact) {
            return null;
        }
        $paid = Order::where('payment_status', 'paid')->where(fn ($q) => $q->where('email', $contact->email)->when($contact->user_id, fn ($q) => $q->orWhere('user_id', $contact->user_id)));
        $contact->forceFill([
            'orders_count' => (clone $paid)->count(),
            'total_spent' => (float) (clone $paid)->sum('amount'),
            'last_order_at' => (clone $paid)->max('paid_at') ?? (clone $paid)->max('created_at'),
        ])->save();

        return $contact;
    }

    /** Same text, ignoring case, spaces and punctuation ("Rahim Store" = "rahim store."). */
    public static function same(?string $a, ?string $b): bool
    {
        $norm = fn (?string $v) => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim((string) $v)));

        return $norm($a) !== '' && $norm($a) === $norm($b);
    }

    public function unsubscribe(Contact $contact, ?MarketingMessage $message = null): void
    {
        $contact->forceFill(['unsubscribed_at' => $contact->unsubscribed_at ?? now(), 'email_opt_in' => false])->save();
        $message?->forceFill(['unsubscribed_at' => $message->unsubscribed_at ?? now()])->save();
        if ($contact->email) {
            Subscriber::where('email', $contact->email)->where('is_active', true)->get()->each(fn ($s) => $s->forceFill(['is_active' => false])->saveQuietly());
        }
    }

    /** Build the list from everything already in the database. Safe to run again. */
    public function backfill(): int
    {
        $before = Contact::count();
        User::where('role', '!=', 'admin')->each(fn (User $u) => $this->touch(['email' => $u->email, 'phone' => $u->phone, 'name' => $u->name, 'company' => $u->company, 'user_id' => $u->id], 'account'));
        Subscriber::where('is_active', true)->each(fn (Subscriber $s) => $this->touch(['email' => $s->email, 'locale' => $s->locale, 'opt_in' => true], 'subscriber'));
        Lead::query()->each(fn (Lead $l) => $this->touch(['email' => $l->email, 'phone' => $l->phone, 'name' => $l->name, 'locale' => $l->locale], 'lead'));
        CheckoutCart::query()->each(fn (CheckoutCart $k) => $this->touch(['email' => $k->email, 'phone' => $k->phone, 'name' => $k->name, 'locale' => $k->locale], 'cart'));
        Order::where('payment_status', 'paid')->each(fn (Order $o) => $this->recordOrder($o));

        return Contact::count() - $before;
    }
}
