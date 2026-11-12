<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->restrictOnDelete();
            $table->foreignId('topup_id')->constrained('topups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('bonus_tokens');
            $table->string('status', 20)->default('RESERVED'); // RESERVED|REDEEMED|RELEASED|CLAWED_BACK
            $table->timestamps();

            $table->unique(['topup_id', 'promotion_id']);
            $table->index(['promotion_id', 'user_id', 'status']);
        });

        // Ledger append-only: tidak ada UPDATE/DELETE (ditegakkan di model LedgerEntry).
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topup_id')->nullable()->constrained('topups')->restrictOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->string('journal', 10); // J1|J2|J3
            $table->string('account', 40);
            $table->string('direction', 6); // DEBIT|CREDIT
            $table->string('unit', 5); // IDR|TOKEN
            $table->unsignedBigInteger('amount');
            $table->string('token_source', 5)->nullable(); // MAIN|BONUS
            $table->foreignId('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            $table->string('ref_type', 20)->default('TOPUP');
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['topup_id', 'journal', 'direction']);
            $table->index(['wallet_id', 'unit']);
        });

        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->index();
            $table->string('payload_hash', 64)->unique();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->string('result')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_notifications');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('promotion_redemptions');
    }
};
