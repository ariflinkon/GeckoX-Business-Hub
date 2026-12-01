<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Administrator', 'editor' => 'Editor', 'customer' => 'Customer'];

    protected $fillable = ['name', 'email', 'phone', 'company', 'role', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'licenses_synced_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function licenses()
    {
        return $this->hasMany(License::class)->latest('issued_at');
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    /** Portal pages an order e-mail may sign the customer straight into. */
    public const MAGIC_TARGETS = ['account.dashboard', 'portal.orders', 'portal.licenses'];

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

        return \Illuminate\Support\Facades\URL::temporarySignedRoute('account.magic', now()->addHours($hours), ['user' => $this->id, 'to' => $to, 'h' => $this->magicHash()]);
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
