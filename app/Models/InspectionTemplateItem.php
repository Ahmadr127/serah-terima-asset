<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu butir pemeriksaan pada template (mis. "Engsel", "Baterai", "Keyboard").
 */
class InspectionTemplateItem extends Model
{
    use HasFactory;

    public const GROUPS = ['Fisik', 'Fungsi', 'Kelengkapan', 'Kebersihan', 'Keamanan'];

    protected $fillable = [
        'template_id',
        'group_label',
        'code',
        'name',
        'hint',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<InspectionTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(InspectionTemplate::class, 'template_id');
    }
}
