<?php

namespace Tests\Feature;

use App\Enums\PayoutStatus;
use App\Models\CreatorPayout;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\TokenLot;
use App\Models\TokenRate;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatorPayoutAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        TokenRate::factory()->create([
            'token_units' => 1,
            'idr_units' => 1000,
            'status' => 'APPROVED',
            'effective_from' => now()->subHour(),
        ]);
    }

    private function seedWalletWithLedger(User $user, int $tokens, string $journal = 'J2', string $source = 'MAIN'): Wallet
    {
        $wallet = Wallet::firstOrCreate(['user_id' => $user->id], ['token_balance' => 0]);

        TokenLot::create([
            'wallet_id' => $wallet->id,
            'topup_id' => null,
            'token_source' => $source,
            'initial_tokens' => $tokens,
            'remaining_tokens' => $tokens,
        ]);

        LedgerEntry::create([
            'topup_id' => null,
            'wallet_id' => null,
            'journal' => $journal,
            'account' => 'TOKEN_ISSUANCE',
            'direction' => 'DEBIT',
            'unit' => 'TOKEN',
            'amount' => $tokens,
            'ref_type' => 'TOPUP',
            'ref_id' => 1,
        ]);

        LedgerEntry::create([
            'topup_id' => null,
            'wallet_id' => $wallet->id,
            'journal' => $journal,
            'account' => 'USER_WALLET',
            'direction' => 'CREDIT',
            'unit' => 'TOKEN',
            'amount' => $tokens,
            'token_source' => $source,
            'ref_type' => 'TOPUP',
            'ref_id' => 1,
        ]);

        $wallet->increment('token_balance', $tokens);

        return $wallet->fresh();
    }

    public function test_role_authorization_protects_creator_payout_and_admin_audit_endpoints(): void
    {
        $regularUser = User::factory()->create();
        $creator = User::factory()->creator()->create();
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($regularUser)->get(route('creator.payouts.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.payments.payouts'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.payments.ledger'))->assertForbidden();

        $this->actingAs($creator)->get(route('creator.payouts.index'))->assertOk();
        $this->actingAs($creator)->get(route('admin.payments.payouts'))->assertForbidden();
        $this->actingAs($creator)->get(route('admin.payments.ledger'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.payments.payouts'))->assertOk();
        $this->actingAs($admin)->get(route('admin.payments.ledger'))->assertOk();
    }

    public function test_full_creator_payout_flow_from_royalty_earning_to_approval_auto_deduct_and_proof_upload(): void
    {
        Storage::fake('local');
        config(['filesystems.payouts_disk' => 'local']);

        $user = User::factory()->create();
        $creator = User::factory()->creator()->create();
        $otherCreator = User::factory()->creator()->create();
        $admin = User::factory()->superadmin()->create();

        // 1. User memiliki 50 token, lalu memakai & membayar sesi frame milik Creator seharga 25 token
        $this->seedWalletWithLedger($user, 50);

        $frame = Frame::create([
            'creator_id' => $creator->id,
            'title' => 'Creator Vintage Frame',
            'slug' => 'creator-vintage-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/vintage.png',
            'layout_config' => ['slots' => []],
            'slot_count' => 2,
            'price_points' => 25,
            'is_active' => true,
        ]);

        $session = PhotoSession::create([
            'host_id' => $user->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Vintage',
            'status' => 'awaiting_payment',
            'unlock_cost' => 25,
            'is_paid' => false,
        ]);

        $this->actingAs($user)
            ->postJson(route('user.sessions.pay', $session->uuid))
            ->assertOk()
            ->assertJsonPath('is_paid', true);

        // Saldo User berkurang jadi 25, dan saldo dompet Creator otomatis bertambah 25 dari ROYALTY!
        $this->assertSame(25, $user->walletOrCreate()->fresh()->token_balance);
        $this->assertSame(25, $creator->walletOrCreate()->fresh()->token_balance);

        // 2. Creator mengajukan penukaran 20 token
        $this->actingAs($creator)
            ->post(route('creator.payouts.store'), [
                'tokens_requested' => 20,
                'bank_name' => 'BCA',
                'account_number' => '8810-9920-11',
                'account_holder_name' => $creator->name,
                'creator_note' => 'Pencairan royalti minggu ini',
            ])
            ->assertRedirect(route('creator.payouts.index'))
            ->assertSessionHas('success');

        $payout = CreatorPayout::firstOrFail();
        $this->assertSame(PayoutStatus::Pending, $payout->status);
        $this->assertSame(20, $payout->tokens_requested);
        $this->assertSame(20000, $payout->amount_idr);
        // Sebelum disetujui Admin, saldo dompet Creator masih 25 (tetapi 20 sudah direservasi antrean)
        $this->assertSame(25, $creator->walletOrCreate()->fresh()->token_balance);

        // 3. Anti-Double-Request Fraud: Creator mencoba request 10 token lagi (padahal sisa bebas tinggal 5) -> wajib ditolak!
        $this->actingAs($creator)
            ->post(route('creator.payouts.store'), [
                'tokens_requested' => 10,
                'bank_name' => 'BCA',
                'account_number' => '8810-9920-11',
                'account_holder_name' => $creator->name,
            ])
            ->assertSessionHasErrors('tokens_requested');

        // 4. Admin SEFRAME menyetujui request -> saldo token Creator otomatis dipotong (25 - 20 = 5)
        $this->actingAs($admin)
            ->post(route('admin.payments.payouts.approve', $payout), [
                'admin_note' => 'Disetujui, diteruskan ke transfer manual',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame(PayoutStatus::Approved, $payout->status);
        $this->assertSame($admin->id, $payout->approved_by);
        $this->assertSame(5, $creator->walletOrCreate()->fresh()->token_balance);
        $this->assertDatabaseHas('ledger_entries', [
            'journal' => 'PAYOUT',
            'account' => 'USER_WALLET',
            'direction' => 'DEBIT',
            'amount' => 20,
            'ref_type' => 'CREATOR_PAYOUT',
            'ref_id' => $payout->id,
        ]);

        // 5. Admin melakukan transfer manual, mengubah status transfer, & mengupload bukti transfer
        $proofImage = UploadedFile::fake()->image('bukti-transfer-bca.png', 600, 800);

        $this->actingAs($admin)
            ->post(route('admin.payments.payouts.mark-transferred', $payout), [
                'transfer_proof' => $proofImage,
                'transfer_reference' => 'TRF-BCA-20261124',
                'admin_note' => 'Sudah ditransfer ke rekening BCA',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame(PayoutStatus::Transferred, $payout->status);
        $this->assertSame('TRF-BCA-20261124', $payout->transfer_reference);
        $this->assertTrue($payout->hasProof());
        Storage::disk('local')->assertExists($payout->transfer_proof_path);

        // 6. Creator dapat melihat status Sudah Ditransfer & membuka bukti transfer pada history penukaran
        $this->actingAs($creator)
            ->get(route('creator.payouts.index'))
            ->assertOk()
            ->assertSee($payout->payout_code)
            ->assertSee('Sudah Ditransfer')
            ->assertSee('Lihat Bukti Transfer');

        $this->actingAs($creator)
            ->get(route('creator.payouts.proof', $payout))
            ->assertOk();

        // Tenant isolation: Creator lain tidak boleh melihat bukti transfer milik Creator ini (404)
        $this->actingAs($otherCreator)
            ->get(route('creator.payouts.proof', $payout))
            ->assertNotFound();

        // 7. Pastikan seluruh invarian buku besar 1 aplikasi tetap 100% seimbang (0 selisih)!
        $this->artisan('payments:verify-invariants')->assertExitCode(0);
    }

    public function test_cancelling_approved_payout_before_transfer_refunds_creator_tokens_via_reversal_ledger(): void
    {
        $creator = User::factory()->creator()->create();
        $admin = User::factory()->superadmin()->create();
        $this->seedWalletWithLedger($creator, 30, 'ROYALTY');

        $this->actingAs($creator)->post(route('creator.payouts.store'), [
            'tokens_requested' => 20,
            'bank_name' => 'Mandiri',
            'account_number' => '1440012345678',
            'account_holder_name' => $creator->name,
        ]);

        $payout = CreatorPayout::firstOrFail();

        $this->actingAs($admin)->post(route('admin.payments.payouts.approve', $payout));
        $this->assertSame(10, $creator->walletOrCreate()->fresh()->token_balance);

        // Rekening salah saat akan ditransfer -> Admin membatalkan & memberi alasan
        $this->actingAs($admin)->post(route('admin.payments.payouts.reject', $payout), [
            'reason' => 'Nomor rekening Mandiri tidak terdaftar saat dicek',
        ])->assertRedirect();

        $this->assertSame(PayoutStatus::Rejected, $payout->fresh()->status);
        $this->assertSame(30, $creator->walletOrCreate()->fresh()->token_balance);
        $this->assertDatabaseHas('ledger_entries', [
            'journal' => 'PAYOUT_REV',
            'account' => 'USER_WALLET',
            'direction' => 'CREDIT',
            'amount' => 20,
        ]);

        $this->artisan('payments:verify-invariants')->assertExitCode(0);
    }

    public function test_anti_fraud_flags_shared_bank_account_blocks_tampered_wallet_and_exposes_global_token_audit_log(): void
    {
        $creatorA = User::factory()->creator()->create(['created_at' => now()->subDays(10)]);
        $creatorB = User::factory()->creator()->create(['created_at' => now()->subDays(10)]);
        $tamperedCreator = User::factory()->creator()->create();
        $admin = User::factory()->superadmin()->create();

        $this->seedWalletWithLedger($creatorA, 40, 'ROYALTY');
        $this->seedWalletWithLedger($creatorB, 40, 'ROYALTY');

        // Creator A & Creator B memakai nomor rekening yang sama (dengan format spasi/strip berbeda)
        $this->actingAs($creatorA)->post(route('creator.payouts.store'), [
            'tokens_requested' => 15,
            'bank_name' => 'BCA',
            'account_number' => '7771234567',
            'account_holder_name' => 'Budi Santoso',
        ]);

        $this->actingAs($creatorB)->post(route('creator.payouts.store'), [
            'tokens_requested' => 15,
            'bank_name' => 'BCA',
            'account_number' => '777-123-4567',
            'account_holder_name' => 'Budi Santoso',
        ]);

        $secondPayout = CreatorPayout::where('user_id', $creatorB->id)->firstOrFail();
        $this->assertGreaterThanOrEqual(50, $secondPayout->risk_score);
        $this->assertSame('shared_bank_account', $secondPayout->risk_flags[0]['code'] ?? null);

        // Simulasi manipulasi ilegal saldo langsung di tabel wallets tanpa melewati ledger
        $tamperedWallet = Wallet::create([
            'user_id' => $tamperedCreator->id,
            'token_balance' => 500,
        ]);

        $this->actingAs($tamperedCreator)->post(route('creator.payouts.store'), [
            'tokens_requested' => 50,
            'bank_name' => 'BNI',
            'account_number' => '0987654321',
            'account_holder_name' => $tamperedCreator->name,
        ])->assertSessionHasErrors('tokens_requested');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payout.fraud_blocked_ledger_mismatch',
            'auditable_id' => $tamperedWallet->id,
        ]);

        // Admin mengaudit Log Token Masuk & Keluar 1 Aplikasi (/admin/payments/ledger)
        $this->actingAs($admin)
            ->get(route('admin.payments.ledger'))
            ->assertOk()
            ->assertSee('PERINGATAN ANOMALI BUKU BESAR')
            ->assertSee($tamperedCreator->email)
            ->assertSee('7771234567')
            ->assertSee('Royalti Frame Creator')
            ->assertSee('payout.fraud_blocked_ledger_mismatch');

        // Setelah anomali dibersihkan, halaman ledger menampilkan status INTEGRITAS 100% VALID
        DB::table('wallets')->where('id', $tamperedWallet->id)->delete();

        $this->actingAs($admin)->post(route('admin.payments.payouts.approve', $secondPayout));

        $this->actingAs($admin)
            ->get(route('admin.payments.ledger', ['direction' => 'OUT', 'journal' => 'PAYOUT']))
            ->assertOk()
            ->assertSee('INTEGRITAS 100% VALID')
            ->assertSee('Penukaran Token Creator')
            ->assertSee($secondPayout->payout_code);
    }
}
