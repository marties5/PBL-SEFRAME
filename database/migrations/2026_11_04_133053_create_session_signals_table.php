<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Antrian pesan signaling WebRTC (offer / answer / ICE) antar peserta satu room.
     */
    public function up(): void
    {
        Schema::create('session_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_session_id')->constrained('photo_sessions')->cascadeOnDelete();
            $table->string('from_peer', 32);
            $table->string('to_peer', 32);
            $table->string('type', 16);
            $table->json('payload');
            $table->timestamps();

            $table->index(['photo_session_id', 'to_peer', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_signals');
    }
};
