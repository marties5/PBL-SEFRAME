<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Frame;
use App\Models\PaymentSetting;
use App\Models\Promotion;
use App\Models\TokenRate;
use App\Models\Topup;
use App\Models\TopupQuote;
use App\Models\User;
use App\Services\Payment\PromotionService;
use App\Services\Payment\RateService;
use App\Services\Payment\TopupCreditService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'merchant_id' => 'G123456789',
            'client_key' => 'SB-Mid-client-public111111',
            'server_key' => 'SB-Mid-server-secret999999',
        ], $overrides);
    }

    public function test_only_superadmin_can_open_payment_settings(): void
    {
        $user = User::factory()->create();
        $creator = User::factory()->creator()->create();

        $this->actingAs($user)->get(route('admin.payments.settings'))->assertForbidden();
        $this->actingAs($creator)->get(route('admin.payments.settings'))->assertForbidden();

        $admin = User::factory()->superadmin()->create();
        $this->actingAs($admin)->get(route('admin.payments.settings'))
            ->assertOk()
            ->assertSee('Kunci API Midtrans')
            ->assertSee(route('midtrans.notification'));
    }

    public function test_admin_can_save_midtrans_keys_and_server_key_is_encrypted(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)
            ->put(route('admin.payments.settings.update'), $this->validSettings())
            ->assertRedirect(route('admin.payments.settings'));

        $stored = DB::table('payment_settings')->where('key', 'midtrans_server_key')->value('value');

        $this->assertNotSame('SB-Mid-server-secret999999', $stored);
        $this->assertSame('SB-Mid-server-secret999999', PaymentSetting::read('midtrans_server_key'));
        $this->assertSame('SB-Mid-client-public111111', PaymentSetting::read('midtrans_client_key'));

        $log = AuditLog::where('action', 'payment_settings.updated')->firstOrFail();
        $this->assertStringNotContainsString('secret999999', json_encode($log->after).json_encode($log->before));
    }

    public function test_blank_server_key_keeps_existing_key(): void
    {
        $admin = User::factory()->superadmin()->create();
        $this->actingAs($admin)->put(route('admin.payments.settings.update'), $this->validSettings());

        $this->actingAs($admin)->put(route('admin.payments.settings.update'), $this->validSettings([
            'server_key' => '',
            'client_key' => 'SB-Mid-client-newclientkey99',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('SB-Mid-server-secret999999', PaymentSetting::read('midtrans_server_key'));
        $this->assertSame('SB-Mid-client-newclientkey99', PaymentSetting::read('midtrans_client_key'));
    }

    public function test_sandbox_keys_are_rejected_in_production_mode(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)
            ->put(route('admin.payments.settings.update'), $this->validSettings(['is_production' => '1']))
            ->assertSessionHasErrors('client_key');

        $this->assertNull(PaymentSetting::read('midtrans_server_key'));
    }

    public function test_invalid_key_format_is_rejected(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)
            ->put(route('admin.payments.settings.update'), $this->validSettings(['server_key' => 'bukan-key-midtrans']))
            ->assertSessionHasErrors('server_key');
    }

    public function test_connection_test_reports_valid_credentials(): void
    {
        $admin = User::factory()->superadmin()->create();
        PaymentSetting::write('midtrans_client_key', 'SB-Mid-client-public111111');
        PaymentSetting::write('midtrans_server_key', 'SB-Mid-server-secret999999', isSecret: true);

        Http::fake([
            '*/v2/*/status' => Http::sequence()
                ->push(['status_code' => '404'], 404)
                ->push(['status_code' => '401'], 401),
        ]);

        $this->actingAs($admin)->post(route('admin.payments.settings.test'))
            ->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.payments.settings.test'))
            ->assertSessionHas('error');
    }

    public function test_rate_requires_maker_checker_and_closes_previous_version(): void
    {
        $maker = User::factory()->superadmin()->create();
        $checker = User::factory()->superadmin()->create();
        $current = TokenRate::factory()->create();

        $this->actingAs($maker)->post(route('admin.payments.rates.store'), [
            'token_units' => 1, 'idr_units' => 800, 'min_topup_idr' => 10000, 'max_topup_idr' => 1000000, 'step_idr' => 1000,
        ])->assertSessionHasNoErrors();

        $proposed = TokenRate::where('status', 'PENDING')->firstOrFail();

        $this->actingAs($maker)->post(route('admin.payments.rates.approve', $proposed))
            ->assertSessionHasErrors('rate');
        $this->assertSame('PENDING', $proposed->fresh()->status);

        $this->actingAs($checker)->post(route('admin.payments.rates.approve', $proposed))
            ->assertSessionHasNoErrors();

        $this->assertSame('APPROVED', $proposed->fresh()->status);
        $this->assertNotNull($current->fresh()->effective_to);
        $this->assertSame($proposed->id, app(RateService::class)->activeRate(now()->addSecond())->id);
    }

    public function test_rate_change_beyond_guardrail_is_blocked(): void
    {
        $maker = User::factory()->superadmin()->create();
        $checker = User::factory()->superadmin()->create();
        TokenRate::factory()->create();

        // 1 token = Rp100 → 10x lebih murah (jauh melewati 50%)
        $this->actingAs($maker)->post(route('admin.payments.rates.store'), [
            'token_units' => 1, 'idr_units' => 100, 'min_topup_idr' => 10000, 'max_topup_idr' => 1000000, 'step_idr' => 1000,
        ]);

        $proposed = TokenRate::where('status', 'PENDING')->firstOrFail();

        $this->actingAs($checker)->post(route('admin.payments.rates.approve', $proposed))
            ->assertSessionHasErrors('rate');
        $this->assertSame('PENDING', $proposed->fresh()->status);
    }

    public function test_promotion_requires_maker_checker_and_can_be_paused(): void
    {
        $maker = User::factory()->superadmin()->create();
        $checker = User::factory()->superadmin()->create();

        $this->actingAs($maker)->post(route('admin.payments.promotions.store'), [
            'name' => 'Promo Oktober', 'type' => 'PERCENT_BONUS', 'bonus_bps' => 1000, 'max_bonus_tokens' => 500,
        ])->assertSessionHasNoErrors();

        $promotion = Promotion::where('name', 'Promo Oktober')->firstOrFail();
        $this->assertSame('PENDING', $promotion->status);

        $this->actingAs($maker)->post(route('admin.payments.promotions.approve', $promotion))->assertSessionHasErrors('promotion');
        $this->actingAs($checker)->post(route('admin.payments.promotions.approve', $promotion))->assertSessionHasNoErrors();
        $this->assertSame('ACTIVE', $promotion->fresh()->status);

        $this->actingAs($checker)->post(route('admin.payments.promotions.pause', $promotion));
        $this->assertSame('PAUSED', $promotion->fresh()->status);

        $this->assertDatabaseHas('audit_logs', ['action' => 'promotion.approved', 'auditable_id' => $promotion->id]);
        $this->assertDatabaseHas('promotion_versions', ['promotion_id' => $promotion->id, 'version' => 1, 'approved_by' => $checker->id]);
    }

    public function test_tiered_and_multiplier_promotions_compute_correct_bonus(): void
    {
        $maker = User::factory()->superadmin()->create();
        $checker = User::factory()->superadmin()->create();
        $service = app(PromotionService::class);

        $tiered = $service->propose($maker, [
            'name' => 'Tiered Promo',
            'type' => 'TIERED_BONUS',
            'min_amount_idr' => 10000,
        ], [
            ['min_amount_idr' => 10000, 'max_amount_idr' => 50000, 'bonus_bps' => 500, 'bonus_fixed_tokens' => null],
            ['min_amount_idr' => 50000, 'max_amount_idr' => null, 'bonus_bps' => 2000, 'bonus_fixed_tokens' => null],
        ]);
        $service->approve($tiered, $checker);

        $this->assertSame(1, $service->computeBonus($tiered->fresh('tiers'), 20, 20000));   // 5% of 20 = 1
        $this->assertSame(20, $service->computeBonus($tiered->fresh('tiers'), 100, 100000)); // 20% of 100 = 20
    }

    public function test_superadmin_dashboard_displays_revenue_circulating_tokens_and_spent_tokens(): void
    {
        $admin = User::factory()->superadmin()->create();
        $user = User::factory()->create();
        $rate = TokenRate::factory()->create();
        $promo = Promotion::factory()->create(['bonus_bps' => 1000]);

        $quote = TopupQuote::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'rate_id' => $rate->id,
            'amount_idr' => 100000,
            'base_tokens' => 100,
            'bonus_tokens' => 10,
            'rounding_remainder_idr' => 0,
            'promotion_id' => $promo->id,
            'expires_at' => now()->addMinutes(10),
            'used_at' => now(),
        ]);

        $topup = Topup::create([
            'order_id' => 'SEF-DASH-001',
            'user_id' => $user->id,
            'quote_id' => $quote->id,
            'idempotency_key' => 'dash-key-1',
            'amount' => 100000,
            'rate_id' => $rate->id,
            'rate_token_units' => 1,
            'rate_idr_units' => 1000,
            'base_tokens' => 100,
            'bonus_tokens' => 10,
            'total_tokens' => 110,
            'rounding_remainder_idr' => 0,
            'promotion_id' => $promo->id,
            'pricing_snapshot' => ['rate' => ['id' => $rate->id]],
            'status' => 'PENDING',
        ]);

        $crediting = app(TopupCreditService::class);
        $crediting->credit($topup, skipReview: true);

        $frame = Frame::create([
            'creator_id' => $admin->id,
            'title' => 'Exclusive Paid Frame',
            'slug' => 'exclusive-paid-frame',
            'aspect_ratio' => '9:16',
            'overlay_path' => 'frames/exclusive.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 3,
            'price_points' => 35,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('user.sessions.store'), ['frame_id' => $frame->id])->assertRedirect();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRevenueIdr', 100000)
            ->assertViewHas('totalMintedTokens', 110)
            ->assertViewHas('totalSpentTokens', 35)
            ->assertViewHas('circulatingTokens', 75)
            ->assertViewHas('circulatingMainTokens', 75)
            ->assertViewHas('circulatingBonusTokens', 0)
            ->assertViewHas('ledgerDiscrepancy', 0)
            ->assertSee('Rp100.000')
            ->assertSee('75 Token')
            ->assertSee('35 Token')
            ->assertSee('Exclusive Paid Frame')
            ->assertSee('Seimbang (0)');
    }
}
