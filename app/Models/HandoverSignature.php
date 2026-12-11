<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Tanda tangan pihak pada dokumen serah terima (PIC lama / PIC baru).
 *
 * Dokumen serah terima sendiri disimpan di assets_rs. TTD tidak bisa dikirim
 * ke sana (API-nya tidak punya field TTD), jadi file PNG disimpan di disk
 * privat aplikasi ini dan baris tabel ini hanya menyimpan metadata + path.
 *
 * Ditautkan ke dokumen lewat `handover_external_id` (id handover di assets_rs).
 */
class HandoverSignature extends Model
{
    /** PIC lama yang menyerahkan aset. */
    public const ROLE_GIVER = 'pic_lama';

    /** PIC baru yang menerima aset. */
    public const ROLE_RECEIVER = 'pic_baru';

    /** Petugas yang memproses serah terima. */
    public const ROLE_OFFICER = 'petugas';

    /** Label role untuk tampilan. */
    public const ROLE_LABELS = [
        self::ROLE_GIVER => 'PIC Lama',
        self::ROLE_RECEIVER => 'PIC Baru',
        self::ROLE_OFFICER => 'Petugas',
    ];

    /** Disk penyimpanan berkas tanda tangan (privat, bukan URL publik). */
    public const DISK = 'local';

    protected $fillable = [
        'handover_external_id',
        'asset_external_id',
        'signer_role',
        'signer_user_id',
        'signer_name',
        'signer_nip',
        'signer_unit',
        'file_path',
        'mime_type',
        'file_size',
        'signed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'handover_external_id' => 'integer',
            'asset_external_id' => 'integer',
            'signer_user_id' => 'integer',
            'file_size' => 'integer',
            'signed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signedAtLabel(): string
    {
        return $this->signed_at
            ? Carbon::parse($this->signed_at)->translatedFormat('d F Y H:i')
            : '—';
    }

    /** Label role penanda tangan (PIC lama / PIC baru). */
    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->signer_role] ?? ucfirst((string) $this->signer_role);
    }

    /** Apakah berkas PNG masih ada di disk. */
    public function fileExists(): bool
    {
        return $this->file_path !== '' && Storage::disk(self::DISK)->exists($this->file_path);
    }
}
