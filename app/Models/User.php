<?php

namespace App\Models;

use App\Services\Mail\AccountMail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Administrator', 'editor' => 'Editor', 'customer' => 'Customer'];

    protected $fillable = ['name', 'email', 'phone', 'company', 'role', 'password'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'licenses_synced_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_codes' => 'array',
            'two_factor_at' => 'datetime',
            'sessions_ended_at' => 'datetime',
        ];
    }

    public function licenses()
    {
        return $this->hasMany(License::class)->latest('issued_at');
    }

    /**
     * The lists this customer has in the portal menu. Only a customer who owns a license sees "Licenses".
     *
     * @return list<'subscriptions'|'licenses'>
     */
    public function portalLists(): array
    {
        [$subscriptions, $licenses] = $this->licenses()->with('product.category')->get()->partition(fn (License $l) => $l->soldAsSubscription());

        return $licenses->isEmpty() ? ['subscriptions'] : ($subscriptions->isEmpty() ? ['licenses'] : ['subscriptions', 'licenses']);
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    /** This customer's own prices for plans (renewal rates kept after a price rise, special deals). */
    public function customPrices()
    {
        return $this->hasMany(CustomerPrice::class);
    }

    /** Portal pages an order e-mail may sign the customer straight into. */
    public const MAGIC_TARGETS = ['account.dashboard', 'portal.orders', 'portal.licenses', 'portal.subscriptions'];

    /** Ties a sign-in link to the current password, so changing it voids every link already sent. */
    public function magicHash(): string
    {
        return substr(hash_hmac('sha256', $this->id.'|'.$this->email.'|'.$this->password, (string) config('app.key')), 0, 20);
    }

    /** One-click sign-in link for e-mails; null for staff, who always use the normal login. */
    public function magicLoginUrl(string $to = 'portal.orders', int $hours = 72): ?string
    {
        if ($this->isStaff()) {
            return null;
        }

        return URL::temporarySignedRoute('account.magic', now()->addHours($hours), ['user' => $this->id, 'to' => $to, 'h' => $this->magicHash()]);
    }

    /**
     * The site must always keep an administrator: the last admin can't be deleted or lose the admin role, and nobody can
     * delete their own account from the admin (2026-12-02: the only admin deleted themselves and was locked out).
     */
    protected static function booted(): void
    {
        $lastAdmin = fn (self $u) => static::where('role', 'admin')->whereKeyNot($u->getKey())->doesntExist();
        static::deleting(function (self $u) use ($lastAdmin) {
            if ($u->getOriginal('role') === 'admin' && $lastAdmin($u)) {
                throw ValidationException::withMessages(['role' => 'This is the only administrator. Make someone else an administrator first.']);
            }
        });
        static::updating(function (self $u) use ($lastAdmin) {
            if ($u->isDirty('role') && $u->getOriginal('role') === 'admin' && $u->role !== 'admin' && $lastAdmin($u)) {
                throw ValidationException::withMessages(['role' => 'This is the only administrator. Make someone else an administrator first.']);
            }
        });
    }

    /** Whether the signed-in admin may delete this account: never themselves, never the last admin. */
    public function canBeDeletedBy(?self $by): bool
    {
        return $by && ! $by->is($this) && ! ($this->role === 'admin' && static::where('role', 'admin')->whereKeyNot($this->getKey())->doesntExist());
    }

    /** Password reset link in the site's own e-mail design (Outreach → Templates → Email → Password reset). */
    public function sendPasswordResetNotification($token): void
    {
        AccountMail::passwordReset($this, $token);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'editor'], true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }
}
