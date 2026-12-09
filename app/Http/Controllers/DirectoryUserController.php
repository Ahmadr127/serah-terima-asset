<?php

namespace App\Http\Controllers;

use App\Services\Integration\DbUserService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

/**
 * Direktori pengguna dari db_user (read-only).
 *
 * db_user adalah sumber kebenaran data user/PIC. Halaman ini hanya membaca;
 * perubahan data user dilakukan di aplikasi sistem-user.
 */
class DirectoryUserController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index(Request $request)
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'unit_id' => $request->input('unit_id'),
            'per_page' => (int) $request->input('per_page', 15),
            'page' => (int) $request->input('page', 1),
        ];

        $error = null;
        $users = new LengthAwarePaginator(collect(), 0, $filters['per_page'] ?: 15, 1);

        try {
            $users = $this->dbUsers->list($filters);
            $units = $this->dbUsers->units();
        } catch (Throwable $e) {
            $units = collect();
            $error = $e->getMessage();
        }

        return view('directory-users.index', [
            'users' => $users,
            'units' => $units,
            'error' => $error,
            'search' => $filters['search'],
            'unitId' => $filters['unit_id'],
        ]);
    }

    public function show(int $directoryUser)
    {
        try {
            $user = $this->dbUsers->find($directoryUser);
        } catch (Throwable $e) {
            return redirect()->route('directory-users.index')->with('error', $e->getMessage());
        }

        abort_if(! $user, 404);

        $localUser = \App\Models\User::with('role')->where('db_user_id', $directoryUser)->first();

        return view('directory-users.show', [
            'user' => $user,
            'localUser' => $localUser,
        ]);
    }
}
