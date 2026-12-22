<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah permission `manage_departments` (idempoten untuk DB existing) dan
 * berikan ke role admin. Dipakai untuk CRUD master departemen lokal.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('permissions')->where('name', 'manage_departments')->exists();

        if (! $exists) {
            $id = DB::table('permissions')->insertGetId([
                'name' => 'manage_departments',
                'display_name' => 'Kelola Departemen',
                'description' => 'Mengelola master departemen lokal (tambah/ubah/hapus)',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $admin = DB::table('roles')->where('name', 'admin')->first();
            if ($admin) {
                DB::table('role_permission')->insert([
                    'role_id' => $admin->id,
                    'permission_id' => $id,
                ]);
            }
        }
    }

    public function down(): void
    {
        $perm = DB::table('permissions')->where('name', 'manage_departments')->first();

        if ($perm) {
            DB::table('role_permission')->where('permission_id', $perm->id)->delete();
            DB::table('permissions')->where('id', $perm->id)->delete();
        }
    }
};
