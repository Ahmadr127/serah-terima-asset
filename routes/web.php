<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetHandoverController;
use App\Http\Controllers\DirectoryUserController;
use App\Http\Controllers\UnitDirectoryController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will be
| assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect('/login');
});

// Authentication routes
// Registrasi mandiri dihapus: akun hanya dibuat di db_user (sistem-user).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Profile routes
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');

    // Akses Pengguna: PENGATURAN ROLE saja.
    // Identitas user tidak dikelola di sini — master user ada di db_user.
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    });

    // Audit Log routes
    Route::middleware('permission:view_activity_logs')->group(function () {
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
        Route::get('activity-logs/subject/{type}/{id}', [ActivityLogController::class, 'forSubject'])->name('activity-logs.subject');
    });

    // Asset handover (serah terima) - sumber data: assets_rs API
    Route::middleware('permission:manage_handovers')->group(function () {
        Route::get('asset-handovers', [AssetHandoverController::class, 'index'])->name('asset-handovers.index');
        Route::get('asset-handovers/create', [AssetHandoverController::class, 'create'])->name('asset-handovers.create');
        // Pencarian aset untuk x-searchable-select (JSON).
        Route::get('asset-handovers/search-assets', [AssetHandoverController::class, 'searchAssets'])->name('asset-handovers.search-assets');
        Route::post('asset-handovers', [AssetHandoverController::class, 'store'])->name('asset-handovers.store');
        Route::get('asset-handovers/{handover}/edit', [AssetHandoverController::class, 'edit'])->name('asset-handovers.edit')->whereNumber('handover');
        Route::put('asset-handovers/{handover}', [AssetHandoverController::class, 'update'])->name('asset-handovers.update')->whereNumber('handover');
        Route::get('asset-handovers/{handover}', [AssetHandoverController::class, 'show'])->name('asset-handovers.show')->whereNumber('handover');
        Route::get('asset-handovers/{handover}/attachment', [AssetHandoverController::class, 'attachment'])->name('asset-handovers.attachment')->whereNumber('handover');
        // TTD PIC lama, PIC baru & petugas disimpan lokal (assets_rs tidak punya field TTD).
        Route::get('asset-handovers/{handover}/signature/{role?}', [AssetHandoverController::class, 'signature'])
            ->name('asset-handovers.signature')
            ->whereNumber('handover')
            ->whereIn('role', ['pic_lama', 'pic_baru', 'petugas']);
        // Export PDF Berita Acara Serah Terima (kop resmi + TTD bila ada).
        Route::get('asset-handovers/{handover}/pdf', [AssetHandoverController::class, 'exportPdf'])
            ->name('asset-handovers.pdf')
            ->whereNumber('handover');
    });

    // Role Management routes
    Route::middleware('permission:manage_roles')->group(function () {
        Route::resource('roles', RoleController::class);
    });

    // Permission Management routes
    // Dihapus: permission dikelola lewat matriks di halaman Roles.

    // Asset master (read-only, sumber: assets_rs API + snapshot lokal)
    Route::middleware('permission:view_assets')->group(function () {
        Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('assets/{asset}', [AssetController::class, 'show'])->name('assets.show')->whereNumber('asset');
    });

    // Direktori pengguna (sumber & tujuan tulis: db_user.users).
    // CRUD identitas dibatasi permission manage_users; pembacaan cukup
    // view_directory. `units` adalah satu-satunya halaman unit; mirror
    // organization_units dipakai internal (sinkron via `db-user:sync-units`).
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('directory-users/create', [DirectoryUserController::class, 'create'])->name('directory-users.create');
        Route::post('directory-users', [DirectoryUserController::class, 'store'])->name('directory-users.store');
        Route::get('directory-users/{directoryUser}/edit', [DirectoryUserController::class, 'edit'])->name('directory-users.edit')->whereNumber('directoryUser');
        Route::put('directory-users/{directoryUser}', [DirectoryUserController::class, 'update'])->name('directory-users.update')->whereNumber('directoryUser');
        Route::delete('directory-users/{directoryUser}', [DirectoryUserController::class, 'destroy'])->name('directory-users.destroy')->whereNumber('directoryUser');
    });

    Route::middleware('permission:view_directory')->group(function () {
        Route::get('directory-users', [DirectoryUserController::class, 'index'])->name('directory-users.index');
        Route::get('directory-users/{directoryUser}', [DirectoryUserController::class, 'show'])->name('directory-users.show')->whereNumber('directoryUser');
        Route::get('units', [UnitDirectoryController::class, 'index'])->name('units.index');
        Route::get('units/{unit}', [UnitDirectoryController::class, 'show'])->name('units.show')->whereNumber('unit');
    });

});
