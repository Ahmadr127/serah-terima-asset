<?php

namespace App\Http\Requests\Inspection;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi template pemeriksaan beserta butir-butirnya.
 *
 * Butir dikirim sebagai array `items[]` sehingga satu form submit bisa
 * membuat/mengubah template sekaligus seluruh checklist-nya.
 */
class TemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $template = $this->route('inspection_template');
        $id = $template instanceof \App\Models\InspectionTemplate ? $template->id : $template;

        return [
            'item_type_id' => ['required', 'integer', Rule::exists('inspection_item_types', 'id')],
            'code' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9_\-]+$/',
                Rule::unique('inspection_templates', 'code')->ignore($id)->where(
                    fn ($q) => $q->where('item_type_id', $this->integer('item_type_id'))
                ),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],

            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.group_label' => ['nullable', 'string', 'max:80'],
            'items.*.name' => ['nullable', 'string', 'max:150'],
            'items.*.hint' => ['nullable', 'string', 'max:255'],
            'items.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'item_type_id.required' => 'Jenis barang wajib dipilih.',
            'code.unique' => 'Kode template sudah dipakai pada jenis barang ini.',
            'code.regex' => 'Kode hanya boleh huruf kecil, angka, garis bawah, atau strip.',
        ];
    }
}
