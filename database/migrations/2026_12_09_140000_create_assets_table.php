<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot lokal aset dari API assets_rs.
     * Master identitas aset tetap di assets_rs; tabel ini hanya cache/profil lokal
     * untuk kebutuhan relasi serah terima.
     */
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->nullable()->index();
            $table->string('asset_code', 100)->nullable()->index();
            $table->string('asset_name', 255)->nullable();
            $table->string('asset_type', 255)->nullable();
            $table->string('asset_number', 255)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('location_label', 255)->nullable();
            $table->string('unit_name', 255)->nullable();
            $table->string('condition_label', 100)->nullable();
            $table->string('asset_status', 100)->nullable();
            $table->unsignedBigInteger('pic_user_id')->nullable();
            $table->string('pic_name', 255)->nullable();
            $table->string('pic_nip', 50)->nullable();
            $table->json('api_payload')->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['external_id', 'asset_type'], 'assets_external_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
