<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk query yang sering dipakai (katalog frame, dashboard, ledger, audit log, sesi photobooth).
     * PostgreSQL tidak membuat index otomatis pada foreign key, sehingga join/filter per user & frame sebelumnya full scan.
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private array $indexes = [
        'frames' => [
            'frames_is_active_created_at_index' => ['is_active', 'created_at'],
            'frames_updated_by_index' => ['updated_by'],
        ],
        'photo_sessions' => [
            'photo_sessions_host_id_status_index' => ['host_id', 'status'],
            'photo_sessions_frame_id_index' => ['frame_id'],
            'photo_sessions_frame_id_is_paid_index' => ['frame_id', 'is_paid'],
        ],
        'session_photos' => [
            'session_photos_photo_session_id_index' => ['photo_session_id'],
            'session_photos_user_id_index' => ['user_id'],
        ],
        'session_signals' => [
            'session_signals_photo_session_id_created_at_index' => ['photo_session_id', 'created_at'],
        ],
        'audit_logs' => [
            'audit_logs_action_index' => ['action'],
            'audit_logs_created_at_index' => ['created_at'],
            'audit_logs_user_id_index' => ['user_id'],
        ],
        'ledger_entries' => [
            'ledger_entries_token_flow_index' => ['unit', 'account', 'direction', 'created_at'],
            'ledger_entries_journal_ref_index' => ['journal', 'ref_type', 'ref_id'],
            'ledger_entries_ref_index' => ['ref_type', 'ref_id'],
        ],
        'topups' => [
            'topups_status_credited_at_index' => ['status', 'credited_at'],
        ],
        'token_lots' => [
            'token_lots_topup_id_index' => ['topup_id'],
        ],
        'users' => [
            'users_role_id_index' => ['role_id'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($definitions as $name => $columns) {
                if (! Schema::hasColumns($table, $columns) || Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (array_keys($definitions) as $name) {
                if (! Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($name) {
                    $blueprint->dropIndex($name);
                });
            }
        }
    }
};
