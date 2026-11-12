<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('photo_sessions', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->default(240)->after('current_take');
            $table->timestamp('started_at')->nullable()->after('duration_seconds');
            $table->timestamp('ended_at')->nullable()->after('started_at');
            $table->boolean('is_paid')->default(false)->index()->after('ended_at');
            $table->timestamp('paid_at')->nullable()->after('is_paid');
            $table->unsignedInteger('unlock_cost')->default(1)->after('paid_at');
            $table->json('slot_assignments')->nullable()->after('unlock_cost');
            $table->json('room_state')->nullable()->after('slot_assignments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('photo_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'duration_seconds',
                'started_at',
                'ended_at',
                'is_paid',
                'paid_at',
                'unlock_cost',
                'slot_assignments',
                'room_state',
            ]);
        });
    }
};
