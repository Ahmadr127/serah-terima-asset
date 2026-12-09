<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Snapshot lokal aset master (assets_rs). Sumber kebenaran tetap di API.
     */
    protected $fillable = [
        'external_id', 'asset_code', 'asset_name', 'asset_type', 'asset_number',
        'brand', 'model', 'serial_number', 'location_label', 'unit_name',
        'condition_label', 'asset_status', 'pic_user_id', 'pic_name', 'pic_nip',
        'api_payload', 'source_updated_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'api_payload' => 'array',
            'source_updated_at' => 'datetime',
            'pic_user_id' => 'integer',
            'external_id' => 'integer',
        ];
    }

    public function isLinkedToApi(): bool
    {
        return ! empty($this->external_id);
    }

    public function displayName(): string
    {
        return $this->asset_name ?: $this->asset_code ?: ('Aset #'.$this->getKey());
    }
}
