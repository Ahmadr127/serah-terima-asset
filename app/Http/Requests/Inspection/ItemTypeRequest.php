<?php

namespace App\Http\Requests\Inspection;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi master JENIS BARANG pemeriksaan.
 *
 * `keywords` diisi satu baris per kata kunci di form, lalu dipecah menjadi array
 * oleh controller (lihat `InspectionItemTypeController::normalizeKeywords()`).
 */
class ItemTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $itemType = $this->route('inspection_item_type');
        $id = $itemType instanceof \App\Models\InspectionItemType ? $itemType->id : $itemType;

        return [
            'code' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9_\-]+$/',
                Rule::unique('inspection_item_types', 'code')->ignore($id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'keywords' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Kode hanya boleh huruf kecil, angka, garis bawah, atau strip (contoh: laptop).',
            'code.unique' => 'Kode jenis barang sudah dipakai.',
        ];
    }
}
