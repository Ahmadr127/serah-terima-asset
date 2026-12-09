<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanda tangan (TTD) pemberi pada dokumen serah terima.
 *
 * Latar belakang:
 * - API assets_rs hanya menerima to_user_id, handover_date, location_id,
 *   condition_id, status_id, notes, dan attachment. Tidak ada field TTD.
 * - Karena itu TTD disimpan di aplikasi ini: file PNG di disk privat
 *   (`storage/app/private/signatures/...`) + baris tabel lokal yang ditautkan
 *   ke `handover_external_id` (id dokumen di assets_rs).
 *
 * Satu dokumen hanya punya satu tanda tangan pemberi (unique
 * `handover_external_id`), sehingga penandatanganan ulang menimpa file lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_signatures', function (Blueprint $table) {
            $table->id();
            // id handover pada assets_rs (bukan FK lintas database).
            $table->unsignedBigInteger('handover_external_id')->unique();
            $table->unsignedBigInteger('asset_external_id')->nullable();

            // pemberi = PIC lama yang menyerahkan aset.
            $table->string('signer_role', 20)->default('pemberi');
            // id user di db_user (bukan FK lintas database).
            $table->unsignedBigInteger('signer_user_id')->nullable();
            $table->string('signer_name', 150);
            $table->string('signer_nip', 50)->nullable();
            $table->string('signer_unit', 150)->nullable();

            // Path relatif pada disk `local` (privat).
            $table->string('file_path');
            $table->string('mime_type', 50)->default('image/png');
            $table->unsignedInteger('file_size')->default(0);

            $table->timestamp('signed_at')->nullable();
            // Profil akses lokal yang menyimpan (bukan penanda tangan).
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('asset_external_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_signatures');
    }
};
