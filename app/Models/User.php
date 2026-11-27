<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_OWNER = 'owner';

    public const ROLE_MITRA = 'mitra';

    public const ROLE_RESELLER = 'reseller';

    public const ROLE_SUB_AGEN = 'sub_agen';

    public const ROLE_AGEN = 'agen';

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'address_detail',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Human-readable label for user's role
     */
    public function getRoleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_OWNER => 'Owner',
            self::ROLE_MITRA => 'Mitra (Normal)',
            self::ROLE_RESELLER => 'Reseller',
            self::ROLE_SUB_AGEN => 'Sub Agen',
            self::ROLE_AGEN => 'Agen',
            default => 'Mitra',
        };
    }

    /**
     * Nama tipe akun pembeli tanpa keterangan diskon.
     */
    public function getRoleName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_OWNER => 'Owner',
            self::ROLE_MITRA => 'Mitra Reguler',
            self::ROLE_RESELLER => 'Reseller',
            self::ROLE_SUB_AGEN => 'Sub Agen',
            self::ROLE_AGEN => 'Agen',
            default => 'Mitra Reguler',
        };
    }

    /**
     * Authorization to access Filament admin panel
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAdminAccess();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function hasAdminAccess(): bool
    {
        return $this->isAdmin() || $this->isOwner();
    }

    /**
     * User's orders
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * User's cart items
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
