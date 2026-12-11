<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Petugas yang memproses satu dokumen serah terima.
 *
 * Merupakan data lokal: API assets_rs tidak punya field petugas. Baris
 * ditautkan lewat `handover_external_id` (id dokumen di assets_rs) dan
 * menyimpan snapshot identitas dari db_user.
 */
class HandoverOfficer extends Model
{
    protected $fillable = [
        'handover_external_id',
        'db_user_id',
        'name',
        'nip',
        'unit',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'handover_external_id' => 'integer',
            'db_user_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
