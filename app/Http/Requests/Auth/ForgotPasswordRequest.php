<?php

namespace App\Http\Requests\Auth;

use App\Rules\AllowedEmailDomain;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['email' => ['required', 'email', new AllowedEmailDomain]];
    }
}
