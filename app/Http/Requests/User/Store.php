<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah pengguna lokal.
 *
 * Identitas (nama/NIK/email/username) akan dipush ke SSO lewat `sso:sync`.
 * Password TIDAK diisi di sini (K2): admin menetapkan password awal lewat
 * reset password SSO setelah akun tertaut (`sso_id` terisi).
 */
class Store extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nik')],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah dipakai.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, dash, dan underscore.',
            'email.unique' => 'Email sudah dipakai.',
            'nik.unique' => 'NIK sudah dipakai.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role tidak ditemukan.',
            'department_id.exists' => 'Departemen tidak ditemukan.',
            'is_active.required' => 'Status aktif wajib dipilih.',
        ];
    }
}
