<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Template pemeriksaan milik satu jenis barang.
 *
 * Satu jenis barang boleh punya beberapa template (mis. "Laptop Standar" dan
 * "Laptop Medis"); yang aktif pertama dipakai otomatis saat serah terima.
 */
class InspectionTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_type_id',
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<InspectionItemType, $this>
     */
    public function itemType(): BelongsTo
    {
        return $this->belongsTo(InspectionItemType::class, 'item_type_id');
    }

    /**
     * @return HasMany<InspectionTemplateItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InspectionTemplateItem::class, 'template_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<InspectionTemplateItem, $this>
     */
    public function activeItems(): HasMany
    {
        return $this->items()->where('is_active', true);
    }

    /** Butir dikelompokkan sesuai `group_label` untuk tampilan form. */
    public function groupedItems(): array
    {
        return $this->activeItems->groupBy(fn (InspectionTemplateItem $item) => $item->group_label ?: 'Umum')
            ->map(fn ($items, $label) => ['label' => $label, 'items' => $items->values()])
            ->values()
            ->all();
    }
}
