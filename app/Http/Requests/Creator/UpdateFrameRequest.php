<?php

namespace App\Http\Requests\Creator;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFrameRequest extends FormRequest
{
    /**
     * Otorisasi: Hanya user dengan role creator atau superadmin yang boleh memperbarui frame.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('creator', 'superadmin') ?? false;
    }

    /**
     * Aturan validasi pembaruan frame dan koordinat slot.
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'aspect_ratio' => ['required', 'string', 'in:1:3,2:3,1:1,16:9'],
            'overlay_image' => ['nullable', 'file', 'image', 'mimes:png,svg', 'max:10240'], // Opsional saat update
            'price_points' => ['required', 'integer', 'min:0'],
            'layout_config' => ['required', 'string'], // JSON string yang berisi koordinat slot dan rotasi
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Label atribut ramah pengguna.
     */
    public function attributes(): array
    {
        return [
            'title' => 'Nama Desain Frame',
            'description' => 'Deskripsi Frame',
            'aspect_ratio' => 'Rasio Aspek',
            'overlay_image' => 'File Desain Frame (PNG Transparan / SVG)',
            'price_points' => 'Harga Poin',
            'layout_config' => 'Konfigurasi Koordinat & Rotasi Slot Foto',
            'is_active' => 'Status Publikasi Frame',
        ];
    }

    /**
     * Pesan kesalahan khusus.
     */
    public function messages(): array
    {
        return [
            'overlay_image.uploaded' => 'File desain frame gagal diproses oleh server PHP. Pastikan file tidak rusak dan server mengizinkan penulisan berkas temporer.',
            'overlay_image.mimes' => 'File frame wajib berformat PNG transparan (.png) atau SVG (.svg).',
            'overlay_image.max' => 'Ukuran file frame tidak boleh melebihi 10 Megabyte.',
            'layout_config.required' => 'Konfigurasi slot dan rotasi tidak boleh kosong.',
        ];
    }
}
