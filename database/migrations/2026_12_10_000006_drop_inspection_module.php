<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus total modul pemeriksaan kondisi aset.
 *
 * Keputusan: checklist pemeriksaan tidak dipakai lagi. Seluruh tabel, menu,
 * route, controller, model, service, seeder, dan view ikut dihapus.
 *
 * Tabel yang di-drop (urutan mengikuti foreign key):
 *  - asset_inspection_items  -> asset_inspections
 *  - asset_inspections
 *  - inspection_template_items -> inspection_templates -> inspection_item_types
 *
 * Permission `manage_inspection_templates` juga dihapus; baris di
 * `role_permission` ikut terhapus lewat ON DELETE CASCADE.
 *
 * `down()` membangun ulang struktur tabel seperti kondisi terakhir sebelum
 * migrasi ini (tanpa `is_required` dan tanpa `inspection_templates.sort_order`,
 * karena kolom itu sudah di-drop oleh migrasi 2026_12_10_000005). Data isi
 * template TIDAK dikembalikan — datanya memang sudah dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('asset_inspection_items');
        Schema::dropIfExists('asset_inspections');
        Schema::dropIfExists('inspection_template_items');
        Schema::dropIfExists('inspection_templates');
        Schema::dropIfExists('inspection_item_types');

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'manage_inspection_templates')->delete();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('inspection_item_types')) {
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
        }

        if (! Schema::hasTable('inspection_templates')) {
            Schema::create('inspection_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('item_type_id')->constrained('inspection_item_types')->cascadeOnDelete();
                $table->string('code', 60);
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['item_type_id', 'code']);
            });
        }

        if (! Schema::hasTable('inspection_template_items')) {
            Schema::create('inspection_template_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('template_id')->constrained('inspection_templates')->cascadeOnDelete();
                $table->string('group_label', 80)->nullable();
                $table->string('code', 60);
                $table->string('name', 150);
                $table->string('hint', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['template_id', 'code']);
                $table->index(['template_id', 'is_active', 'sort_order'], 'idx_insp_items_order');
            });
        }

        if (! Schema::hasTable('asset_inspections')) {
            Schema::create('asset_inspections', function (Blueprint $table) {
                $table->id();
                // id handover pada assets_rs (bukan FK lintas database).
                $table->unsignedBigInteger('handover_external_id');
                $table->unsignedBigInteger('asset_external_id')->nullable();
                $table->foreignId('item_type_id')->nullable()->constrained('inspection_item_types')->nullOnDelete();
                $table->foreignId('template_id')->nullable()->constrained('inspection_templates')->nullOnDelete();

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
        }

        if (! Schema::hasTable('asset_inspection_items')) {
            Schema::create('asset_inspection_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('asset_inspection_id')->constrained('asset_inspections')->cascadeOnDelete();
                $table->foreignId('template_item_id')->nullable()->constrained('inspection_template_items')->nullOnDelete();

                $table->string('group_label', 80)->nullable();
                $table->string('item_code', 60);
                $table->string('item_name', 150);
                $table->string('status', 20)->default('baik');
                $table->string('notes', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['asset_inspection_id', 'sort_order'], 'idx_insp_result_order');
            });
        }

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'manage_inspection_templates',
                'display_name' => 'Kelola Template Pemeriksaan',
                'description' => 'Mengelola jenis barang & template checklist pemeriksaan aset',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
