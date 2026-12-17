<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Order;
use App\Models\User;
use App\Services\Marketing\Contacts;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One-time clean-up for customer records where the business name was saved as the person's name.
 *
 *  - accounts: when the name is the same as the business name and an order has the person's own name, that name is used;
 *  - contacts: "name" becomes the person's name (from the account or their orders) and "company" the business;
 *  - license server: the corrected profiles are sent again (name = person, business = company), which overwrites the
 *    panel's copy, so its Licenses → Customer column shows the person.
 *
 * Run from Admin → Outreach → Contacts → "Fix names", or `php artisan geckox:fix-customer-names` (--dry-run to preview).
 * Safe to run again: records that are already right are left alone.
 */
class CustomerNames
{
    public function __construct(protected StoreApi $api) {}

    /**
     * @return array{users: int, contacts: int, pushed: int, failed: int, changes: list<string>}
     */
    public function fix(bool $dryRun = false, bool $push = true, bool $pushAll = false): array
    {
        $r = ['users' => 0, 'contacts' => 0, 'pushed' => 0, 'failed' => 0, 'changes' => []];
        $fixedUsers = [];

        User::where('role', 'customer')->orderBy('id')->each(function (User $u) use ($dryRun, &$r, &$fixedUsers) {
            $company = $u->company ?: $this->latestCompany($u->id, $u->email);
            if (! $company || ! Contacts::same($u->name, $company)) {
                return;
            }
            $person = $this->personalName($u->id, $u->email, $company);
            if (! $person) {
                return;                              // no personal name known anywhere: leave it for a person to fix
            }
            $r['changes'][] = "Account #{$u->id}: \"{$u->name}\" → \"{$person}\" (business \"{$company}\")";
            $r['users']++;
            $fixedUsers[] = $u->id;
            if (! $dryRun) {
                $u->forceFill(['name' => $person, 'company' => $u->company ?: $company])->saveQuietly();
            }
        });

        Contact::query()->with('user')->orderBy('id')->each(function (Contact $c) use ($dryRun, &$r) {
            $user = $c->user ?? ($c->email ? User::where('email', $c->email)->first() : null);
            $company = $c->company ?: ($user?->company ?: $this->latestCompany($user?->id, $c->email));
            $person = $user && ! Contacts::same($user->name, $company) ? $user->name : $this->personalName($user?->id, $c->email, $company);
            $changes = [];
            if ($company && ! $c->company) {
                $changes['company'] = $company;
            }
            if ($person && (! $c->name || Contacts::same($c->name, $company)) && $person !== $c->name) {
                $changes['name'] = $person;
            }
            if (! $changes) {
                return;
            }
            if (isset($changes['name'])) {
                $r['changes'][] = "Contact #{$c->id}: \"{$c->name}\" → \"{$changes['name']}\"";
            }
            $r['contacts']++;
            if (! $dryRun) {
                $c->forceFill($changes)->save();
            }
        });

        if ($push && ! $dryRun && $this->api->configured()) {
            $users = User::where('role', 'customer')
                ->when(! $pushAll, fn ($q) => $q->whereIn('id', $fixedUsers ?: [0]))
                ->when($pushAll, fn ($q) => $q->where(fn ($q) => $q->whereHas('licenses')->orWhereHas('orders', fn ($q) => $q->where('payment_status', 'paid'))))
                ->get();
            foreach ($users as $u) {
                try {
                    $this->api->upsertCustomer($u);       // PUT overwrites the panel's name and business
                    $r['pushed']++;
                } catch (Throwable $e) {
                    $r['failed']++;
                    Log::warning('Customer name sync failed for user '.$u->id.': '.$e->getMessage());
                }
            }
        }

        return $r;
    }

    /** Send these accounts' profiles to the license server again (its "Sync customers" button asks for this). */
    public function push(array $userIds): int
    {
        if (! $this->api->configured()) {
            return 0;
        }
        $n = 0;
        foreach (User::whereIn('id', $userIds)->where('role', 'customer')->get() as $u) {
            try {
                $this->api->upsertCustomer($u);
                $n++;
            } catch (Throwable $e) {
                Log::warning('Customer sync failed for user '.$u->id.': '.$e->getMessage());
            }
        }

        return $n;
    }

    protected function latestCompany(?int $userId, ?string $email): ?string
    {
        if (! $userId && ! $email) {
            return null;
        }

        return Order::where(fn ($q) => $q->when($userId, fn ($q) => $q->where('user_id', $userId))->when($email, fn ($q) => $q->orWhere('email', $email)))
            ->whereNotNull('company')->where('company', '!=', '')->latest('id')->value('company');
    }

    /** The newest name the person typed on an order that is not the business name. */
    protected function personalName(?int $userId, ?string $email, ?string $company): ?string
    {
        if (! $userId && ! $email) {
            return null;
        }

        return Order::where(fn ($q) => $q->when($userId, fn ($q) => $q->where('user_id', $userId))->when($email, fn ($q) => $q->orWhere('email', $email)))
            ->whereNotNull('customer_name')->latest('id')->limit(20)->pluck('customer_name')
            ->first(fn ($n) => trim((string) $n) !== '' && ! Contacts::same($n, $company));
    }
}
