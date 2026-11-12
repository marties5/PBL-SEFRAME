<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_rates', function (Blueprint $table) {
            $table->id();
            $table->string('currency', 3)->default('IDR');
            $table->unsignedBigInteger('token_units');
            $table->unsignedBigInteger('idr_units');
            $table->unsignedBigInteger('min_topup_idr');
            $table->unsignedBigInteger('max_topup_idr');
            $table->unsignedBigInteger('step_idr')->default(1);
            $table->string('status', 20)->default('PENDING'); // DRAFT|PENDING|APPROVED|REJECTED
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['currency', 'status', 'effective_from']);
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->bigInteger('token_balance')->default(0);
            $table->boolean('is_frozen')->default(false);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE token_rates ADD CONSTRAINT token_rates_maker_checker CHECK (approved_by IS NULL OR created_by IS NULL OR approved_by <> created_by)');
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT wallets_token_balance_non_negative CHECK (token_balance >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('token_rates');
    }
};
