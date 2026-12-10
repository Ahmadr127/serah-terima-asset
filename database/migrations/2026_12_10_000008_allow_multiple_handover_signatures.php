<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu dokumen serah terima kini bisa punya dua tanda tangan:
 * - `pic_lama` : PIC lama yang menyerahkan aset
 * - `pic_baru` : PIC baru yang menerima aset
 *
 * Unique lama (`handover_external_id` saja) diganti menjadi pasangan
 * (`handover_external_id`, `signer_role`) agar penandatanganan ulang tetap
 * menimpa baris dengan role yang sama, tanpa menimpa role lainnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('handover_signatures', function (Blueprint $table) {
            $table->dropUnique(['handover_external_id']);
        });

        Schema::table('handover_signatures', function (Blueprint $table) {
            $table->unique(['handover_external_id', 'signer_role']);
            // Default lama masih 'pemberi'; samakan dengan role baru.
            $table->string('signer_role', 20)->default('pic_lama')->change();
        });
    }

    public function down(): void
    {
        Schema::table('handover_signatures', function (Blueprint $table) {
            $table->dropUnique(['handover_external_id', 'signer_role']);
        });

        Schema::table('handover_signatures', function (Blueprint $table) {
            $table->string('signer_role', 20)->default('pemberi')->change();
            $table->unique(['handover_external_id']);
        });
    }
};
