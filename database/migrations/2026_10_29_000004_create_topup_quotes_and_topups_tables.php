<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('rate_id')->constrained('token_rates')->restrictOnDelete();
            $table->unsignedBigInteger('amount_idr');
            $table->unsignedBigInteger('base_tokens');
            $table->unsignedBigInteger('bonus_tokens')->default(0);
            $table->unsignedBigInteger('rounding_remainder_idr')->default(0);
            $table->foreignId('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('topups', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('quote_id')->unique()->constrained('topup_quotes')->restrictOnDelete();
            $table->string('idempotency_key', 100);
            $table->unsignedBigInteger('amount'); // IDR
            $table->foreignId('rate_id')->constrained('token_rates')->restrictOnDelete();
            $table->unsignedBigInteger('rate_token_units');
            $table->unsignedBigInteger('rate_idr_units');
            $table->unsignedBigInteger('base_tokens');
            $table->unsignedBigInteger('bonus_tokens')->default(0);
            $table->unsignedBigInteger('total_tokens');
            $table->unsignedBigInteger('rounding_remainder_idr')->default(0);
            $table->foreignId('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            $table->json('pricing_snapshot');
            $table->string('status', 20)->default('CREATED'); // CREATED|PENDING|CREDITED|FAILED|EXPIRED|CANCELLED|REVIEW
            $table->string('snap_token')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('credited_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topups');
        Schema::dropIfExists('topup_quotes');
    }
};
