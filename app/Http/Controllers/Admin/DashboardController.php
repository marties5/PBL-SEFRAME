<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\CreatorPayout;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\Promotion;
use App\Models\TokenLot;
use App\Models\Topup;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payment\RateService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(RateService $rates): View
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();

        // 1. Monitoring Jumlah Pendapatan (IDR) dari transaksi CREDITED
        $creditedQuery = Topup::where('status', TopupStatus::Credited->value);

        $totalRevenueIdr = (int) (clone $creditedQuery)->sum('amount');
        $totalCreditedCount = (int) (clone $creditedQuery)->count();
        $todayRevenueIdr = (int) (clone $creditedQuery)->where('credited_at', '>=', $todayStart)->sum('amount');
        $monthRevenueIdr = (int) (clone $creditedQuery)->where('credited_at', '>=', $monthStart)->sum('amount');
        $roundingRemainderIdr = (int) (clone $creditedQuery)->sum('rounding_remainder_idr');

        $reviewQuery = Topup::where('status', TopupStatus::Review->value);
        $reviewCount = (int) (clone $reviewQuery)->count();
        $reviewAmountIdr = (int) (clone $reviewQuery)->sum('amount');

        // 2. Monitoring Jumlah Token Beredar (Circulating Supply) & Diterbitkan (Minted)
        $circulatingTokens = (int) Wallet::sum('token_balance');
        $circulatingMainTokens = (int) TokenLot::where('token_source', 'MAIN')->sum('remaining_tokens');
        $circulatingBonusTokens = (int) TokenLot::where('token_source', 'BONUS')->sum('remaining_tokens');

        $mintedBaseTokens = (int) (clone $creditedQuery)->sum('base_tokens');
        $mintedBonusTokens = (int) (clone $creditedQuery)->sum('bonus_tokens');
        $totalMintedTokens = $mintedBaseTokens + $mintedBonusTokens;

        // 3. Monitoring Token Digunakan (Token Burn / Consumption dari Ledger SPEND)
        $spendQuery = LedgerEntry::where('journal', 'SPEND')
            ->where('account', 'TOKEN_REVENUE')
            ->where('direction', 'CREDIT')
            ->where('unit', 'TOKEN');

        $totalSpentTokens = (int) (clone $spendQuery)->sum('amount');
        $todaySpentTokens = (int) (clone $spendQuery)->where('created_at', '>=', $todayStart)->sum('amount');
        $monthSpentTokens = (int) (clone $spendQuery)->where('created_at', '>=', $monthStart)->sum('amount');
        $spendTransactionsCount = (int) (clone $spendQuery)->count();

        $burnRatePercent = $totalMintedTokens > 0
            ? (int) intdiv($totalSpentTokens * 100, $totalMintedTokens)
            : 0;

        // Top Frame Berbayar berdasarkan konsumsi token
        $topFramesByToken = DB::table('ledger_entries')
            ->join('photo_sessions', 'ledger_entries.ref_id', '=', 'photo_sessions.id')
            ->join('frames', 'photo_sessions.frame_id', '=', 'frames.id')
            ->where('ledger_entries.journal', 'SPEND')
            ->where('ledger_entries.account', 'TOKEN_REVENUE')
            ->where('ledger_entries.direction', 'CREDIT')
            ->where('ledger_entries.unit', 'TOKEN')
            ->where('ledger_entries.ref_type', 'PHOTO_SESSION')
            ->select(
                'frames.id',
                'frames.title',
                'frames.price_points',
                DB::raw('COUNT(ledger_entries.id) as usage_count'),
                DB::raw('SUM(ledger_entries.amount) as tokens_spent')
            )
            ->groupBy('frames.id', 'frames.title', 'frames.price_points')
            ->orderByDesc('tokens_spent')
            ->limit(5)
            ->get();

        // 4. Kesehatan Invarian Buku Besar & Risiko
        $ledgerWalletCredit = (int) LedgerEntry::where('account', 'USER_WALLET')
            ->where('unit', 'TOKEN')
            ->where('direction', 'CREDIT')
            ->sum('amount');

        $ledgerWalletDebit = (int) LedgerEntry::where('account', 'USER_WALLET')
            ->where('unit', 'TOKEN')
            ->where('direction', 'DEBIT')
            ->sum('amount');

        $expectedWalletBalance = $ledgerWalletCredit - $ledgerWalletDebit;
        $ledgerDiscrepancy = $circulatingTokens - $expectedWalletBalance;
        $frozenWalletsCount = (int) Wallet::where('is_frozen', true)->count();
        $clawbackCount = (int) Topup::where('status', TopupStatus::ClawedBack->value)->count();

        // 5. Statistik Operasional Aplikasi & Transaksi Terbaru
        $activeRate = $rates->activeRate();
        $activePromotionsCount = (int) Promotion::runningAt($now)->count();
        $totalUsersCount = (int) User::count();
        $activeSessions = PhotoSession::active()->with(['host', 'frame'])->latest()->limit(5)->get();
        $activeSessionsCount = (int) PhotoSession::active()->count();
        $activeFramesCount = (int) Frame::active()->count();
        $recentTopups = Topup::with('user')->latest('id')->limit(6)->get();
        $pendingPayoutsCount = (int) CreatorPayout::where('status', PayoutStatus::Pending->value)->count();
        $approvedPayoutsCount = (int) CreatorPayout::where('status', PayoutStatus::Approved->value)->count();
        $totalPaidOutIdr = (int) CreatorPayout::where('status', PayoutStatus::Transferred->value)->sum('amount_idr');

        return view('admin.dashboard', [
            'totalRevenueIdr' => $totalRevenueIdr,
            'totalCreditedCount' => $totalCreditedCount,
            'todayRevenueIdr' => $todayRevenueIdr,
            'monthRevenueIdr' => $monthRevenueIdr,
            'roundingRemainderIdr' => $roundingRemainderIdr,
            'reviewCount' => $reviewCount,
            'reviewAmountIdr' => $reviewAmountIdr,
            'circulatingTokens' => $circulatingTokens,
            'circulatingMainTokens' => $circulatingMainTokens,
            'circulatingBonusTokens' => $circulatingBonusTokens,
            'mintedBaseTokens' => $mintedBaseTokens,
            'mintedBonusTokens' => $mintedBonusTokens,
            'totalMintedTokens' => $totalMintedTokens,
            'totalSpentTokens' => $totalSpentTokens,
            'todaySpentTokens' => $todaySpentTokens,
            'monthSpentTokens' => $monthSpentTokens,
            'spendTransactionsCount' => $spendTransactionsCount,
            'burnRatePercent' => $burnRatePercent,
            'topFramesByToken' => $topFramesByToken,
            'ledgerDiscrepancy' => $ledgerDiscrepancy,
            'frozenWalletsCount' => $frozenWalletsCount,
            'clawbackCount' => $clawbackCount,
            'activeRate' => $activeRate,
            'activePromotionsCount' => $activePromotionsCount,
            'totalUsersCount' => $totalUsersCount,
            'activeSessions' => $activeSessions,
            'activeSessionsCount' => $activeSessionsCount,
            'activeFramesCount' => $activeFramesCount,
            'recentTopups' => $recentTopups,
            'pendingPayoutsCount' => $pendingPayoutsCount,
            'approvedPayoutsCount' => $approvedPayoutsCount,
            'totalPaidOutIdr' => $totalPaidOutIdr,
        ]);
    }
}
