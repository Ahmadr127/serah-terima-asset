<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetHandoverController;
use App\Http\Controllers\SsoAuthController;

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
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// SSO (main-sso)
Route::middleware('web')->group(function () {
    Route::get('/auth/sso/redirect', [SsoAuthController::class, 'redirect'])->name('auth.sso.redirect');
    Route::get('/auth/sso/callback', [SsoAuthController::class, 'callback'])->name('auth.sso.callback');
    Route::get('/auth/sso-callback', [SsoAuthController::class, 'callback']); // alias redirect URI
});

// Protected routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Profile routes
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/password', [App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Akses Pengguna: role, departemen, status aktif, dan CRUD pengguna lokal.
    // Identitas (nama/NIK/email/username) bersumber dari SSO main-sso.
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.password.reset');
    });

    // Master departemen lokal
    Route::middleware('permission:manage_departments')->group(function () {
        Route::resource('departments', DepartmentController::class)->except(['show']);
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

    // (Dihapus) directory-users/units db_user: master user/departemen akan diambil dari SSO.

});
