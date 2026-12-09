<?php

namespace App\Http\Services;

use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Integration\DbUserService;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

/**
 * Pengaturan AKSES pengguna (role + status aktif).
 *
 * Identitas user (nama, NIP, email, unit) TIDAK dikelola di sini: master-nya
 * ada di db_user dan dibaca live lewat accessor pada model User. Modul ini
 * hanya mengatur role & status aktif profil akses lokal.
 */
class UserService
{
    public function __construct(
        protected ActivityLogService $activityLogger,
        protected DbUserService $dbUsers,
    ) {}

    /**
     * Daftar profil akses.
     *
     * Pencarian dilakukan pada kolom lokal (username) dan, bila db_user dapat
     * dihubungi, juga pada identitas di db_user (nama/NIP/email) agar user bisa
     * dicari dengan data aslinya tanpa menyimpannya lokal.
     */
    public function getUsers(array $filters = []): LengthAwarePaginator
    {
        $query = User::with('role');

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $matchingDbUserIds = $this->searchDirectoryUserIds($search);

            $query->where(function ($q) use ($search, $matchingDbUserIds) {
                $q->where('username', 'ilike', "%{$search}%");

                if ($matchingDbUserIds !== []) {
                    $q->orWhereIn('db_user_id', $matchingDbUserIds);
                }
            });
        }

        if (! empty($filters['role_id'])) {
            $query->where('role_id', $filters['role_id']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $perPage = in_array((int) ($filters['per_page'] ?? 10), [5, 10, 25, 50, 100])
            ? (int) ($filters['per_page'] ?? 10)
            : 10;

        return $query->orderBy('username')->paginate($perPage)->withQueryString();
    }

    /** Ubah role & status aktif profil akses (bukan identitas). */
    public function updateAccess(User $user, array $data): User
    {
        $oldData = $user->toArray();
        $oldData['role'] = $user->role?->toArray();

        $attributes = [];

        if (array_key_exists('role_id', $data)) {
            $attributes['role_id'] = $data['role_id'];
        }

        if (array_key_exists('is_active', $data)) {
            $attributes['is_active'] = (bool) $data['is_active'];
        }

        $user->update($attributes);
        $user->refresh();
        $user->load('role');

        $newData = $user->toArray();
        $newData['role'] = $user->role?->toArray();

        $this->activityLogger->logUpdated($user, $oldData, $newData);

        return $user;
    }

    /**
     * Cari id db_user berdasarkan nama/NIP/email/username.
     *
     * @return array<int, int>
     */
    private function searchDirectoryUserIds(string $search): array
    {
        try {
            if (! $this->dbUsers->isAvailable()) {
                return [];
            }

            return $this->dbUsers
                ->allUsers()
                ->filter(function ($row) use ($search) {
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $row->nama_lengkap ?? null,
                        $row->nip ?? null,
                        $row->email ?? null,
                        $row->username ?? null,
                    ])));

                    return str_contains($haystack, mb_strtolower($search));
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } catch (Throwable) {
            return [];
        }
    }
}
