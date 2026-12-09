<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master JENIS BARANG untuk pemeriksaan (laptop, desktop pc, printer, ...).
 *
 * assets_rs hanya punya 7 tipe besar (mis. "F/A PERALATAN KOMPUTER") sehingga
 * tidak bisa membedakan laptop dari PC. Jenis barang di sini lebih spesifik dan
 * dicocokkan ke aset lewat `keywords` (lihat InspectionTemplateResolver).
 */
class InspectionItemType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'keywords',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<InspectionTemplate, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(InspectionTemplate::class, 'item_type_id')->orderBy('id');
    }

    public function activeTemplate(): ?InspectionTemplate
    {
        return $this->templates()->where('is_active', true)->first();
    }

    /** Kata kunci siap pakai (huruf kecil, tanpa spasi kosong). */
    public function normalizedKeywords(): array
    {
        return collect($this->keywords ?? [])
            ->map(fn ($k) => mb_strtolower(trim((string) $k)))
            ->filter()
            ->values()
            ->all();
    }
}
