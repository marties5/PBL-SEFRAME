<?php

namespace Database\Seeders;

use App\Models\Frame;
use App\Models\User;
use Illuminate\Database\Seeder;

class FrameSeeder extends Seeder
{
    /**
     * Seed sample and local frames into database.
     */
    public function run(): void
    {
        $defaultCreator = User::where('email', 'creator@seframe.id')->first()
            ?? User::where('email', 'creator@example.com')->first()
            ?? User::first();

        if (! $defaultCreator) {
            return;
        }

        $frames = [
            [
                'creator_email' => 'creator@seframe.id',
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
            ],
            [
                'creator_email' => 'creator@example.com',
                'title' => 'php artisan storage:link',
                'slug' => 'php-artisan-storagelink-gpaqgn',
                'description' => null,
                'aspect_ratio' => '2:3',
                'overlay_path' => 'frames/a56d1d7a-15d4-4406-9a28-5523f4187405.png',
                'preview_path' => 'frames/a56d1d7a-15d4-4406-9a28-5523f4187405.png',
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
                            'label' => 'Slot 1 (Atas)',
                            'x' => 50,
                            'y' => 95,
                            'width' => 700,
                            'height' => 460,
                            'rotation' => 0,
                        ],
                        [
                            'id' => 2,
                            'order' => 2,
                            'label' => 'Slot 2 (Bawah)',
                            'x' => 50,
                            'y' => 610,
                            'width' => 700,
                            'height' => 460,
                            'rotation' => 0,
                        ],
                    ],
                ],
            ],
            [
                'creator_email' => 'zhidanmarties@gmail.com',
                'title' => 'Galeri Strip Paket Kuota',
                'slug' => 'galeri-strip-paket-kuota-svvijx',
                'description' => "Galeri Strip\r\nPaket Kuota",
                'aspect_ratio' => '2:3',
                'overlay_path' => 'frames/470476c3-f81a-4fe0-a2ed-e7ebaa4b1b07.png',
                'preview_path' => 'frames/470476c3-f81a-4fe0-a2ed-e7ebaa4b1b07.png',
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
                            'label' => 'Slot 1 (Atas)',
                            'x' => 188,
                            'y' => 295,
                            'width' => 426,
                            'height' => 248,
                            'rotation' => 0,
                        ],
                        [
                            'id' => 2,
                            'order' => 2,
                            'label' => 'Slot 2 (Bawah)',
                            'x' => 188,
                            'y' => 622,
                            'width' => 428,
                            'height' => 286,
                            'rotation' => 0,
                        ],
                    ],
                ],
            ],
            [
                'creator_email' => 'creator@seframe.id',
                'title' => 'dkfmdsks',
                'slug' => 'dkfmdsks-uv52hq',
                'description' => 'fsdlflf',
                'aspect_ratio' => '2:3',
                'overlay_path' => 'frames/725075e9-ef42-4d41-b60e-7c59e6ef4c8c.png',
                'preview_path' => 'frames/725075e9-ef42-4d41-b60e-7c59e6ef4c8c.png',
                'slot_count' => 3,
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
                            'label' => 'Slot 1 (Atas)',
                            'x' => 70,
                            'y' => 90,
                            'width' => 324,
                            'height' => 246,
                            'rotation' => 0,
                        ],
                        [
                            'id' => 2,
                            'order' => 2,
                            'label' => 'Slot 2 (Tengah)',
                            'x' => 162,
                            'y' => 400,
                            'width' => 512,
                            'height' => 242,
                            'rotation' => 0,
                        ],
                        [
                            'id' => 3,
                            'order' => 3,
                            'label' => 'Slot 3 (Bawah)',
                            'x' => 156,
                            'y' => 740,
                            'width' => 480,
                            'height' => 320,
                            'rotation' => 0,
                        ],
                    ],
                    'layer_mode' => 'photo_on_top',
                ],
            ],
        ];

        foreach ($frames as $frameData) {
            $creator = User::where('email', $frameData['creator_email'])->first() ?? $defaultCreator;

            $slug = $frameData['slug'];
            unset($frameData['creator_email']);
            $frameData['creator_id'] = $creator->id;
            $frameData['updated_by'] = $creator->id;

            Frame::updateOrCreate(
                ['slug' => $slug],
                $frameData
            );
        }
    }
}
