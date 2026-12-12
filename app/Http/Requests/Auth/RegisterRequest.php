<?php

namespace App\Http\Requests\Auth;

use App\Rules\AllowedEmailDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('creator.register*') || ! $this->filled('role')) {
            $defaultRole = $this->routeIs('creator.register*') ? 'creator' : 'user';
            $this->merge([
                'role' => $this->input('role', $defaultRole) ?: $defaultRole,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', new AllowedEmailDomain, 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(config('auth_flow.registrable_roles'))],
        ];
    }
}
