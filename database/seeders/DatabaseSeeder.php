<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed role, permission, dan profil akses admin awal.
     *
     * Catatan: user/PIC TIDAK dibuat di sini — master user ada di db_user.
     * Yang dibuat hanyalah PROFIL AKSES lokal (role + status aktif) yang
     * ditautkan ke db_user lewat `db_user_id`. Profil lain dibuat otomatis
     * saat pengguna login pertama kali (auto-provision).
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            InspectionTemplateSeeder::class,
        ]);

        $adminRole = Role::where('name', 'admin')->first();

        if (! $adminRole) {
            return;
        }

        // Profil akses admin darurat (fallback lokal bila db_user tidak tersedia).
        // firstOrCreate: jangan menimpa role/password profil yang sudah ada.
        User::query()->firstOrCreate(
            ['username' => 'admin'],
            [
                'db_user_id' => 1,
                'role_id' => $adminRole->id,
                'is_active' => true,
                'must_change_password' => true,
                'password' => bcrypt('123'),
            ]
        );
    }
}
