<?php

namespace Tests\Feature;

use App\Enums\TopupStatus;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PaymentSetting;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\TokenRate;
use App\Models\Topup;
use App\Models\TopupQuote;
use App\Models\User;
use App\Services\Payment\PromotionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LogicException;
use Tests\TestCase;

class TopupPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-testkey1234567890';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        PaymentSetting::write('midtrans_client_key', 'SB-Mid-client-testkey123');
        PaymentSetting::write('midtrans_server_key', self::SERVER_KEY, isSecret: true);
        PaymentSetting::write('midtrans_is_production', '0');

        TokenRate::factory()->create();
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function fakeMidtrans(string $transactionStatus = 'settlement', ?string $grossOverride = null): void
    {
        Http::fake([
            '*/snap/v1/transactions' => Http::response(['token' => 'snap-token-123', 'redirect_url' => 'https://snap.test']),
            '*/v2/*/status' => function (Request $request) use ($transactionStatus, $grossOverride) {
                preg_match('#/v2/([^/]+)/status#', $request->url(), $match);
                $topup = Topup::where('order_id', $match[1])->first();

                if (! $topup) {
                    return Http::response(['status_code' => '404'], 404);
                }

                return Http::response([
                    'order_id' => $topup->order_id,
                    'gross_amount' => $grossOverride ?? number_format($topup->amount, 2, '.', ''),
                    'transaction_status' => $transactionStatus,
                    'fraud_status' => 'accept',
                    'payment_type' => 'bank_transfer',
                    'transaction_id' => 'trx-'.$topup->id,
                ]);
            },
        ]);
    }

    private function quoteFor(User $user, int $amount): array
    {
        return $this->actingAs($user)->postJson(route('topup.quote'), ['amount' => $amount])->json();
    }

    private function order(User $user, string $quoteId, string $key = 'key-1')
    {
        return $this->actingAs($user)->postJson(route('topup.store'), ['quote_id' => $quoteId], ['Idempotency-Key' => $key]);
    }

    /**
     * @return array<string, mixed>
     */
    private function webhookPayload(Topup $topup, string $status = 'settlement'): array
    {
        $gross = number_format($topup->amount, 2, '.', '');

        return [
            'order_id' => $topup->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => $status,
            'signature_key' => hash('sha512', $topup->order_id.'200'.$gross.self::SERVER_KEY),
        ];
    }

    public function test_quote_applies_percent_bonus_vector_2(): void
    {
        $user = User::factory()->create();
        Promotion::factory()->create();

        $quote = $this->quoteFor($user, 100000);

        $this->assertSame(100, $quote['base_tokens']);
        $this->assertSame(10, $quote['bonus_tokens']);
        $this->assertSame(110, $quote['total_tokens']);
    }

    public function test_quote_rejects_amount_not_multiple_of_step_vector_7(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('topup.quote'), ['amount' => 15500])
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_best_non_stackable_promo_is_chosen_vector_8(): void
    {
        $user = User::factory()->create();
        Promotion::factory()->fixed(10)->create(['name' => 'Kecil']);
        Promotion::factory()->fixed(15)->create(['name' => 'Besar']);

        $quote = $this->quoteFor($user, 100000);

        $this->assertSame(15, $quote['bonus_tokens']);
        $this->assertSame('Besar', $quote['promotion']);
    }

    public function test_promo_quota_is_reserved_atomically_vector_9(): void
    {
        $promotion = Promotion::factory()->create(['quota_total' => 1]);
        $service = app(PromotionService::class);

        $this->assertTrue($service->reserve($promotion, 10, now()));
        $this->assertFalse($service->reserve($promotion->fresh(), 10, now()));
        $this->assertSame(1, $promotion->fresh()->quota_used);
    }

    public function test_second_order_after_quota_exhausted_must_requote(): void
    {
        $promotion = Promotion::factory()->create(['quota_total' => 1]);
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $this->fakeMidtrans();

        $quoteA = $this->quoteFor($userA, 100000);
        $quoteB = $this->quoteFor($userB, 100000);

        $this->order($userA, $quoteA['quote_id'])->assertCreated();
        $this->assertSame(1, $promotion->fresh()->quota_used);

        $this->order($userB, $quoteB['quote_id'], 'key-b')->assertStatus(409);
    }

    public function test_order_uses_amount_from_database_and_snapshots_pricing(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $quote = $this->quoteFor($user, 50000);
        $response = $this->order($user, $quote['quote_id'])->assertCreated();

        $topup = Topup::where('order_id', $response->json('order_id'))->firstOrFail();

        $this->assertSame(TopupStatus::Pending, $topup->status);
        $this->assertSame(50000, $topup->amount);
        $this->assertSame(1, $topup->pricing_snapshot['rate']['token_units']);
        $this->assertSame('snap-token-123', $topup->snap_token);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/snap/v1/transactions')
            && $request['transaction_details']['gross_amount'] === 50000
            && $request['transaction_details']['order_id'] === $topup->order_id);
    }

    public function test_create_order_is_idempotent_and_quote_is_single_use(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $quote = $this->quoteFor($user, 50000);

        $first = $this->order($user, $quote['quote_id'], 'same-key')->assertCreated();
        $second = $this->order($user, $quote['quote_id'], 'same-key')->assertCreated();

        $this->assertSame($first->json('order_id'), $second->json('order_id'));
        $this->assertSame(1, Topup::count());

        $this->order($user, $quote['quote_id'], 'other-key')->assertStatus(409);
    }

    public function test_expired_quote_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $quote = $this->quoteFor($user, 50000);
        TopupQuote::where('uuid', $quote['quote_id'])->update(['expires_at' => now()->subMinute()]);

        $this->order($user, $quote['quote_id'])->assertStatus(409);
    }

    public function test_settlement_webhook_sent_twice_credits_only_once_vector_10(): void
    {
        $user = User::factory()->create();
        Promotion::factory()->create();
        $this->fakeMidtrans();

        $quote = $this->quoteFor($user, 100000);
        $order = $this->order($user, $quote['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $payload = $this->webhookPayload($topup);
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        // Variasi payload (field tambahan) tetap tidak boleh menggandakan saldo
        $this->postJson(route('midtrans.notification'), $payload + ['extra' => 'x'])->assertOk();

        $this->assertSame(110, $user->walletOrCreate()->fresh()->token_balance);
        $this->assertSame(TopupStatus::Credited, $topup->fresh()->status);
        $this->assertSame(110, LedgerEntry::where('topup_id', $topup->id)->where('unit', 'TOKEN')->where('account', 'USER_WALLET')->sum('amount'));
        $this->assertSame('REDEEMED', $topup->promotion()->first() ? PromotionRedemption::where('topup_id', $topup->id)->value('status') : null);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $order = $this->order($user, $this->quoteFor($user, 50000)['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $payload = $this->webhookPayload($topup);
        $payload['signature_key'] = 'forged';

        $this->postJson(route('midtrans.notification'), $payload)->assertForbidden();
        $this->assertSame(0, $user->walletOrCreate()->fresh()->token_balance);
    }

    public function test_gross_amount_mismatch_at_status_api_is_not_credited(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans('settlement', '10000.00');

        $order = $this->order($user, $this->quoteFor($user, 50000)['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $this->postJson(route('midtrans.notification'), $this->webhookPayload($topup))->assertOk();

        $this->assertSame(0, $user->walletOrCreate()->fresh()->token_balance);
        $this->assertSame(TopupStatus::Pending, $topup->fresh()->status);
    }

    public function test_expired_order_releases_promo_reservation_only_once(): void
    {
        $user = User::factory()->create();
        $promotion = Promotion::factory()->create(['quota_total' => 5, 'budget_tokens' => 1000]);
        $this->fakeMidtrans('expire');

        $order = $this->order($user, $this->quoteFor($user, 100000)['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $this->assertSame(1, $promotion->fresh()->quota_used);
        $this->assertSame(10, $promotion->fresh()->budget_used);

        $this->postJson(route('midtrans.notification'), $this->webhookPayload($topup, 'expire'))->assertOk();
        $this->postJson(route('midtrans.notification'), $this->webhookPayload($topup, 'expire') + ['again' => 1])->assertOk();

        $this->assertSame(TopupStatus::Expired, $topup->fresh()->status);
        $this->assertSame(0, $promotion->fresh()->quota_used);
        $this->assertSame(0, $promotion->fresh()->budget_used);
    }

    public function test_sync_endpoint_credits_after_verified_status_api(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $order = $this->order($user, $this->quoteFor($user, 25000)['quote_id'])->assertCreated();

        $this->actingAs($user)->postJson(route('topup.sync', $order->json('order_id')))
            ->assertOk()
            ->assertJsonPath('status', 'CREDITED')
            ->assertJsonPath('balance', 25);
    }

    public function test_large_topup_goes_to_review_until_admin_approves(): void
    {
        config(['payments.review_threshold_idr' => 100000]);

        $user = User::factory()->create();
        $admin = User::factory()->superadmin()->create();
        $this->fakeMidtrans();

        $order = $this->order($user, $this->quoteFor($user, 100000)['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $this->postJson(route('midtrans.notification'), $this->webhookPayload($topup))->assertOk();

        $this->assertSame(TopupStatus::Review, $topup->fresh()->status);
        $this->assertSame(0, $user->walletOrCreate()->fresh()->token_balance);

        $this->actingAs($admin)->post(route('admin.payments.topups.approve-review', $topup))->assertRedirect();

        $this->assertSame(TopupStatus::Credited, $topup->fresh()->status);
        $this->assertSame(100, $user->walletOrCreate()->fresh()->token_balance);
    }

    public function test_large_topup_in_review_can_be_rejected_by_admin_releasing_promo_and_logging_audit(): void
    {
        config(['payments.review_threshold_idr' => 100000]);

        $user = User::factory()->create();
        $admin = User::factory()->superadmin()->create();
        $promotion = Promotion::factory()->create(['bonus_bps' => 1000, 'quota_total' => 3, 'budget_tokens' => 500]);
        $this->fakeMidtrans();

        $order = $this->order($user, $this->quoteFor($user, 100000)['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $this->postJson(route('midtrans.notification'), $this->webhookPayload($topup))->assertOk();
        $this->assertSame(TopupStatus::Review, $topup->fresh()->status);
        $this->assertSame(1, $promotion->fresh()->quota_used);
        $this->assertSame(10, $promotion->fresh()->budget_used);

        // Penolakan tanpa alasan wajib gagal validasi
        $this->actingAs($admin)->post(route('admin.payments.topups.reject-review', $topup), [
            'reason' => '',
        ])->assertSessionHasErrors('reason');
        $this->assertSame(TopupStatus::Review, $topup->fresh()->status);

        // Penolakan dengan alasan valid berhasil
        $this->actingAs($admin)->post(route('admin.payments.topups.reject-review', $topup), [
            'reason' => 'Indikasi transaksi mencurigakan',
            'freeze_wallet' => '1',
        ])->assertRedirect();

        $freshTopup = $topup->fresh();
        $this->assertSame(TopupStatus::Cancelled, $freshTopup->status);
        $this->assertTrue($freshTopup->isRejectedByAdmin());
        $this->assertSame('Indikasi transaksi mencurigakan', $freshTopup->rejection_reason);
        $this->assertSame($admin->id, $freshTopup->reviewed_by);
        $this->assertNotNull($freshTopup->reviewed_at);
        $this->assertSame(0, $user->walletOrCreate()->fresh()->token_balance);
        $this->assertTrue($user->walletOrCreate()->fresh()->is_frozen);
        $this->assertTrue($user->walletOrCreate()->fresh()->promo_suspended);
        $this->assertSame(0, $promotion->fresh()->quota_used);
        $this->assertSame(0, $promotion->fresh()->budget_used);
        $this->assertDatabaseHas('promotion_redemptions', ['topup_id' => $topup->id, 'status' => 'RELEASED']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'topup.review_rejected', 'auditable_id' => $topup->id]);

        // User melihat informasi penolakan & cara pengembalian dana di halaman /topup dan /topup/{order}/sync
        $this->actingAs($user)->get(route('topup.index'))
            ->assertOk()
            ->assertSee('Terdapat Transaksi Top-Up yang Ditolak Saat Peninjauan Admin')
            ->assertSee('Indikasi transaksi mencurigakan')
            ->assertSee('Lihat Cara Pengembalian Dana');

        $this->actingAs($user)->postJson(route('topup.sync', $freshTopup->order_id))
            ->assertOk()
            ->assertJsonPath('is_rejected_by_admin', true)
            ->assertJsonPath('rejection_reason', 'Indikasi transaksi mencurigakan');

        $this->artisan('payments:verify-invariants')->assertExitCode(0);
    }

    public function test_ledger_is_append_only(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $order = $this->order($user, $this->quoteFor($user, 25000)['quote_id'])->assertCreated();
        $this->actingAs($user)->postJson(route('topup.sync', $order->json('order_id')))->assertOk();

        $entry = LedgerEntry::firstOrFail();

        $this->expectException(LogicException::class);
        $entry->update(['amount' => 1]);
    }

    public function test_order_is_blocked_when_midtrans_is_not_configured(): void
    {
        PaymentSetting::query()->delete();
        config(['payments.midtrans.server_key' => null, 'payments.midtrans.client_key' => null]);

        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('topup.quote'), ['amount' => 50000])->assertStatus(503);
    }

    public function test_topup_page_is_available_to_logged_in_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('topup.index'))
            ->assertOk()
            ->assertSee('Top Up Token')
            ->assertSee('1 token = Rp1.000');
    }

    public function test_clawback_deducts_tokens_allows_negative_balance_freezes_wallet_and_suspends_promo(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->superadmin()->create();
        $promotion = Promotion::factory()->create(['bonus_bps' => 1000, 'quota_total' => 5, 'budget_tokens' => 500]);
        $this->fakeMidtrans();

        $order = $this->order($user, $this->quoteFor($user, 100000)['quote_id'])->assertCreated();
        $topup = Topup::where('order_id', $order->json('order_id'))->firstOrFail();

        $this->postJson(route('midtrans.notification'), $this->webhookPayload($topup))->assertOk();
        $this->assertSame(110, $user->walletOrCreate()->fresh()->token_balance);

        // User spends 30 tokens on a paid frame session before chargeback arrives
        $frame = Frame::create([
            'creator_id' => $admin->id,
            'title' => 'Premium Frame',
            'slug' => 'premium-frame',
            'aspect_ratio' => '9:16',
            'overlay_path' => 'frames/premium.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 3,
            'price_points' => 30,
            'is_active' => true,
        ]);
        $this->actingAs($user)->post(route('user.sessions.store'), ['frame_id' => $frame->id])->assertRedirect();
        $this->assertSame(80, $user->walletOrCreate()->fresh()->token_balance);

        // Admin executes clawback (or chargeback arrives): 80 - 110 = -30 (negative balance allowed, frozen & promo suspended)
        $this->actingAs($admin)->post(route('admin.payments.topups.clawback', $topup))->assertRedirect();

        $wallet = $user->walletOrCreate()->fresh();
        $this->assertSame(-30, $wallet->token_balance);
        $this->assertTrue($wallet->is_frozen);
        $this->assertTrue($wallet->promo_suspended);
        $this->assertSame(TopupStatus::ClawedBack, $topup->fresh()->status);
        $this->assertSame(0, $promotion->fresh()->quota_used);
        $this->assertSame(0, $promotion->fresh()->budget_used);

        // Invariant check still passes after spend + clawback!
        $this->artisan('payments:verify-invariants')->assertExitCode(0);
    }

    public function test_v1_topup_api_aliases_work_identically(): void
    {
        $user = User::factory()->create();
        $this->fakeMidtrans();

        $quote = $this->actingAs($user)
            ->postJson('/v1/topup/quote', ['amount' => 50000])
            ->assertOk()
            ->json();

        $this->actingAs($user)
            ->withHeaders(['Idempotency-Key' => 'v1-alias-key'])
            ->postJson('/v1/topup', ['quote_id' => $quote['quote_id']])
            ->assertCreated()
            ->assertJsonPath('total_tokens', 50);
    }
}
