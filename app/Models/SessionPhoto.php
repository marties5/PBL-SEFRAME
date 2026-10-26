<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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
            if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
                Storage::disk('public')->delete($photo->file_path);
            }
        });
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
