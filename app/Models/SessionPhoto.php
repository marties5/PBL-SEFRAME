<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SessionPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'photo_session_id',
        'user_id',
        'file_path',
        'slot_number',
        'take_number',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'take_number' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (SessionPhoto $photo) {
            if (! $photo->file_path) {
                return;
            }

            $disk = (string) config('filesystems.sessions_disk', 'public');

            try {
                if (Storage::disk($disk)->exists($photo->file_path)) {
                    Storage::disk($disk)->delete($photo->file_path);
                }
            } catch (\Throwable) {
                // Jangan biarkan kegagalan filesystem menghentikan pembersihan data di database
            }

            try {
                if ($disk !== 'public' && Storage::disk('public')->exists($photo->file_path)) {
                    Storage::disk('public')->delete($photo->file_path);
                }
            } catch (\Throwable) {
                // Abaikan jika berkas lokal tidak ada
            }
        });
    }

    /**
     * URL publik untuk berkas foto sesi (mendukung S3 bucket maupun storage lokal, dengan fallback ke foto default).
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (empty($this->file_path)) {
                    return asset('images/default-photo.jpg');
                }

                if (Str::startsWith($this->file_path, ['http://', 'https://'])) {
                    return $this->file_path;
                }

                $path = ltrim((string) $this->file_path, '/');
                $disk = (string) config('filesystems.sessions_disk', 'public');

                if ($disk !== 'public') {
                    $hasCredentials = (bool) (config('filesystems.disks.'.$disk.'.key') && config('filesystems.disks.'.$disk.'.secret'));

                    if (! $hasCredentials) {
                        try {
                            if (Storage::disk('public')->exists($path)) {
                                return asset('storage/'.$path);
                            }
                        } catch (\Throwable) {
                        }

                        return asset('images/default-photo.jpg');
                    }

                    return Storage::disk($disk)->url($path);
                }

                try {
                    if (Storage::disk('public')->exists($path)) {
                        return asset('storage/'.$path);
                    }
                } catch (\Throwable) {
                }

                return asset('images/default-photo.jpg');
            }
        );
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(PhotoSession::class, 'photo_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
