<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Support\Facades\Auth;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index()
    {
        $user = Auth::user();

        // Statistik pengguna & unit bersumber dari db_user (bukan tabel lokal).
        [$totalUsers, $totalUnits, $directoryError] = $this->directoryCounts();

        $stats = [
            ['label' => 'Pengguna', 'value' => $totalUsers, 'icon' => 'bi-people-fill', 'color' => 'bg-sp-primary'],
            ['label' => 'Roles', 'value' => Role::count(), 'icon' => 'bi-person-fill-check', 'color' => 'bg-blue-500'],
            ['label' => 'Permissions', 'value' => Permission::count(), 'icon' => 'bi-key-fill', 'color' => 'bg-purple-500'],
            ['label' => 'Unit Organisasi', 'value' => $totalUnits, 'icon' => 'bi-buildings-fill', 'color' => 'bg-emerald-500'],
        ];

        // Chart: profil akses baru per bulan (6 bulan terakhir).
        // Ini data LOKAL (kapan user pertama kali punya akses), bukan data db_user.
        $chartLabels = [];
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $chartLabels[] = now()->subMonths($i)->translatedFormat('M Y');
            $chartData[] = User::whereBetween('created_at', [
                now()->subMonths($i)->startOfMonth(),
                now()->subMonths($i)->endOfMonth(),
            ])->count();
        }

        // Tabel: profil akses + identitas live dari db_user.
        $tableRows = User::with('role')->orderBy('username')->limit(50)->get()->map(fn ($u) => [
            'name' => $u->name,
            'nik' => $u->nik ?? '-',
            'username' => $u->username,
            'email' => $u->email ?? '-',
            'unit' => $u->unit_name ?? '-',
            'role' => $u->role->display_name ?? '-',
            'created_at' => $u->created_at?->format('d/m/Y') ?? '-',
        ])->toArray();

        return view('dashboard', compact(
            'user', 'stats', 'chartLabels', 'chartData', 'tableRows', 'directoryError'
        ));
    }

    /**
     * @return array{0:int,1:int,2:?string}
     */
    private function directoryCounts(): array
    {
        try {
            if (! $this->dbUsers->isAvailable()) {
                return [0, 0, 'db_user tidak dapat dihubungi.'];
            }

            return [
                (int) $this->dbUsers->connection()->table('users')->count(),
                (int) $this->dbUsers->connection()->table('units')->count(),
                null,
            ];
        } catch (Throwable $e) {
            return [0, 0, $e->getMessage()];
        }
    }
}
