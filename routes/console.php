<?php

use App\Services\Integration\DbUserService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Sinkronkan mirror `organization_units` dari db_user.units.
 *
 * Tabel lokal bukan master; ini hanya cache agar unit bisa diquery lokal.
 * Aman dijalankan berulang (idempoten).
 */
Artisan::command('db-user:sync-units', function (DbUserService $dbUsers) {
    if (! $dbUsers->isAvailable()) {
        $this->error('db_user tidak dapat dihubungi; mirror unit tidak disinkronkan.');

        return 1;
    }

    $result = $dbUsers->syncUnits();

    $this->info(sprintf(
        'Mirror unit disinkronkan: %d unit (dihapus %d, total %d).',
        $result['synced'],
        $result['deleted'],
        $result['total']
    ));

    return 0;
})->purpose('Sinkronkan mirror unit organisasi dari db_user.units');

// Jalankan tiap jam agar mirror tidak pernah jauh tertinggal dari db_user.
Schedule::command('db-user:sync-units')->hourly()->withoutOverlapping();
