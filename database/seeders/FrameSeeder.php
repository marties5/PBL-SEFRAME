<?php

namespace Database\Seeders;

use App\Models\Frame;
use App\Models\User;
use Illuminate\Database\Seeder;

class FrameSeeder extends Seeder
{
    /**
     * Seed sample frame into database.
     */
    public function run(): void
    {
        $creator = User::where('email', 'creator@seframe.id')->first()
            ?? User::where('email', 'creator@example.com')->first();

        if (! $creator) {
            return;
        }

        $sampleFrame = [
            'creator_id' => $creator->id,
            'title' => 'SEFRAME Duo Split Studio (Classic White)',
            'slug' => 'seframe-duo-split-classic',
            'description' => 'Frame photobooth 2-slot duo split bernuansa brutalist monokrom dengan aksen mint-teal. Cocok untuk sesi bilateral host & remote guest.',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/seframe-duo-strip.png',
            'preview_path' => 'frames/seframe-duo-strip.png',
            'slot_count' => 2,
            'price_points' => 0,
            'is_active' => true,
            'layout_config' => [
                'canvas' => [
                    'width' => 800,
                    'height' => 1200,
                    'background_color' => '#ffffff',
                ],
                'slots' => [
                    [
                        'id' => 1,
                        'order' => 1,
                        'label' => 'Take 1 (Host Kamera Atas)',
                        'x' => 50,
                        'y' => 95,
                        'width' => 700,
                        'height' => 460,
                    ],
                    [
                        'id' => 2,
                        'order' => 2,
                        'label' => 'Take 2 (Guest Kamera Bawah)',
                        'x' => 50,
                        'y' => 610,
                        'width' => 700,
                        'height' => 460,
                    ],
                ],
            ],
        ];

        Frame::updateOrCreate(
            ['slug' => $sampleFrame['slug']],
            $sampleFrame
        );
    }
}
