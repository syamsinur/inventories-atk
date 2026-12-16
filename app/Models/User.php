<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'sso_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => UserRole::User->value,
        'is_active' => true,
    ];

    /**
     * Menentukan apakah user diizinkan mengakses panel Filament.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Akun nonaktif langsung ditolak saat login maupun saat sesi masih berjalan.
        return (bool) $this->is_active;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isUser(): bool
    {
        return $this->role === UserRole::User;
    }

    /**
     * Daftar permintaan ATK yang diajukan oleh user ini.
     */
    public function request_items(): HasMany
    {
        return $this->hasMany(RequestItem::class, 'user_id');
    }

    /**
     * Daftar permintaan ATK yang ditinjau (Approve/Reject) oleh admin ini.
     */
    public function reviewed_requests(): HasMany
    {
        return $this->hasMany(RequestItem::class, 'reviewed_by');
    }

    /**
     * Riwayat mutasi stok barang yang dipicu oleh user ini.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(LogRequest::class, 'user_id');
    }

    /**
     * User hanya dapat dihapus jika belum memiliki riwayat permintaan maupun log barang.
     */
    public function canBeDeleted(): bool
    {
        $hasRequests = array_key_exists('request_items_exists', $this->attributes)
            ? (bool) $this->attributes['request_items_exists']
            : $this->request_items()->exists();

        $hasLogs = array_key_exists('logs_exists', $this->attributes)
            ? (bool) $this->attributes['logs_exists']
            : $this->logs()->exists();

        return ! $hasRequests && ! $hasLogs;
    }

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
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }
}
