<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas waktu siklus hidup sesi: ruang tunggu (5 menit) dan pembayaran (2 menit).
     */
    public function up(): void
    {
        Schema::table('photo_sessions', function (Blueprint $table) {
            $table->timestamp('waiting_expires_at')->nullable()->after('expires_at');
            $table->timestamp('payment_expires_at')->nullable()->after('waiting_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('photo_sessions', function (Blueprint $table) {
            $table->dropColumn(['waiting_expires_at', 'payment_expires_at']);
        });
    }
};
