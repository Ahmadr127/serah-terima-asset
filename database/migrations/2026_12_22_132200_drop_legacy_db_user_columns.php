<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'db_user_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('db_user_id');
            });
        }

        // Mirror db_user.units tidak dipakai lagi (master departemen dari SSO).
        Schema::dropIfExists('organization_units');
        Schema::dropIfExists('organization_types');
    }

    public function down(): void
    {
        // tidak dipulihkan; sumber lama db_user sudah dihentikan
    }
};
