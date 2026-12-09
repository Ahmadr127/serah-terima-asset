<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeder permission & role dasar.
 *
 * Idempoten: aman dijalankan berulang (updateOrCreate + syncWithoutDetaching)
 * karena data role/permission bisa sudah dibuat oleh migrasi.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'manage_roles', 'display_name' => 'Kelola Roles', 'description' => 'Mengelola roles dan permissions'],
            ['name' => 'view_dashboard', 'display_name' => 'Lihat Dashboard', 'description' => 'Melihat halaman dashboard'],
            ['name' => 'manage_users', 'display_name' => 'Atur Akses Pengguna', 'description' => 'Mengatur role dan status aktif profil akses pengguna'],
            ['name' => 'view_activity_logs', 'display_name' => 'Lihat Audit Log', 'description' => 'Melihat audit log'],
            ['name' => 'view_assets', 'display_name' => 'Lihat Aset', 'description' => 'Melihat daftar aset dari assets_rs'],
            ['name' => 'view_directory', 'display_name' => 'Lihat Direktori', 'description' => 'Melihat daftar pengguna dan unit dari db_user'],
            ['name' => 'manage_handovers', 'display_name' => 'Kelola Serah Terima Aset', 'description' => 'Membuat dan melihat dokumen serah terima aset'],
            ['name' => 'manage_inspection_templates', 'display_name' => 'Kelola Template Pemeriksaan', 'description' => 'Mengelola jenis barang & template checklist pemeriksaan aset'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission['name']],
                [
                    'display_name' => $permission['display_name'],
                    'description' => $permission['description'],
                ]
            );
        }

        $adminRole = Role::query()->firstOrCreate(
            ['name' => 'admin'],
            [
                'display_name' => 'Administrator',
                'description' => 'Role dengan akses penuh ke sistem',
            ]
        );

        $userRole = Role::query()->firstOrCreate(
            ['name' => 'user'],
            [
                'display_name' => 'Pengguna',
                'description' => 'Role untuk pengguna umum',
            ]
        );

        // Admin mendapat seluruh permission; user hanya yang read-only + handover.
        $adminRole->permissions()->syncWithoutDetaching(Permission::pluck('id')->all());

        $userRole->permissions()->syncWithoutDetaching(
            Permission::whereIn('name', [
                'view_dashboard',
                'view_assets',
                'view_directory',
                'manage_handovers',
            ])->pluck('id')->all()
        );
    }
}
