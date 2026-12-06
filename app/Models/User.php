<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/** An account with a role: admin, operator or customer. */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_OPERATOR = 'operator';
    public const ROLE_CUSTOMER = 'customer';
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_OPERATOR, self::ROLE_CUSTOMER];

    // "role" is intentionally NOT fillable (mass-assignment protection).
    // It can only be set explicitly, e.g. $user->role = 'operator'.
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    // The language preference is saved only through LocaleController (forceFill), not mass-assignment.

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function isOperator(): bool { return $this->role === self::ROLE_OPERATOR; }
    public function isCustomer(): bool { return $this->role === self::ROLE_CUSTOMER; }
    public function canManageShipments(): bool { return $this->isAdmin() || $this->isOperator(); }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'customer_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    public function unreadNotificationCount(): int
    {
        return $this->hasMany(AppNotification::class)->whereNull('read_at')->count();
    }
}
