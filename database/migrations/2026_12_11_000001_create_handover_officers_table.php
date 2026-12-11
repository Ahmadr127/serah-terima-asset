<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Petugas yang memproses dokumen serah terima (data lokal).
 *
 * API assets_rs tidak menerima field petugas, jadi data ini dicatat di
 * aplikasi ini dan ditautkan ke `handover_external_id` (id dokumen di
 * assets_rs). Identitas disimpan sebagai snapshot dari db_user agar tetap
 * terbaca bila db_user sedang tidak tersedia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_officers', function (Blueprint $table) {
            $table->id();
            // id handover pada assets_rs (bukan FK lintas database).
            $table->unsignedBigInteger('handover_external_id')->unique();
            // id user pada db_user (bukan FK lintas database).
            $table->unsignedBigInteger('db_user_id')->nullable();
            $table->string('name', 150);
            $table->string('nip', 50)->nullable();
            $table->string('unit', 150)->nullable();
            // Profil akses lokal yang mencatat.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_officers');
    }
};
