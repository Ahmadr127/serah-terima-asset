<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Mirror unit organisasi dari `db_user.units`.
 *
 * Bukan master: sumber kebenaran ada di db_user. Tabel ini hanya cache hasil
 * sinkronisasi (lihat DbUserService::syncUnits()) agar bisa dipakai query lokal.
 * Tidak ada tipe, hierarki, kepala unit, atau daftar anggota karena db_user
 * tidak menyediakan data tersebut.
 */
class OrganizationUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'db_user_unit_id',
        'kode_unit',
        'nama_unit',
        'deskripsi_unit',
        'status_unit',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'db_user_unit_id' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return strtolower((string) $this->status_unit) === 'aktif';
    }

    /**
     * `name` dipakai ActivityLog & view generik yang mengasumsikan kolom `name`.
     * Diarahkan ke nama_unit agar tidak ada kolom duplikat.
     */
    public function getNameAttribute(): ?string
    {
        return $this->nama_unit;
    }

    /** Label untuk dropdown/select. */
    public function getLabelAttribute(): string
    {
        $code = trim((string) $this->kode_unit);

        return $code !== '' ? "{$this->nama_unit} ({$code})" : (string) $this->nama_unit;
    }
}
