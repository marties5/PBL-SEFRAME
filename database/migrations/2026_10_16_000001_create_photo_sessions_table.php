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
        Schema::create('photo_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('frame_id')->nullable()->constrained('frames')->nullOnDelete();
            $table->string('title');
            $table->string('session_code', 16)->unique()->index();
            $table->string('status', 32)->default('ready')->index(); // waiting, ready, in_progress, completed, terminated
            $table->string('host_city')->default('Malang');
            $table->string('partner_name')->nullable()->default('Elmira (Partner)');
            $table->string('partner_city')->nullable()->default('Bandung');
            $table->unsignedSmallInteger('take_limit')->default(10);
            $table->unsignedSmallInteger('current_take')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('photo_sessions');
    }
};
