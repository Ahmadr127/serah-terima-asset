<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hasil pemeriksaan kondisi aset pada satu dokumen serah terima.
 *
 * Ditautkan ke `handover_external_id` (id handover di assets_rs). Data handover
 * tetap milik assets_rs; tabel ini hanya menyimpan hasil pemeriksaan lokal.
 */
class AssetInspection extends Model
{
    use HasFactory;

    public const STATUS_OK = 'baik';
    public const STATUS_DAMAGED = 'rusak';
    public const STATUS_MISSING = 'tidak_ada';

    public const STATUSES = [
        self::STATUS_OK => 'Baik',
        self::STATUS_DAMAGED => 'Rusak',
        self::STATUS_MISSING => 'Tidak Ada',
    ];

    protected $fillable = [
        'handover_external_id',
        'asset_external_id',
        'item_type_id',
        'template_id',
        'item_type_name',
        'template_name',
        'total_items',
        'ok_items',
        'damaged_items',
        'missing_items',
        'notes',
        'inspected_by',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
            'total_items' => 'integer',
            'ok_items' => 'integer',
            'damaged_items' => 'integer',
            'missing_items' => 'integer',
        ];
    }

    /**
     * @return HasMany<AssetInspectionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssetInspectionItem::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsTo<InspectionTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(InspectionTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<InspectionItemType, $this>
     */
    public function itemType(): BelongsTo
    {
        return $this->belongsTo(InspectionItemType::class, 'item_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function hasProblem(): bool
    {
        return ($this->damaged_items + $this->missing_items) > 0;
    }

    /** Ringkasan singkat untuk ditampilkan di daftar/dokumen. */
    public function summary(): string
    {
        return sprintf(
            '%d baik, %d rusak, %d tidak ada (dari %d butir)',
            $this->ok_items,
            $this->damaged_items,
            $this->missing_items,
            $this->total_items
        );
    }
}
