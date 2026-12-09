<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus konsep "butir wajib" dan "urutan template manual".
 *
 * Alasan:
 * - Checklist pemeriksaan saat serah terima boleh dikosongkan, jadi tidak ada
 *   lagi butir wajib (`is_required`). Validasi `assertRequiredFilled()` ikut
 *   dihapus dari kode.
 * - Urutan template tidak lagi diinput petugas. Urutan butir di dalam template
 *   tetap memakai `inspection_template_items.sort_order` yang diisi otomatis
 *   dari urutan baris di form.
 *
 * Catatan: `down()` mengembalikan kolom beserta default lamanya, sehingga
 * migrasi tetap bisa di-rollback.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index yang memakai sort_order harus dilepas dulu (PostgreSQL tidak
        // mengizinkan drop kolom yang masih dipakai index).
        Schema::table('inspection_templates', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'sort_order']);
        });

        Schema::table('inspection_templates', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });

        Schema::table('inspection_template_items', function (Blueprint $table) {
            $table->dropColumn('is_required');
        });
    }

    public function down(): void
    {
        Schema::table('inspection_templates', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['is_active', 'sort_order']);
        });

        Schema::table('inspection_template_items', function (Blueprint $table) {
            // Default lama `true`; data hasil pemeriksaan tidak terpengaruh
            // karena riwayat menyimpan salinan butir di tabel hasil.
            $table->boolean('is_required')->default(true);
        });
    }
};
