<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'name')) {
                $table->string('name')->nullable()->after('id');
            }
            if (! Schema::hasColumn('users', 'nik')) {
                $table->string('nik')->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->after('nik');
            }
            if (! Schema::hasColumn('users', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('role_id')->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'sso_id')) {
                $table->unsignedBigInteger('sso_id')->nullable()->after('db_user_id');
            }
            if (! Schema::hasColumn('users', 'sso_sync_version')) {
                $table->unsignedBigInteger('sso_sync_version')->nullable()->after('sso_id');
            }
        });

        // Add unique indexes separately for cross-db safety (nullable unique allowed).
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'sso_id')) {
                try {
                    $table->unique('sso_id', 'users_sso_id_unique');
                } catch (\Throwable $e) {
                    // index may already exist
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'sso_id')) {
                try {
                    $table->dropUnique('users_sso_id_unique');
                } catch (\Throwable $e) {
                    // ignore
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'department_id')) {
                $table->dropConstrainedForeignId('department_id');
            }

            $drop = [];
            foreach (['sso_sync_version', 'sso_id', 'email', 'nik', 'name'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $drop[] = $column;
                }
            }

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
