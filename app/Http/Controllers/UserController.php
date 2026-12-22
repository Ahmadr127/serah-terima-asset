<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\Store;
use App\Http\Requests\User\Update;
use App\Http\Services\UserService;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\SsoPasswordService;
use Illuminate\Http\Request;

/**
 * Pengguna lokal â€” CRUD pengguna + pengaturan akses (role, departemen, status).
 *
 * Identitas (nama/NIK/email/username) bersumber dari SSO main-sso dan
 * disinkronkan lewat `sso:sync`; password hanya lewat SSO (K2).
 */
class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected SsoPasswordService $passwords,
    ) {}

    public function index(Request $request)
    {
        $users = $this->userService->getUsers(
            $request->only(['search', 'role_id', 'department_id', 'is_active', 'per_page'])
        );

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('display_name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'search' => (string) $request->query('search', ''),
            'roleId' => (string) $request->query('role_id', ''),
            'departmentId' => (string) $request->query('department_id', ''),
            'isActive' => (string) $request->query('is_active', ''),
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'roles' => Role::orderBy('display_name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Store $request)
    {
        $user = $this->userService->createUser($request->validated());

        $message = 'Pengguna berhasil dibuat. Identitas akan tertaut ke SSO setelah sso:sync berjalan.';

        if (! config('services.sso.sync_enabled')) {
            $message .= ' Sinkronisasi SSO nonaktif â€” jalankan sso:sync manual.';
        }

        return redirect()->route('users.index')->with('success', $message);
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user->loadMissing(['role', 'department']),
            'roles' => Role::orderBy('display_name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Update $request, User $user)
    {
        // Jangan sampai admin mengunci dirinya sendiri.
        if ($user->id === auth()->id() && ! (bool) $request->input('is_active', true)) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }

        $this->userService->updateAccess($user, $request->validated());

        return redirect()->route('users.index')->with('success', 'Akses pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $this->userService->destroyUser($user);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Reset password user oleh admin lewat SSO (tanpa password lama).
     *
     * Butuh flag `can_reset_passwords` aktif pada client di Main SSO.
     */
    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $result = $this->passwords->reset($user, $data['password']);

        if (! $result['ok']) {
            $errors = $result['errors'] ?? [];
            if (empty($errors)) {
                $errors = ['password' => [$result['message'] ?? 'Gagal reset password.']];
            }

            return back()->withErrors($errors)->withInput();
        }

        return redirect()->route('users.edit', $user)
            ->with('success_password', 'Password berhasil direset di SSO.');
    }
}
