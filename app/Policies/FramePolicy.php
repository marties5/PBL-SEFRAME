<?php

namespace App\Policies;

use App\Models\Frame;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FramePolicy
{
    /**
     * Pemilik frame, superadmin, atau siapa pun (selama frame aktif) boleh melihat.
     */
    public function view(User $user, Frame $frame): Response|bool
    {
        if ($user->hasRole('superadmin') || $frame->creator_id === $user->id || $frame->is_active) {
            return true;
        }

        return Response::denyAsNotFound();
    }

    /**
     * Hanya pemilik atau superadmin yang boleh mengubah frame.
     */
    public function update(User $user, Frame $frame): Response
    {
        return $this->ownsFrame($user, $frame)
            ? Response::allow()
            : Response::deny('Anda tidak berhak mengedit frame ini.');
    }

    /**
     * Hanya pemilik atau superadmin yang boleh menghapus frame.
     */
    public function delete(User $user, Frame $frame): Response
    {
        return $this->ownsFrame($user, $frame)
            ? Response::allow()
            : Response::deny('Anda tidak berhak menghapus frame ini.');
    }

    private function ownsFrame(User $user, Frame $frame): bool
    {
        return $user->hasRole('superadmin') || $frame->creator_id === $user->id;
    }
}
