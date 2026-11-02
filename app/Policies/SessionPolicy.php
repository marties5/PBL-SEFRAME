<?php

namespace App\Policies;

use App\Models\Session;
use App\Models\User;

class SessionPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar sesi.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('superadmin');
    }

    /**
     * Tentukan apakah pengguna dapat melihat detail sesi tertentu.
     */
    public function view(User $user, Session $session): bool
    {
        return $user->hasRole('superadmin');
    }

    /**
     * Tentukan apakah pengguna dapat mencabut (revoke/delete) sebuah sesi.
     */
    public function delete(User $user, Session $session): bool
    {
        return $user->hasRole('superadmin');
    }

    /**
     * Tentukan apakah pengguna dapat mencabut (revoke/delete) banyak sesi sekaligus.
     */
    public function deleteBatch(User $user): bool
    {
        return $user->hasRole('superadmin');
    }
}
