<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * `organization_types` dihapus.
 *
 * db_user.units tidak memiliki konsep tipe/level organisasi, sehingga tabel ini
 * tidak punya sumber data di master. Menyimpannya berarti membuat master lokal
 * baru — bertentangan dengan aturan "unit hanya dari db_user".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('organization_types');
    }

    public function down(): void
    {
        Schema::create('organization_types', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('display_name');
            $table->integer('level')->default(1);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }
};
