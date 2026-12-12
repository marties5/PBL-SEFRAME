<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creator_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_code', 32)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->unsignedBigInteger('tokens_requested');
            $table->foreignId('rate_id')->nullable()->constrained('token_rates')->nullOnDelete();
            $table->unsignedBigInteger('rate_token_units');
            $table->unsignedBigInteger('rate_idr_units');
            $table->unsignedBigInteger('amount_idr');
            $table->string('bank_name', 60);
            $table->string('account_number', 50);
            $table->string('account_number_normalized', 50)->index();
            $table->string('account_holder_name', 120);
            $table->string('creator_note', 255)->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->json('risk_flags')->nullable();
            $table->unsignedSmallInteger('risk_score')->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transferred_at')->nullable();
            $table->string('transfer_proof_path', 255)->nullable();
            $table->string('transfer_reference', 120)->nullable();
            $table->string('admin_note', 255)->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE creator_payouts ADD CONSTRAINT creator_payouts_positive_tokens CHECK (tokens_requested > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_payouts');
    }
};
