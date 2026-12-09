<?php

namespace App\Models;

use App\Services\Integration\DbUserService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Throwable;

/**
 * Profil AKSES aplikasi — bukan master user.
 *
 * Master user/PIC ada di `db_user.users` (sumber kebenaran, tidak dimigrasi).
 * Tabel `users` lokal hanya menyimpan: role, status aktif, penanda keamanan,
 * dan `username` sebagai kunci login fallback darurat.
 *
 * Identitas (nama, NIP, email, unit) dibaca LIVE dari db_user lewat accessor,
 * sehingga tidak pernah ada duplikasi data identitas di aplikasi ini.
 */
class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'db_user_id',
        'username',
        'password',
        'role_id',
        'is_active',
        'must_change_password',
        'failed_attempts',
        'locked_until',
        'last_login_at',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'db_user_id' => 'integer',
        ];
    }

    /* -----------------------------------------------------------------
     |  Identitas dari db_user (read-only, tidak disimpan lokal)
     | ----------------------------------------------------------------- */

    /** Cache profil db_user per request agar tidak query berulang. */
    private ?object $directoryProfile = null;

    private bool $directoryLoaded = false;

    public function directoryProfile(): ?object
    {
        if ($this->directoryLoaded) {
            return $this->directoryProfile;
        }

        $this->directoryLoaded = true;

        if (! $this->db_user_id) {
            return $this->directoryProfile = null;
        }

        try {
            $this->directoryProfile = app(DbUserService::class)->find($this->db_user_id);
        } catch (Throwable) {
            $this->directoryProfile = null;
        }

        return $this->directoryProfile;
    }

    /** Nama lengkap dari db_user (fallback ke username). */
    public function getDisplayNameAttribute(): string
    {
        $profile = $this->directoryProfile();

        return (string) ($profile->nama_lengkap ?? $this->username ?? 'User');
    }

    /** `name` dipakai view/Laravel; diarahkan ke db_user agar tidak duplikat. */
    public function getNameAttribute(): string
    {
        return $this->getDisplayNameAttribute();
    }

    public function getEmailAttribute(): ?string
    {
        return $this->directoryProfile()?->email ?? null;
    }

    public function getNikAttribute(): ?string
    {
        return $this->directoryProfile()?->nip ?? null;
    }

    /** Nama unit dari db_user (bukan dari tabel lokal). */
    public function getUnitNameAttribute(): ?string
    {
        return $this->directoryProfile()?->nama_unit ?? null;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole($role): bool
    {
        if (is_string($role)) {
            return $this->role?->name === $role;
        }

        return $this->role?->id === $role->id;
    }

    public function hasPermission($permission): bool
    {
        return (bool) $this->role?->hasPermission($permission);
    }
}
