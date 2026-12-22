<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Master user lokal aplikasi (sumber identitas: SSO main-sso).
 */
class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'nik',
        'username',
        'email',
        'password',
        'role_id',
        'department_id',
        'sso_id',
        'sso_sync_version',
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
            'sso_id' => 'integer',
            'sso_sync_version' => 'integer',
            'department_id' => 'integer',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        return (string) ($this->attributes['name'] ?? $this->username ?? 'User');
    }

    public function getUnitNameAttribute(): ?string
    {
        $department = $this->relationLoaded('department') ? $this->getRelation('department') : null;

        return $department?->name;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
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
