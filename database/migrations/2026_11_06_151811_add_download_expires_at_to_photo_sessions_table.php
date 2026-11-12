<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas waktu unduh (2 menit) setelah pembayaran selesai sebelum ruang live ditutup otomatis.
     */
    public function up(): void
    {
        Schema::table('photo_sessions', function (Blueprint $table) {
            $table->timestamp('download_expires_at')->nullable()->after('payment_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('photo_sessions', function (Blueprint $table) {
            $table->dropColumn('download_expires_at');
        });
    }
};
