<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\Update;
use App\Http\Services\UserService;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Akses Pengguna — pengaturan role & status aktif saja.
 *
 * Master user/PIC ada di db_user; aplikasi ini tidak membuat/menghapus user
 * dan tidak menyunting identitas (nama/NIP/email/unit). Profil akses lokal
 * dibuat otomatis saat user login (lihat DbUserAuthenticator).
 */
class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index(Request $request)
    {
        $users = $this->userService->getUsers(
            $request->only(['search', 'role_id', 'is_active', 'per_page'])
        );

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('display_name')->get(),
            'search' => (string) $request->query('search', ''),
            'roleId' => (string) $request->query('role_id', ''),
            'isActive' => (string) $request->query('is_active', ''),
        ]);
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user->loadMissing('role'),
            'roles' => Role::orderBy('display_name')->get(),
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
}
