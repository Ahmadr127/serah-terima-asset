<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Autentikasi aplikasi memakai kredensial `db_user.users`.
 *
 * Tabel `users` lokal hanya menyimpan profil akses (role, status aktif,
 * penanda keamanan) yang ditautkan lewat `db_user_id`. Password tidak pernah
 * menjadi sumber kebenaran di aplikasi ini (kecuali fallback darurat saat
 * db_user tidak tersedia, memakai salinan hash lokal).
 */
class DbUserAuthenticator
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function enabled(): bool
    {
        return (bool) config('services.db_user.auth', true);
    }

    /**
     * @return array{user: ?User, error: ?string}
     */
    public function attempt(string $login, string $password): array
    {
        if (! $this->dbUsers->isAvailable()) {
            return $this->fallbackAttempt($login, $password);
        }

        try {
            $directoryUser = $this->dbUsers->findForLogin($login);
        } catch (Throwable $e) {
            return ['user' => null, 'error' => 'Tidak dapat membaca db_user: '.$e->getMessage()];
        }

        if (! $directoryUser) {
            // Coba fallback lokal (mis. admin lokal) bila akun tidak ada di db_user.
            $local = $this->fallbackAttempt($login, $password);

            return $local['user'] ? $local : ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        if (! $this->dbUsers->verifyPassword($directoryUser, $password)) {
            $this->registerFailedAttempt($directoryUser);

            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        $user = $this->resolveProfile($directoryUser);

        if (! $user) {
            return [
                'user' => null,
                'error' => 'Akun Anda belum memiliki akses ke aplikasi ini. Hubungi Administrator.',
            ];
        }

        if (method_exists($user, 'trashed') && $user->trashed()) {
            return ['user' => null, 'error' => 'Akses akun ini sudah dicabut. Hubungi Administrator.'];
        }

        if (! $user->is_active) {
            return ['user' => null, 'error' => 'Akun Anda tidak aktif. Hubungi Administrator.'];
        }

        if ($user->isLocked()) {
            return [
                'user' => null,
                'error' => 'Akun terkunci sementara sampai '.$user->locked_until->format('H:i').'. Coba lagi nanti.',
            ];
        }

        $this->syncProfileFromDirectory($user, $directoryUser);
        $this->ensureAdminRole($user, $directoryUser);

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return ['user' => $user, 'error' => null];
    }

    /** Profil akses untuk user db_user; dibuat otomatis bila diizinkan. */
    public function resolveProfile(object $directoryUser): ?User
    {
        $user = User::withTrashed()->where('db_user_id', $directoryUser->id)->first();
        if ($user) {
            return $user;
        }

        // Adopsi profil lama yang username-nya sama agar tidak ada duplikat.
        $user = User::withTrashed()
            ->whereNull('db_user_id')
            ->where('username', $directoryUser->username)
            ->first();

        if ($user) {
            $user->forceFill(['db_user_id' => $directoryUser->id])->save();

            return $user;
        }

        if (! config('services.db_user.auto_provision', false)) {
            return null;
        }

        return $this->provision($directoryUser);
    }

    /** Buat profil akses lokal untuk user db_user memakai role default. */
    public function provision(object $directoryUser, ?int $roleId = null, bool $isActive = true): User
    {
        $roleName = $this->defaultRoleNameFor($directoryUser);
        $role = $roleId ? Role::find($roleId) : Role::where('name', $roleName)->first();

        if (! $role) {
            // fallback: coba role 'admin' agar tidak mengunci instalasi baru
            $role = Role::where('name', 'admin')->first();
        }

        if (! $role) {
            throw new \RuntimeException('Role default untuk akun db_user tidak ditemukan: '.$roleName);
        }

        // Jaga-jaga bila profil sudah ada (mis. data lama tanpa db_user_id):
        // adopsi baris tersebut alih-alih membuat duplikat.
        $existing = User::withTrashed()
            ->where(function ($query) use ($directoryUser) {
                $query->where('db_user_id', $directoryUser->id)
                    ->orWhere('username', $directoryUser->username);
            })
            ->first();

        if ($existing) {
            $existing->forceFill([
                'db_user_id' => $directoryUser->id,
                'role_id' => $existing->role_id ?: $role->id,
            ])->save();

            return $existing;
        }

        return User::create([
            'db_user_id' => $directoryUser->id,
            'username' => $directoryUser->username,
            // Salinan hash HANYA untuk fallback darurat bila db_user tidak tersedia.
            // Sumber kebenaran kredensial tetap db_user.users.
            'password' => $directoryUser->password ?? Hash::make(str()->random(32)),
            'role_id' => $role->id,
            'is_active' => $isActive,
            'must_change_password' => false,
        ]);
    }

    /**
     * Role default untuk akun db_user: akun yang terdaftar di
     * DB_USER_ADMIN_USERNAMES otomatis mendapat role admin.
     */
    private function defaultRoleNameFor(object $directoryUser): string
    {
        $username = strtolower(trim((string) ($directoryUser->username ?? '')));
        $adminUsernames = (array) config('services.db_user.admin_usernames', []);

        foreach ($adminUsernames as $candidate) {
            if ($username !== '' && $username === strtolower(trim((string) $candidate))) {
                return 'admin';
            }
        }

        return (string) config('services.db_user.default_role', 'user');
    }

    /**
     * Sinkronkan hash password & username lokal dari db_user.
     *
     * Identitas (nama/NIP/email/unit) TIDAK disalin — selalu dibaca live dari
     * db_user lewat accessor pada model User.
     */
    public function syncProfileFromDirectory(User $user, object $directoryUser): void
    {
        $attributes = [
            'username' => $directoryUser->username ?? $user->username,
        ];

        if (! empty($directoryUser->password)) {
            $attributes['password'] = $directoryUser->password;
        }

        $user->forceFill($attributes)->save();
    }

    /**
     * Pastikan akun yang terdaftar sebagai admin (DB_USER_ADMIN_USERNAMES)
     * memakai role admin, walaupun profil lokalnya pernah dibuat dengan role lain.
     */
    private function ensureAdminRole(User $user, object $directoryUser): void
    {
        if ($this->defaultRoleNameFor($directoryUser) !== 'admin') {
            return;
        }

        $adminRole = Role::where('name', 'admin')->first();
        if (! $adminRole || (int) $user->role_id === (int) $adminRole->id) {
            return;
        }

        $user->forceFill(['role_id' => $adminRole->id])->save();
        $user->unsetRelation('role');
    }

    /** Verifikasi password saat ini (db_user bila tersedia). */
    public function verifyCurrentPassword(User $user, string $password): bool
    {
        if ($user->db_user_id && $this->dbUsers->isAvailable()) {
            try {
                $directoryUser = $this->dbUsers->find($user->db_user_id);
                if ($directoryUser && isset($directoryUser->password)) {
                    return $this->dbUsers->verifyPassword($directoryUser, $password);
                }
            } catch (Throwable) {
                // Lanjut ke salinan hash lokal.
            }
        }

        return Hash::check($password, (string) $user->password);
    }

    /**
     * Fallback bila db_user tidak dapat dihubungi: pakai salinan hash lokal.
     *
     * @return array{user: ?User, error: ?string}
     */
    private function fallbackAttempt(string $login, string $password): array
    {
        // Email tidak lagi disimpan lokal; fallback hanya memakai username
        // (satu-satunya kolom identitas yang tersisa untuk login darurat).
        $user = User::withTrashed()->where('username', $login)->first();

        if (! $user || ! Hash::check($password, (string) $user->password)) {
            if ($user && ! $user->trashed()) {
                $user->increment('failed_attempts');
                if ($user->failed_attempts >= 5) {
                    $user->forceFill(['locked_until' => now()->addMinutes(15), 'failed_attempts' => 0])->save();
                }
            }

            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        if ($user->trashed() || ! $user->is_active) {
            return ['user' => null, 'error' => 'Akun Anda tidak aktif. Hubungi Administrator.'];
        }

        if ($user->isLocked()) {
            return [
                'user' => null,
                'error' => 'Akun terkunci sementara sampai '.$user->locked_until->format('H:i').'. Coba lagi nanti.',
            ];
        }

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return ['user' => $user, 'error' => null];
    }

    private function registerFailedAttempt(object $directoryUser): void
    {
        $user = User::where('db_user_id', $directoryUser->id)->first();
        if (! $user) {
            return;
        }
        $user->increment('failed_attempts');
        if ($user->failed_attempts >= 5) {
            $user->forceFill(['locked_until' => now()->addMinutes(15), 'failed_attempts' => 0])->save();
        }
    }
}
