<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template pemeriksaan aset + hasil pemeriksaan saat serah terima.
 *
 * Alur:
 *  1. `inspection_item_types` = master JENIS BARANG (laptop, desktop pc, printer, ...).
 *     Dipakai untuk mencocokkan aset dari assets_rs (yang hanya punya 7 tipe besar)
 *     ke jenis barang yang lebih spesifik lewat `keywords`.
 *  2. `inspection_templates` = template pemeriksaan milik satu jenis barang.
 *  3. `inspection_template_items` = butir pemeriksaan (engsel, baterai, keyboard, ...).
 *  4. `asset_inspections` + `asset_inspection_items` = hasil pengisian, ditautkan ke
 *     id handover di assets_rs. assets_rs TIDAK diubah (tetap sumber kebenaran handover).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_item_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            // Kata kunci untuk mencocokkan tipe/nama aset dari assets_rs.
            $table->jsonb('keywords')->nullable();
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('inspection_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_type_id')->constrained('inspection_item_types')->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['item_type_id', 'code']);
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('inspection_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('inspection_templates')->cascadeOnDelete();
            // Pengelompokan tampilan, mis. "Fisik", "Fungsi", "Kelengkapan".
            $table->string('group_label', 80)->nullable();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->string('hint', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['template_id', 'code']);
            $table->index(['template_id', 'is_active', 'sort_order'], 'idx_insp_items_order');
        });

        Schema::create('asset_inspections', function (Blueprint $table) {
            $table->id();
            // id handover pada assets_rs (bukan FK lintas database).
            $table->unsignedBigInteger('handover_external_id');
            $table->unsignedBigInteger('asset_external_id')->nullable();
            $table->foreignId('item_type_id')->nullable()->constrained('inspection_item_types')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('inspection_templates')->nullOnDelete();

            // Snapshot agar riwayat tetap terbaca walau template berubah.
            $table->string('item_type_name', 120)->nullable();
            $table->string('template_name', 150)->nullable();

            $table->unsignedInteger('total_items')->default(0);
            $table->unsignedInteger('ok_items')->default(0);
            $table->unsignedInteger('damaged_items')->default(0);
            $table->unsignedInteger('missing_items')->default(0);

            $table->text('notes')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamps();

            $table->unique('handover_external_id');
            $table->index('asset_external_id');
        });

        Schema::create('asset_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_inspection_id')->constrained('asset_inspections')->cascadeOnDelete();
            $table->foreignId('template_item_id')->nullable()->constrained('inspection_template_items')->nullOnDelete();

            $table->string('group_label', 80)->nullable();
            $table->string('item_code', 60);
            $table->string('item_name', 150);
            // baik | rusak | tidak_ada
            $table->string('status', 20)->default('baik');
            $table->string('notes', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['asset_inspection_id', 'sort_order'], 'idx_insp_result_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_inspection_items');
        Schema::dropIfExists('asset_inspections');
        Schema::dropIfExists('inspection_template_items');
        Schema::dropIfExists('inspection_templates');
        Schema::dropIfExists('inspection_item_types');
    }
};
