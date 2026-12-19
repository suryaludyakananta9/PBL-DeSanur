<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

/**
 * Kelas Users (SRS 4.6) - Tabel users (SRS 5.1.1).
 * Role hanya: wisatawan | admin. Password disimpan sebagai hash (KNF-01) pada kolom password_hash.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_WISATAWAN = 'wisatawan';

    public const ROLE_ADMIN = 'admin';

    /** Kolom password sesuai SRS: password_hash */
    protected $authPasswordName = 'password_hash';

    /**
     * 'role' sengaja TIDAK fillable (mass_assignment): role tidak pernah bisa ikut terisi dari input form.
     * Role diatur eksplisit lewat forceFill() di seeder / kode internal.
     */
    protected $fillable = ['name', 'email', 'password_hash'];

    protected $attributes = ['role' => self::ROLE_WISATAWAN];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['password_hash' => 'hashed'];
    }

    /** Tabel users pada SRS tidak memiliki remember_token. */
    public function getRememberTokenName()
    {
        return '';
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isWisatawan(): bool
    {
        return $this->role === self::ROLE_WISATAWAN;
    }

    /** Operasi Class Diagram: verifyPassword() */
    public function verifyPassword(string $plain): bool
    {
        return Hash::check($plain, $this->password_hash);
    }

    /** Operasi Class Diagram: updateProfile() */
    public function updateProfile(array $data): bool
    {
        return $this->update($data);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
