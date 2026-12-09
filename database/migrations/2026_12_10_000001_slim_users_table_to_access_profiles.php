<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel `users` lokal bukan master user.
 *
 * Master user/PIC adalah db_user.users. Tabel ini hanya menyimpan PROFIL AKSES
 * (role, status aktif, penanda keamanan). Kolom identitas (name, nik, email)
 * dihapus karena selalu dibaca live dari db_user.
 *
 * `username` sengaja dipertahankan sebagai satu-satunya kolom identitas:
 * dibutuhkan sebagai kunci login fallback darurat bila db_user tidak tersedia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['name', 'nik', 'email', 'email_verified_at', 'organization_unit_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->string('nik')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->unsignedBigInteger('organization_unit_id')->nullable();
        });

        // Kembalikan unique index email (Postgres mengizinkan banyak NULL).
        Schema::table('users', function (Blueprint $table) {
            $table->unique('email');
        });
    }
};
