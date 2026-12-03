<?php

namespace App\Http\Requests\Creator;

use Illuminate\Foundation\Http\FormRequest;

class StoreCreatorPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('creator', 'superadmin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('bank_name')) {
            $this->merge(['bank_name' => trim((string) $this->input('bank_name'))]);
        }
        if ($this->has('account_number')) {
            $this->merge(['account_number' => trim((string) $this->input('account_number'))]);
        }
        if ($this->has('account_holder_name')) {
            $this->merge(['account_holder_name' => trim((string) $this->input('account_holder_name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $minTokens = (int) config('payments.payout.min_tokens', 5);
        $maxTokens = (int) config('payments.payout.max_tokens', 100_000);

        return [
            'tokens_requested' => ['required', 'integer', "min:{$minTokens}", "max:{$maxTokens}"],
            'bank_name' => ['required', 'string', 'max:60'],
            'account_number' => ['required', 'string', 'min:5', 'max:50', 'regex:/^[0-9A-Za-z\-\s]+$/'],
            'account_holder_name' => ['required', 'string', 'min:3', 'max:120'],
            'creator_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tokens_requested' => 'Jumlah Token',
            'bank_name' => 'Bank / E-Wallet Tujuan',
            'account_number' => 'Nomor Rekening / Akun',
            'account_holder_name' => 'Nama Pemilik Rekening',
            'creator_note' => 'Catatan Kreator',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tokens_requested.min' => 'Minimal penukaran adalah :min token.',
            'account_number.regex' => 'Nomor rekening hanya boleh berisi angka, huruf, spasi, atau tanda hubung.',
        ];
    }
}
