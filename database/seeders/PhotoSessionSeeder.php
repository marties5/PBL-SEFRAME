<?php

namespace Database\Seeders;

use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\SessionPhoto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PhotoSessionSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'user@seframe.id')->first();
        if (! $user) {
            return;
        }

        $frame = Frame::first();

        $session = PhotoSession::firstOrCreate(
            ['session_code' => 'SF-84920'],
            [
                'uuid' => (string) Str::uuid(),
                'host_id' => $user->id,
                'frame_id' => $frame?->id,
                'title' => 'Sesi LDR #MLG-BDG',
                'status' => 'ready',
                'host_city' => 'Malang',
                'partner_name' => 'Elmira (Partner)',
                'partner_city' => 'Bandung',
                'take_limit' => 10,
                'current_take' => 2,
                'expires_at' => now()->addHours(2),
            ]
        );

        if ($session->photos()->count() === 0) {
            SessionPhoto::create([
                'photo_session_id' => $session->id,
                'user_id' => $user->id,
                'file_path' => 'sessions/sample-photo-1.png',
                'slot_number' => 1,
                'take_number' => 1,
            ]);
            SessionPhoto::create([
                'photo_session_id' => $session->id,
                'user_id' => $user->id,
                'file_path' => 'sessions/sample-photo-2.png',
                'slot_number' => 2,
                'take_number' => 2,
            ]);
        }
    }
}
