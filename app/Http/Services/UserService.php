<?php

namespace App\Http\Services;

use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(protected ActivityLogService $activityLogger) {}

    public function getUsers(array $filters = []): LengthAwarePaginator
    {
        $query = User::with(['role', 'department']);
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('username', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('nik', 'ilike', "%{$search}%");
            });
        }

        if (! empty($filters['role_id'])) $query->where('role_id', $filters['role_id']);
        if (! empty($filters['department_id'])) $query->where('department_id', $filters['department_id']);
        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $perPage = in_array((int) ($filters['per_page'] ?? 10), [5, 10, 25, 50, 100]) ? (int) ($filters['per_page'] ?? 10) : 10;

        return $query->orderBy('name')->orderBy('username')->paginate($perPage)->withQueryString();
    }

    /**
     * Buat pengguna lokal baru.
     *
     * Identitas (nama/NIK/email/username) akan dipush ke SSO oleh `sso:sync`
     * sehingga `sso_id` terisi otomatis. Password TIDAK ditetapkan di sini
     * (K2): baris diberi hash acak yang tidak dapat dipakai login, lalu admin
     * menetapkan password awal lewat reset password SSO (SsoPasswordService).
     */
    public function createUser(array $data): User
    {
        $user = User::query()->create([
            'name' => trim((string) $data['name']),
            'nik' => filled($data['nik'] ?? null) ? trim((string) $data['nik']) : null,
            'username' => trim((string) $data['username']),
            'email' => filled($data['email'] ?? null) ? trim((string) $data['email']) : null,
            'department_id' => $data['department_id'] ?? null,
            'role_id' => $data['role_id'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'password' => Hash::make(Str::random(48)),
            'must_change_password' => false,
        ]);

        $user->refresh()->load(['role', 'department']);

        $this->activityLogger->log(
            $user,
            'created',
            ['attributes' => $user->toArray()],
            "Pengguna {$user->name} dibuat"
        );

        return $user;
    }

    public function updateAccess(User $user, array $data): User
    {
        $oldData = $user->toArray();
        $oldData['role'] = $user->role?->toArray();
        $oldData['department'] = $user->department?->toArray();

        $attributes = [];
        if (array_key_exists('role_id', $data)) $attributes['role_id'] = $data['role_id'];
        if (array_key_exists('department_id', $data)) $attributes['department_id'] = $data['department_id'];
        if (array_key_exists('is_active', $data)) $attributes['is_active'] = (bool) $data['is_active'];

        $user->update($attributes);
        $user->refresh()->load(['role', 'department']);

        $newData = $user->toArray();
        $newData['role'] = $user->role?->toArray();
        $newData['department'] = $user->department?->toArray();
        $this->activityLogger->logUpdated($user, $oldData, $newData);

        return $user;
    }

    public function destroyUser(User $user): void
    {
        $this->activityLogger->logDeleted($user, "Pengguna {$user->name} dihapus");
        $user->delete();
    }
}
