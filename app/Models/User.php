<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'google_id',
        'password',
        'role',
        'organization',
        'initials',
        'avatar_url',
        'auth_provider',
        'preferred_lang',
        'allowed_hubs',
        'default_hub',
    ];

    public function allowedHubs(): array
    {
        if (is_array($this->allowed_hubs) && count($this->allowed_hubs) > 0) {
            return array_values(array_filter($this->allowed_hubs, fn ($h) => in_array($h, ['prestasi', 'humhub'], true)));
        }
        return match ($this->role) {
            'admin', 'key_user', 'partner', 'learner', 'public' => ['prestasi', 'humhub'],
            'prestasi_admin' => ['prestasi'],
            'humhub_admin' => ['humhub'],
            default => ['prestasi'],
        };
    }

    public function canAccessHub(string $hub): bool
    {
        return $this->role === 'admin' || in_array($hub, $this->allowedHubs(), true);
    }

    public function canManagePrestasi(): bool
    {
        return in_array($this->role, ['admin', 'prestasi_admin'], true);
    }

    public function canManageHumhub(): bool
    {
        return in_array($this->role, ['admin', 'humhub_admin'], true);
    }

    public function canApproveMarket(): bool
    {
        return in_array($this->role, ['admin', 'humhub_admin', 'key_user'], true);
    }

    public function canPostSitrep(): bool
    {
        return in_array($this->role, ['admin', 'humhub_admin', 'key_user', 'partner'], true);
    }

    public function canViewAudit(): bool
    {
        return in_array($this->role, ['admin', 'prestasi_admin', 'humhub_admin', 'key_user'], true);
    }

    public function canSellVendor(): bool
    {
        return in_array($this->role, ['admin', 'humhub_admin', 'key_user', 'partner'], true);
    }

    public function canViewRoadmap(): bool
    {
        return in_array($this->role, ['admin', 'prestasi_admin', 'humhub_admin', 'key_user'], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Super Admin',
            'prestasi_admin' => 'Admin PRESTASI (LMS)',
            'humhub_admin' => 'Koordinator HumHub',
            'key_user' => 'Pengguna Utama (Staf)',
            'partner' => 'Mitra / Vendor',
            'public' => 'Umum / Publik',
            default => 'Peserta / Relawan',
        };
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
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
            'allowed_hubs' => 'array',
        ];
    }
}
