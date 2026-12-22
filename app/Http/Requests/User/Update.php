<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update AKSES pengguna: role, departemen, dan status aktif.
 *
 * Identitas (nama/NIK/email/username) dan password tidak disunting di sini:
 * identitas bersumber dari SSO main-sso, password hanya lewat SSO (K2).
 */
class Update extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role tidak ditemukan.',
            'department_id.exists' => 'Departemen tidak ditemukan.',
            'is_active.required' => 'Status aktif wajib dipilih.',
        ];
    }
}
