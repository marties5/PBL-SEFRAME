<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20); // PERCENT_BONUS|FIXED_BONUS
            $table->unsignedInteger('bonus_bps')->nullable(); // 1000 = 10%
            $table->unsignedBigInteger('bonus_fixed_tokens')->nullable();
            $table->unsignedBigInteger('max_bonus_tokens')->nullable();
            $table->unsignedBigInteger('min_amount_idr')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('quota_total')->nullable();
            $table->unsignedBigInteger('quota_used')->default(0);
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->unsignedBigInteger('budget_tokens')->nullable();
            $table->unsignedBigInteger('budget_used')->default(0);
            $table->boolean('first_topup_only')->default(false);
            $table->unsignedInteger('priority')->default(100);
            $table->string('status', 20)->default('PENDING'); // DRAFT|PENDING|ACTIVE|PAUSED|ENDED
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE promotions ADD CONSTRAINT promotions_maker_checker CHECK (approved_by IS NULL OR created_by IS NULL OR approved_by <> created_by)');
            DB::statement('ALTER TABLE promotions ADD CONSTRAINT promotions_quota_cap CHECK (quota_total IS NULL OR quota_used <= quota_total)');
            DB::statement('ALTER TABLE promotions ADD CONSTRAINT promotions_budget_cap CHECK (budget_tokens IS NULL OR budget_used <= budget_tokens)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
