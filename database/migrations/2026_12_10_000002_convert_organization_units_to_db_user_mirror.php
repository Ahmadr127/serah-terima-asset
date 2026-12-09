<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `organization_units` menjadi MIRROR dari db_user.units.
 *
 * db_user.units hanya punya: kode_unit, nama_unit, deskripsi_unit, status_unit.
 * Tidak ada tipe, hierarki (parent), kepala unit, maupun daftar anggota di sana,
 * sehingga kolom-kolom itu dihapus (tidak punya sumber data).
 *
 * Tabel lokal tidak boleh menjadi sumber kebenaran: isinya hasil sinkronisasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('organization_units');

        Schema::create('organization_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('db_user_unit_id')->unique();
            $table->string('kode_unit', 50)->nullable();
            $table->string('nama_unit', 255);
            $table->text('deskripsi_unit')->nullable();
            $table->string('status_unit', 50)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('nama_unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_units');

        Schema::create('organization_units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedBigInteger('type_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('head_id')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
};
