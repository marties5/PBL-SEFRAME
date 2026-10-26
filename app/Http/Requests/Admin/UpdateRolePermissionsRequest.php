<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRolePermissionsRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna memiliki otorisasi untuk melakukan permintaan ini.
     * Menggunakan Gate / Dynamic RBAC check.
     */
    public function authorize(): bool
    {
        // Pengecekan hak akses dinamis menggunakan Gate Laravel
        return $this->user()?->can('roles.assign_permissions') ?? false;
    }

    /**
     * Aturan validasi (Validation Rules).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    /**
     * Menyesuaikan nama atribut untuk pesan kesalahan yang ramah pengguna.
     */
    public function attributes(): array
    {
        return [
            'permissions' => 'Daftar Hak Akses (Permissions)',
            'permissions.*' => 'Hak Akses terpilih',
        ];
    }

    /**
     * Pesan kesalahan khusus (Custom Error Messages).
     */
    public function messages(): array
    {
        return [
            'permissions.array' => ':attribute harus berupa array pilihan yang valid.',
            'permissions.*.exists' => 'Salah satu :attribute yang dipilih tidak terdaftar di database.',
        ];
    }
}
