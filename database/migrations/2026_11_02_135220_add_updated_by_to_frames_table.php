<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('frames', function (Blueprint $table) {
            $table->foreignId('updated_by')
                ->nullable()
                ->after('creator_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Frame lama dianggap terakhir diubah oleh pembuat pertamanya.
        DB::table('frames')
            ->whereNull('updated_by')
            ->update(['updated_by' => DB::raw('creator_id')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('frames', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};
