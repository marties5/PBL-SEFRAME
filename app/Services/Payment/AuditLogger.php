<?php

namespace App\Services\Payment;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    /**
     * Daftar kunci sensitif yang tidak boleh pernah tersimpan ke audit log maupun file log.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'server_key',
        'midtrans_server_key',
        'secret',
        'token',
        'snap_token',
    ];

    /**
     * Catat aksi pengguna/admin ke tabel audit_logs sekaligus channel log Laravel (laravel.log / stderr).
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(?User $actor, string $action, ?Model $subject = null, ?array $before = null, ?array $after = null): AuditLog
    {
        $cleanBefore = $this->sanitize($before);
        $cleanAfter = $this->sanitize($after);
        $ip = request()?->ip();

        $record = AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id' => $subject?->getKey(),
            'before' => $cleanBefore,
            'after' => $cleanAfter,
            'ip_address' => $ip,
        ]);

        $context = array_filter([
            'audit_id' => $record->id,
            'actor_id' => $actor?->id,
            'actor_email' => $actor?->email,
            'actor_role' => $actor?->role?->slug,
            'subject' => $subject ? class_basename($subject::class).'#'.$subject->getKey() : null,
            'ip' => $ip,
            'before' => $cleanBefore,
            'after' => $cleanAfter,
        ], static fn ($value) => $value !== null);

        if ($this->isWarningAction($action)) {
            Log::warning("[AUDIT] {$action}", $context);
        } else {
            Log::info("[AUDIT] {$action}", $context);
        }

        return $record;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>|null
     */
    private function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $cleaned = [];
        foreach ($payload as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $cleaned[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $cleaned;
    }

    private function isWarningAction(string $action): bool
    {
        foreach (['failed', 'blocked', 'fraud', 'clawed_back', 'rejected', 'revoked', 'kicked'] as $keyword) {
            if (str_contains($action, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
