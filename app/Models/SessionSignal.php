<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class SessionSignal extends Model
{
    protected $fillable = [
        'photo_session_id',
        'from_peer',
        'to_peer',
        'type',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (SessionSignal $signal) {
            Cache::put(
                "rtc_signal_max:{$signal->photo_session_id}:{$signal->to_peer}",
                (int) $signal->id,
                now()->addMinutes(10)
            );
        });
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(PhotoSession::class, 'photo_session_id');
    }
}
