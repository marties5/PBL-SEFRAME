<?php

namespace App\Policies;

use App\Models\PhotoSession;
use App\Models\User;

class PhotoSessionPolicy
{
    /**
     * Determine whether the user can view any photo sessions.
     */
    public function viewAny(User $user): bool
    {
        // Allow all authenticated users to list sessions they are involved in via query scopes
        return $user->id !== null;
    }

    /**
     * Determine whether the user can view a specific photo session.
     */
    public function view(User $user, PhotoSession $session): bool
    {
        return $user->id === $session->host_id
            || $user->id === $session->partner_id
            || $user->hasRole('superadmin');
    }

    /**
     * Determine whether the user can create a photo session.
     */
    public function create(User $user): bool
    {
        // Any logged in user can create a session as host
        return $user->id !== null;
    }

    /**
     * Determine whether the user can delete a photo session.
     */
    public function delete(User $user, PhotoSession $session): bool
    {
        // Only host or superadmin can delete
        return $user->id === $session->host_id || $user->hasRole('superadmin');
    }
}
