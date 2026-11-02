<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->json('schedule')->nullable()->after('ends_at');
            $table->json('eligibility')->nullable()->after('first_topup_only');
            $table->boolean('stackable')->default(false)->after('priority');
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->boolean('promo_suspended')->default(false)->after('is_frozen');
        });

        // Section 6.4: saat chargeback/clawback, saldo boleh negatif dan akun di-freeze.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE wallets DROP CONSTRAINT IF EXISTS wallets_token_balance_non_negative');
        }

        Schema::create('promotion_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->unsignedBigInteger('min_amount_idr');
            $table->unsignedBigInteger('max_amount_idr')->nullable();
            $table->unsignedBigInteger('bonus_bps')->nullable();
            $table->unsignedBigInteger('bonus_fixed_tokens')->nullable();
            $table->timestamps();

            $table->index(['promotion_id', 'min_amount_idr']);
        });

        Schema::create('promotion_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['promotion_id', 'version']);
        });

        Schema::create('token_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('topup_id')->nullable()->constrained('topups')->nullOnDelete();
            $table->string('token_source', 5); // MAIN|BONUS
            $table->unsignedBigInteger('initial_tokens');
            $table->unsignedBigInteger('remaining_tokens');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'token_source', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_lots');
        Schema::dropIfExists('promotion_versions');
        Schema::dropIfExists('promotion_tiers');

        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn('promo_suspended');
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn(['schedule', 'eligibility', 'stackable']);
        });
    }
};
