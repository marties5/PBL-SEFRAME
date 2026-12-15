<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class AllowedEmailDomain implements ValidationRule
{
    /**
     * Domain email yang diizinkan untuk login dan registrasi.
     *
     * @var list<string>
     */
    public const ALLOWED_DOMAINS = [
        'gmail.com',
        'mail.com',
        'seframe.id',
    ];

    /**
     * Periksa apakah alamat email menggunakan domain yang diizinkan (case-insensitive, exact match).
     */
    public static function isAllowed(?string $email): bool
    {
        $email = trim((string) $email);
        if ($email === '' || ! str_contains($email, '@')) {
            return false;
        }

        $domain = Str::lower(Str::afterLast($email, '@'));

        return in_array($domain, self::ALLOWED_DOMAINS, true);
    }

    /**
     * Run the validation rule with a generic non-disclosing error message.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isAllowed($value)) {
            $fail('Permintaan tidak dapat diproses.');
        }
    }
}
