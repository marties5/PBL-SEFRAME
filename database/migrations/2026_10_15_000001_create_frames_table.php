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
        Schema::create('frames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->string('aspect_ratio', 20)->default('2:3'); // '1:3' (Strip), '2:3' (4R), '1:1' (Square)
            $table->string('overlay_path');                     // File PNG transparan
            $table->string('preview_path')->nullable();         // Preview thumbnail
            $table->json('layout_config');                      // Koordinat slot [x, y, width, height]
            $table->unsignedInteger('slot_count')->default(2);  // Jumlah foto dalam frame
            $table->unsignedInteger('price_points')->default(0); // 0 = gratis
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['creator_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('frames');
    }
};
