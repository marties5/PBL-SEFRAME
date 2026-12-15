<?php

namespace App\Services\Payment;

use App\Enums\PayoutStatus;
use App\Models\CreatorPayout;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\TokenLot;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreatorPayoutService
{
    public function __construct(
        private RateService $rates,
        private AuditLogger $audit,
    ) {}

    /**
     * Ambil snapshot kurs aktif (fallback 1 token = Rp1.000 bila belum ada kurs disetujui).
     *
     * @return array{rate_id: ?int, token_units: int, idr_units: int, label: string}
     */
    public function currentRateSnapshot(): array
    {
        $rate = $this->rates->activeRate();

        if ($rate) {
            return [
                'rate_id' => $rate->id,
                'token_units' => (int) $rate->token_units,
                'idr_units' => (int) $rate->idr_units,
                'label' => $rate->describe(),
            ];
        }

        return [
            'rate_id' => null,
            'token_units' => 1,
            'idr_units' => 1000,
            'label' => '1 token = Rp1.000',
        ];
    }

    /**
     * Konversi token ke nominal Rupiah menggunakan pembagian bulat (integer math, tanpa float).
     */
    public function tokensToIdr(int $tokens, int $tokenUnits, int $idrUnits): int
    {
        if ($tokens <= 0 || $tokenUnits <= 0) {
            return 0;
        }

        return intdiv($tokens * $idrUnits, $tokenUnits);
    }

    /**
     * Kreditkan royalti token ke dompet Creator saat sesi berbayar pada frame miliknya lunas.
     * Idempotent: satu PhotoSession hanya mengkreditkan royalti tepat satu kali.
     */
    public function creditCreatorRoyalty(PhotoSession $session): int
    {
        $session->loadMissing('frame.creator');

        $frame = $session->frame;
        $creator = $frame?->creator;

        if (! $session->is_paid || ! $frame || ! $creator || ! $creator->hasRole('creator')) {
            return 0;
        }

        $royaltyTokens = (int) $session->unlock_cost;
        if ($royaltyTokens <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($session, $creator, $royaltyTokens): int {
            PhotoSession::whereKey($session->id)->lockForUpdate()->first();

            $alreadyCredited = LedgerEntry::where('journal', 'ROYALTY')
                ->where('ref_type', 'PHOTO_SESSION')
                ->where('ref_id', $session->id)
                ->exists();

            if ($alreadyCredited) {
                return 0;
            }

            $wallet = Wallet::firstOrCreate(['user_id' => $creator->id], ['token_balance' => 0]);

            TokenLot::create([
                'wallet_id' => $wallet->id,
                'topup_id' => null,
                'token_source' => 'MAIN',
                'initial_tokens' => $royaltyTokens,
                'remaining_tokens' => $royaltyTokens,
            ]);

            LedgerEntry::create([
                'topup_id' => null,
                'wallet_id' => null,
                'journal' => 'ROYALTY',
                'account' => 'TOKEN_REVENUE',
                'direction' => 'DEBIT',
                'unit' => 'TOKEN',
                'amount' => $royaltyTokens,
                'token_source' => null,
                'ref_type' => 'PHOTO_SESSION',
                'ref_id' => $session->id,
            ]);

            LedgerEntry::create([
                'topup_id' => null,
                'wallet_id' => $wallet->id,
                'journal' => 'ROYALTY',
                'account' => 'USER_WALLET',
                'direction' => 'CREDIT',
                'unit' => 'TOKEN',
                'amount' => $royaltyTokens,
                'token_source' => 'MAIN',
                'ref_type' => 'PHOTO_SESSION',
                'ref_id' => $session->id,
            ]);

            Wallet::whereKey($wallet->id)->update([
                'token_balance' => DB::raw('token_balance + '.$royaltyTokens),
            ]);

            return $royaltyTokens;
        });
    }

    /**
     * Sinkronkan sesi berbayar historis pada frame milik Creator yang belum tercatat di ledger ROYALTY.
     */
    public function syncUncreditedSessionRoyalties(User $creator): int
    {
        if (! $creator->hasRole('creator')) {
            return 0;
        }

        $uncreditedSessions = PhotoSession::query()
            ->where('is_paid', true)
            ->where('unlock_cost', '>', 0)
            ->whereIn('frame_id', Frame::query()->select('id')->where('creator_id', $creator->id))
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('ledger_entries')
                    ->whereColumn('ledger_entries.ref_id', 'photo_sessions.id')
                    ->where('ledger_entries.journal', 'ROYALTY')
                    ->where('ledger_entries.ref_type', 'PHOTO_SESSION');
            })
            ->get();

        $totalSynced = 0;
        foreach ($uncreditedSessions as $session) {
            $totalSynced += $this->creditCreatorRoyalty($session);
        }

        return $totalSynced;
    }

    /**
     * Hitung saldo bebas Creator yang bisa diajukan (saldo dompet dikurangi antrean PENDING).
     *
     * @return array{wallet_balance: int, reserved_pending: int, available_tokens: int}
     */
    public function balanceBreakdown(User $creator): array
    {
        $wallet = $creator->walletOrCreate();
        $reservedPending = (int) CreatorPayout::where('user_id', $creator->id)
            ->where('status', PayoutStatus::Pending->value)
            ->sum('tokens_requested');

        return [
            'wallet_balance' => (int) $wallet->token_balance,
            'reserved_pending' => $reservedPending,
            'available_tokens' => max(0, (int) $wallet->token_balance - $reservedPending),
        ];
    }

    /**
     * Step 1: Creator mengajukan penukaran token (status PENDING; token belum dipotong sampai di-approve Admin).
     *
     * @param  array{tokens_requested: int, bank_name: string, account_number: string, account_holder_name: string, creator_note?: ?string}  $data
     */
    public function requestPayout(User $creator, array $data, ?string $ip = null, ?string $userAgent = null): CreatorPayout
    {
        $tokens = (int) $data['tokens_requested'];
        $minTokens = (int) config('payments.payout.min_tokens', 5);
        $maxTokens = (int) config('payments.payout.max_tokens', 100_000);

        if ($tokens < $minTokens || $tokens > $maxTokens) {
            throw ValidationException::withMessages([
                'tokens_requested' => "Jumlah penukaran harus antara {$minTokens} sampai ".number_format($maxTokens, 0, ',', '.').' token.',
            ]);
        }

        Wallet::firstOrCreate(['user_id' => $creator->id], ['token_balance' => 0]);

        $blockedAudit = null;

        try {
            return DB::transaction(function () use ($creator, $data, $tokens, $ip, $userAgent, &$blockedAudit): CreatorPayout {
                $wallet = Wallet::where('user_id', $creator->id)->lockForUpdate()->firstOrFail();

                if (! $creator->is_active || $wallet->is_frozen) {
                    $blockedAudit = [
                        'action' => 'payout.blocked_frozen_wallet',
                        'subject' => $wallet,
                        'before' => null,
                        'after' => [
                            'tokens_requested' => $tokens,
                            'wallet_frozen' => $wallet->is_frozen,
                        ],
                    ];

                    throw ValidationException::withMessages([
                        'tokens_requested' => 'Dompet token Anda sedang dibekukan atau akun tidak aktif. Hubungi Superadmin.',
                    ]);
                }

                // Anti-Fraud Invariant Check: pastikan saldo dompet sesuai mutasi buku besar (tidak dimanipulasi)
                $this->assertWalletLedgerIntegrity($wallet, $blockedAudit);

                // PostgreSQL melarang FOR UPDATE pada fungsi agregat (count/sum),
                // jadi kunci baris pending lalu hitung count & sum di memori (1 query).
                $pendingRows = CreatorPayout::where('user_id', $creator->id)
                    ->where('status', PayoutStatus::Pending->value)
                    ->lockForUpdate()
                    ->get(['id', 'tokens_requested']);

                $pendingCount = $pendingRows->count();
                $maxPending = (int) config('payments.payout.max_pending_requests', 3);
                if ($pendingCount >= $maxPending) {
                    throw ValidationException::withMessages([
                        'tokens_requested' => "Anda masih memiliki {$pendingCount} pengajuan berstatus Menunggu Approval. Tunggu keputusan Admin sebelum mengajukan lagi.",
                    ]);
                }

                $dailyCount = CreatorPayout::where('user_id', $creator->id)
                    ->where('created_at', '>=', now()->subDay())
                    ->count();
                $maxDaily = (int) config('payments.payout.max_requests_per_day', 5);
                if ($dailyCount >= $maxDaily) {
                    throw ValidationException::withMessages([
                        'tokens_requested' => "Batas pengajuan penukaran harian ({$maxDaily}x dalam 24 jam) telah tercapai.",
                    ]);
                }

                $reservedPending = (int) $pendingRows->sum('tokens_requested');
                $availableTokens = (int) $wallet->token_balance - $reservedPending;

                if ($tokens > $availableTokens) {
                    $detail = $reservedPending > 0
                        ? " (saldo dompet {$wallet->token_balance} token, sedang diajukan {$reservedPending} token, tersedia {$availableTokens} token)"
                        : " (saldo tersedia {$wallet->token_balance} token)";

                    throw ValidationException::withMessages([
                        'tokens_requested' => "Saldo token yang dapat diajukan tidak mencukupi{$detail}.",
                    ]);
                }

                $rateSnapshot = $this->currentRateSnapshot();
                $amountIdr = $this->tokensToIdr($tokens, $rateSnapshot['token_units'], $rateSnapshot['idr_units']);

                if ($amountIdr <= 0) {
                    throw ValidationException::withMessages([
                        'tokens_requested' => 'Nominal konversi Rupiah tidak mencukupi batas minimal pencairan.',
                    ]);
                }

                $normalizedAccount = CreatorPayout::normalizeAccountNumber($data['account_number']);
                $risk = $this->evaluateFraudSignals($creator, $tokens, $normalizedAccount);

                $payout = CreatorPayout::create([
                    'payout_code' => $this->generateUniqueCode(),
                    'user_id' => $creator->id,
                    'wallet_id' => $wallet->id,
                    'tokens_requested' => $tokens,
                    'rate_id' => $rateSnapshot['rate_id'],
                    'rate_token_units' => $rateSnapshot['token_units'],
                    'rate_idr_units' => $rateSnapshot['idr_units'],
                    'amount_idr' => $amountIdr,
                    'bank_name' => trim($data['bank_name']),
                    'account_number' => trim($data['account_number']),
                    'account_number_normalized' => $normalizedAccount,
                    'account_holder_name' => trim($data['account_holder_name']),
                    'creator_note' => filled($data['creator_note'] ?? null) ? trim((string) $data['creator_note']) : null,
                    'status' => PayoutStatus::Pending->value,
                    'risk_flags' => $risk['flags'],
                    'risk_score' => $risk['score'],
                    'ip_address' => $ip,
                    'user_agent' => $userAgent ? Str::limit($userAgent, 250, '') : null,
                ]);

                $this->audit->log($creator, 'payout.requested', $payout, [
                    'wallet_balance' => (int) $wallet->token_balance,
                    'reserved_pending_before' => $reservedPending,
                ], [
                    'payout_code' => $payout->payout_code,
                    'tokens_requested' => $payout->tokens_requested,
                    'amount_idr' => $payout->amount_idr,
                    'bank_name' => $payout->bank_name,
                    'account_number_normalized' => $payout->account_number_normalized,
                    'risk_score' => $payout->risk_score,
                    'risk_flags' => $payout->risk_flags,
                ]);

                return $payout;
            });
        } catch (ValidationException $e) {
            if ($blockedAudit !== null) {
                $this->audit->log(
                    $creator,
                    $blockedAudit['action'],
                    $blockedAudit['subject'],
                    $blockedAudit['before'],
                    $blockedAudit['after'],
                );
            }

            throw $e;
        }
    }

    /**
     * Step 2: Admin SEFRAME menyetujui pengajuan -> potong saldo token Creator secara otomatis & catat ledger.
     */
    public function approve(CreatorPayout $payout, User $admin, ?string $adminNote = null): CreatorPayout
    {
        $blockedAudit = null;

        try {
            return DB::transaction(function () use ($payout, $admin, $adminNote, &$blockedAudit): CreatorPayout {
                $locked = CreatorPayout::whereKey($payout->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== PayoutStatus::Pending) {
                    throw ValidationException::withMessages([
                        'payout' => 'Hanya pengajuan berstatus Menunggu Approval yang dapat disetujui.',
                    ]);
                }

                $wallet = Wallet::whereKey($locked->wallet_id)->lockForUpdate()->firstOrFail();

                if ($wallet->is_frozen) {
                    throw ValidationException::withMessages([
                        'payout' => 'Dompet Creator sedang dibekukan. Buka pembekuan terlebih dahulu atau tolak pengajuan ini.',
                    ]);
                }

                $this->assertWalletLedgerIntegrity($wallet, $blockedAudit);

                if ($wallet->token_balance < $locked->tokens_requested) {
                    throw ValidationException::withMessages([
                        'payout' => "Saldo token Creator saat ini ({$wallet->token_balance} token) tidak mencukupi untuk pemotongan {$locked->tokens_requested} token.",
                    ]);
                }

                $balanceBefore = (int) $wallet->token_balance;

                // Konsumsi lot FIFO (MAIN diprioritaskan untuk pencairan, lalu BONUS bila ada)
                $remainingToDeduct = (int) $locked->tokens_requested;
                $lots = TokenLot::where('wallet_id', $wallet->id)
                    ->where('remaining_tokens', '>', 0)
                    ->orderByRaw("CASE WHEN token_source = 'MAIN' THEN 0 ELSE 1 END")
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($lots as $lot) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }
                    $take = min((int) $lot->remaining_tokens, $remainingToDeduct);
                    $lot->decrement('remaining_tokens', $take);
                    $remainingToDeduct -= $take;
                }

                // Append-only Double-Entry Ledger: Token Keluar dari USER_WALLET Creator
                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => $wallet->id,
                    'journal' => 'PAYOUT',
                    'account' => 'USER_WALLET',
                    'direction' => 'DEBIT',
                    'unit' => 'TOKEN',
                    'amount' => $locked->tokens_requested,
                    'token_source' => 'MAIN',
                    'ref_type' => 'CREATOR_PAYOUT',
                    'ref_id' => $locked->id,
                ]);

                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => null,
                    'journal' => 'PAYOUT',
                    'account' => 'CREATOR_PAYOUT_LIABILITY',
                    'direction' => 'CREDIT',
                    'unit' => 'TOKEN',
                    'amount' => $locked->tokens_requested,
                    'token_source' => null,
                    'ref_type' => 'CREATOR_PAYOUT',
                    'ref_id' => $locked->id,
                ]);

                Wallet::whereKey($wallet->id)->update([
                    'token_balance' => DB::raw('token_balance - '.(int) $locked->tokens_requested),
                ]);

                $locked->update([
                    'status' => PayoutStatus::Approved->value,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                    'admin_note' => filled($adminNote) ? trim($adminNote) : $locked->admin_note,
                ]);

                $this->audit->log($admin, 'payout.approved', $locked, [
                    'status' => PayoutStatus::Pending->value,
                    'wallet_balance' => $balanceBefore,
                ], [
                    'status' => PayoutStatus::Approved->value,
                    'tokens_deducted' => $locked->tokens_requested,
                    'wallet_balance' => $balanceBefore - $locked->tokens_requested,
                    'amount_idr_to_transfer' => $locked->amount_idr,
                    'self_approved' => $locked->user_id === $admin->id,
                ]);

                return $locked->fresh();
            });
        } catch (ValidationException $e) {
            if ($blockedAudit !== null) {
                $this->audit->log(
                    $admin,
                    $blockedAudit['action'],
                    $blockedAudit['subject'],
                    $blockedAudit['before'],
                    $blockedAudit['after'],
                );
            }

            throw $e;
        }
    }

    /**
     * Step 3 & 4: Admin telah melakukan transfer manual -> ubah status ke TRANSFERRED & simpan bukti transfer.
     */
    public function markTransferred(
        CreatorPayout $payout,
        User $admin,
        UploadedFile $proofFile,
        ?string $transferReference = null,
        ?string $adminNote = null,
    ): CreatorPayout {
        $disk = (string) config('filesystems.payouts_disk', 'local');
        $extension = strtolower($proofFile->guessExtension() ?: $proofFile->getClientOriginalExtension() ?: 'jpg');
        $storedPath = $proofFile->storeAs('payout-proofs', Str::uuid().'.'.$extension, $disk);

        try {
            return DB::transaction(function () use ($payout, $admin, $storedPath, $transferReference, $adminNote): CreatorPayout {
                $locked = CreatorPayout::whereKey($payout->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== PayoutStatus::Approved) {
                    throw ValidationException::withMessages([
                        'payout' => 'Bukti transfer hanya dapat diunggah untuk pengajuan yang telah Disetujui (APPROVED).',
                    ]);
                }

                // Catat pengeluaran kas manual IDR pada buku besar untuk rekonsiliasi keuangan
                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => null,
                    'journal' => 'PAYOUT_IDR',
                    'account' => 'CREATOR_PAYOUT_SETTLEMENT',
                    'direction' => 'DEBIT',
                    'unit' => 'IDR',
                    'amount' => $locked->amount_idr,
                    'ref_type' => 'CREATOR_PAYOUT',
                    'ref_id' => $locked->id,
                ]);

                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => null,
                    'journal' => 'PAYOUT_IDR',
                    'account' => 'CASH_BANK_OUTFLOW',
                    'direction' => 'CREDIT',
                    'unit' => 'IDR',
                    'amount' => $locked->amount_idr,
                    'ref_type' => 'CREATOR_PAYOUT',
                    'ref_id' => $locked->id,
                ]);

                $locked->update([
                    'status' => PayoutStatus::Transferred->value,
                    'transferred_by' => $admin->id,
                    'transferred_at' => now(),
                    'transfer_proof_path' => $storedPath,
                    'transfer_reference' => filled($transferReference) ? trim($transferReference) : null,
                    'admin_note' => filled($adminNote) ? trim($adminNote) : $locked->admin_note,
                ]);

                $this->audit->log($admin, 'payout.transferred', $locked, [
                    'status' => PayoutStatus::Approved->value,
                ], [
                    'status' => PayoutStatus::Transferred->value,
                    'amount_idr' => $locked->amount_idr,
                    'transfer_reference' => $locked->transfer_reference,
                    'transfer_proof_path' => $storedPath,
                ]);

                return $locked->fresh();
            });
        } catch (\Throwable $e) {
            try {
                if ($storedPath && Storage::disk($disk)->exists($storedPath)) {
                    Storage::disk($disk)->delete($storedPath);
                }
            } catch (\Throwable) {
            }

            throw $e;
        }
    }

    /**
     * Tolak pengajuan penukaran (bila berstatus APPROVED sebelum ditransfer, saldo token dikembalikan utuh via jurnal reversal).
     */
    public function reject(CreatorPayout $payout, User $admin, string $reason, bool $freezeWallet = false): CreatorPayout
    {
        return DB::transaction(function () use ($payout, $admin, $reason, $freezeWallet): CreatorPayout {
            $locked = CreatorPayout::whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PayoutStatus::Pending, PayoutStatus::Approved], true)) {
                throw ValidationException::withMessages([
                    'payout' => 'Pengajuan yang sudah selesai ditransfer atau sudah ditolak tidak dapat dibatalkan.',
                ]);
            }

            $previousStatus = $locked->status->value;
            $wallet = Wallet::whereKey($locked->wallet_id)->lockForUpdate()->firstOrFail();
            $tokensRefunded = 0;

            // Jika sudah APPROVED namun gagal transfer (mis. nomor rekening salah), kembalikan token via append-only ledger
            if ($locked->status === PayoutStatus::Approved) {
                $tokensRefunded = (int) $locked->tokens_requested;

                TokenLot::create([
                    'wallet_id' => $wallet->id,
                    'topup_id' => null,
                    'token_source' => 'MAIN',
                    'initial_tokens' => $tokensRefunded,
                    'remaining_tokens' => $tokensRefunded,
                ]);

                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => null,
                    'journal' => 'PAYOUT_REV',
                    'account' => 'CREATOR_PAYOUT_LIABILITY',
                    'direction' => 'DEBIT',
                    'unit' => 'TOKEN',
                    'amount' => $tokensRefunded,
                    'ref_type' => 'CREATOR_PAYOUT',
                    'ref_id' => $locked->id,
                ]);

                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => $wallet->id,
                    'journal' => 'PAYOUT_REV',
                    'account' => 'USER_WALLET',
                    'direction' => 'CREDIT',
                    'unit' => 'TOKEN',
                    'amount' => $tokensRefunded,
                    'token_source' => 'MAIN',
                    'ref_type' => 'CREATOR_PAYOUT',
                    'ref_id' => $locked->id,
                ]);

                Wallet::whereKey($wallet->id)->update([
                    'token_balance' => DB::raw('token_balance + '.$tokensRefunded),
                ]);
            }

            if ($freezeWallet) {
                $wallet->update([
                    'is_frozen' => true,
                    'promo_suspended' => true,
                ]);
            }

            $locked->update([
                'status' => PayoutStatus::Rejected->value,
                'rejected_by' => $admin->id,
                'rejected_at' => now(),
                'rejection_reason' => trim($reason),
            ]);

            $this->audit->log($admin, 'payout.rejected', $locked, [
                'status' => $previousStatus,
            ], [
                'status' => PayoutStatus::Rejected->value,
                'reason' => trim($reason),
                'tokens_refunded' => $tokensRefunded,
                'wallet_frozen' => $freezeWallet,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Evaluasi sinyal risiko anti-fraud pada saat pengajuan dibuat.
     *
     * @return array{flags: array<int, array{code: string, label: string, severity: string}>, score: int}
     */
    private function evaluateFraudSignals(User $creator, int $tokens, string $normalizedAccount): array
    {
        $flags = [];
        $score = 0;

        if ($normalizedAccount !== '') {
            $sharedByOtherUsers = CreatorPayout::where('account_number_normalized', $normalizedAccount)
                ->where('user_id', '!=', $creator->id)
                ->exists();

            if ($sharedByOtherUsers) {
                $flags[] = [
                    'code' => 'shared_bank_account',
                    'label' => 'Rekening dipakai akun lain',
                    'severity' => 'high',
                ];
                $score += 50;
            }
        }

        $highThreshold = (int) config('payments.payout.high_tokens_flag_threshold', 250);
        if ($tokens >= $highThreshold) {
            $flags[] = [
                'code' => 'high_token_volume',
                'label' => 'Nominal penukaran besar',
                'severity' => 'medium',
            ];
            $score += 25;
        }

        $recentDayRequests = CreatorPayout::where('user_id', $creator->id)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        if ($recentDayRequests >= 2) {
            $flags[] = [
                'code' => 'rapid_daily_requests',
                'label' => 'Frekuensi pengajuan tinggi (24 jam)',
                'severity' => 'medium',
            ];
            $score += 20;
        }

        if ($creator->created_at && $creator->created_at->gt(now()->subDay())) {
            $flags[] = [
                'code' => 'new_creator_account',
                'label' => 'Akun kreator berumur < 24 jam',
                'severity' => 'low',
            ];
            $score += 15;
        }

        return [
            'flags' => $flags,
            'score' => min(100, $score),
        ];
    }

    /**
     * Pastikan saldo wallet cocok 100% dengan akumulasi CREDIT - DEBIT di ledger_entries.
     *
     * @param  array<string, mixed>|null  $blockedAudit
     */
    private function assertWalletLedgerIntegrity(Wallet $wallet, ?array &$blockedAudit = null): void
    {
        $credit = (int) LedgerEntry::where('wallet_id', $wallet->id)
            ->where('unit', 'TOKEN')
            ->where('direction', 'CREDIT')
            ->sum('amount');

        $debit = (int) LedgerEntry::where('wallet_id', $wallet->id)
            ->where('unit', 'TOKEN')
            ->where('direction', 'DEBIT')
            ->sum('amount');

        $expected = $credit - $debit;

        if ((int) $wallet->token_balance !== $expected) {
            $blockedAudit = [
                'action' => 'payout.fraud_blocked_ledger_mismatch',
                'subject' => $wallet,
                'before' => [
                    'wallet_balance' => (int) $wallet->token_balance,
                    'ledger_expected' => $expected,
                ],
                'after' => [
                    'discrepancy' => (int) $wallet->token_balance - $expected,
                ],
            ];

            throw ValidationException::withMessages([
                'tokens_requested' => 'Sistem keamanan mendeteksi ketidaksesuaian saldo buku besar pada dompet Anda. Pengajuan ditahan untuk audit Superadmin.',
            ]);
        }
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (CreatorPayout::where('payout_code', $code)->exists());

        return $code;
    }
}
