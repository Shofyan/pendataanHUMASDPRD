<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // 'role' dan 'admin_signature' SENGAJA tidak ada di daftar ini,
    // sehingga tidak bisa diisi lewat form atau permintaan apa pun.
    protected $fillable = [
        'name',
        'email',
        'password',
        'foto',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'admin_signature',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Akun baru selalu Staff
        static::creating(function (User $user) {
            $user->role = 'staff';
            $user->admin_signature = null;
        });

        // Peran tidak bisa diubah lewat aplikasi
        static::updating(function (User $user) {
            $user->role = $user->getOriginal('role');
            $user->admin_signature = $user->getOriginal('admin_signature');
        });
    }

    // Kunci keamanan dari server (.env), minimal 32 karakter
    public static function adminKey(): ?string
    {
        $key = config('security.admin_lock_key');

        return (is_string($key) && strlen($key) >= 32) ? $key : null;
    }

    // Tanda tangan digital untuk satu akun Admin
    public static function signatureFor(int $id): ?string
    {
        $key = static::adminKey();

        return $key ? hash_hmac('sha256', 'admin|' . $id, $key) : null;
    }

    // Admin sah = peran admin DAN tanda tangannya cocok dengan kunci di server
    public function isAdmin(): bool
    {
        if ($this->role !== 'admin' || empty($this->admin_signature)) {
            return false;
        }

        $expected = static::signatureFor((int) $this->id);

        return $expected !== null && hash_equals($expected, (string) $this->admin_signature);
    }

    public function advertorials()
    {
        return $this->hasMany(Advertorial::class, 'created_by');
    }

    // Alamat foto profil (null kalau belum punya foto)
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('storage/' . $this->foto) : null;
    }

    // Huruf pertama nama, dipakai kalau belum punya foto
    public function getInisialAttribute(): string
    {
        return strtoupper(mb_substr($this->name, 0, 1));
    }
}