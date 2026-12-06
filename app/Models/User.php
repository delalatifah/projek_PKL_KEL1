<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',      // Milik Web Profile
        'role_id',   // Milik Web Claver (admin, kepegawaian, kesiswaan, kepsek)
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    // Relasi ke tabel roles (Claver)
    public function claverRole()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    // Relasi opsional jika akun terhubung ke profil PTK/Guru
    public function guru()
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    // Helper cek peran Claver (bisa terima string atau array)
    public function hasClaverRole(string|array $roles): bool
    {
        if (!$this->claverRole) {
            return false;
        }

        return in_array($this->claverRole->name, (array) $roles, true);
    }
}