<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris hasil pemeriksaan (mis. Engsel = baik).
 *
 * `item_code` / `item_name` disalin dari template supaya riwayat tetap utuh
 * walaupun template diubah atau dihapus di kemudian hari.
 */
class AssetInspectionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_inspection_id',
        'template_item_id',
        'group_label',
        'item_code',
        'item_name',
        'status',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AssetInspection, $this>
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(AssetInspection::class, 'asset_inspection_id');
    }

    public function statusLabel(): string
    {
        return AssetInspection::STATUSES[$this->status] ?? $this->status;
    }
}
