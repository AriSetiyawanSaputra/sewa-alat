<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $nik_identitas
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property string|null $no_hp
 * @property string|null $alamat
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'nik_identitas', 'password', 'role', 'no_hp', 'alamat', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'penyewa',
        'is_active' => true,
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
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }

    public function isPenyewa(): bool
    {
        return $this->role === 'penyewa';
    }

    /**
     * @return HasMany<Penyewaan, $this>
     */
    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'id_penyewa');
    }

    /**
     * @return HasMany<Penyewaan, $this>
     */
    public function penyewaanDiproses(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'id_petugas');
    }

    /**
     * @return HasMany<Pengembalian, $this>
     */
    public function pengembalianDiproses(): HasMany
    {
        return $this->hasMany(Pengembalian::class, 'id_petugas');
    }

    /**
     * @return HasMany<StockOpname, $this>
     */
    public function stockOpname(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'id_petugas');
    }

    /**
     * @return HasMany<LogAktivitas, $this>
     */
    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'id_user');
    }
}
