<?php

namespace Database\Seeders;

use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\SessionPhoto;
use App\Models\User;
use Illuminate\Database\Seeder;

class PhotoSessionSeeder extends Seeder
{
    public function run(): void
    {
        $defaultUser = User::where('email', 'user@seframe.id')->first()
            ?? User::where('email', 'user@example.com')->first()
            ?? User::first();

        if (! $defaultUser) {
            return;
        }

        // 1. Sesi 1: SF-84920
        $host1 = User::where('email', 'user@seframe.id')->first() ?? $defaultUser;
        $frame1 = Frame::where('slug', 'seframe-duo-split-classic')->first() ?? Frame::first();

        $session1 = PhotoSession::firstOrCreate(
            ['session_code' => 'SF-84920'],
            [
                'uuid' => '24e42d8d-e0d3-490a-a978-6ba9f7dd1c48',
                'host_id' => $host1->id,
                'frame_id' => $frame1?->id,
                'title' => 'Sesi LDR #MLG-BDG',
                'status' => 'ready',
                'host_city' => 'Malang',
                'partner_name' => 'Elmira (Partner)',
                'partner_city' => 'Bandung',
                'take_limit' => 10,
                'current_take' => 2,
                'expires_at' => now()->addDays(7),
            ]
        );

        if ($session1->photos()->count() === 0) {
            SessionPhoto::create([
                'photo_session_id' => $session1->id,
                'user_id' => $host1->id,
                'file_path' => 'sessions/sample-photo-1.png',
                'slot_number' => 1,
                'take_number' => 1,
            ]);
            SessionPhoto::create([
                'photo_session_id' => $session1->id,
                'user_id' => $host1->id,
                'file_path' => 'sessions/sample-photo-2.png',
                'slot_number' => 2,
                'take_number' => 2,
            ]);
        }

        // 2. Sesi 2: SF-RACW6
        $host2 = User::where('email', 'user@gmail.com')->first() ?? $defaultUser;
        $frame2 = Frame::where('slug', 'dkfmdsks-uv52hq')->first() ?? Frame::first();

        PhotoSession::firstOrCreate(
            ['session_code' => 'SF-RACW6'],
            [
                'uuid' => 'dc441a05-230a-46ad-8f4e-5c8502e26251',
                'host_id' => $host2->id,
                'frame_id' => $frame2?->id,
                'title' => 'Sesi Kenangan #459',
                'status' => 'ready',
                'host_city' => 'Malang',
                'partner_name' => 'Partner (Undangan)',
                'partner_city' => 'Bandung',
                'take_limit' => 6,
                'current_take' => 0,
                'expires_at' => now()->addDays(7),
            ]
        );
    }
}
