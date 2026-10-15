<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    private const SESSION_KEY = 'password_reset';

    /** Langkah 1: cek email, buka "izin reset" di session. */
    public function start(string $email): void
    {
        $user = User::where('email', $email)->where('is_active', true)->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => 'Email tidak terdaftar.']);
        }

        if (in_array($user->role->slug, config('auth_flow.reset_blocked_roles'), true)) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak dapat direset dari halaman ini. Hubungi administrator.',
            ]);
        }

        session()->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(config('auth_flow.reset_ttl_minutes'))->timestamp,
        ]);
    }

    /** User yang sedang punya izin reset (null jika tidak ada / kedaluwarsa). */
    public function pendingUser(): ?User
    {
        $data = session(self::SESSION_KEY);

        if (! $data || $data['expires_at'] < now()->timestamp) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        return User::find($data['user_id']);
    }

    /** Langkah 2: simpan password baru. */
    public function reset(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save(); // di-hash oleh cast
        session()->forget(self::SESSION_KEY);
    }
}
