<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class MarkTransferredCreatorPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'transfer_proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'transfer_reference' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'transfer_proof' => 'Bukti Transfer',
            'transfer_reference' => 'Nomor Referensi Transfer',
            'admin_note' => 'Catatan Admin',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transfer_proof.required' => 'Bukti transfer wajib diunggah sebelum mengubah status ke Sudah Ditransfer.',
            'transfer_proof.image' => 'Bukti transfer harus berupa file gambar (JPG, PNG, atau WEBP).',
            'transfer_proof.mimes' => 'Format bukti transfer harus JPG, JPEG, PNG, atau WEBP.',
            'transfer_proof.max' => 'Ukuran file bukti transfer maksimal 5 MB.',
        ];
    }
}
