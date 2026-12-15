<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\SessionPhoto;
use App\Models\TokenLot;
use App\Models\Wallet;
use App\Services\Payment\AuditLogger;
use App\Services\Payment\CreatorPayoutService;
use App\Services\Payment\TopupCreditService;
use App\Services\Session\RoomRoster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PhotoSessionController extends Controller
{
    public function __construct(
        private RoomRoster $roster,
        private AuditLogger $audit,
    ) {}

    /**
     * Daftar sesi terbuka (ruang tunggu) yang bisa dilihat & diikuti semua pengguna (CRUD biasa, tanpa realtime).
     */
    public function index(Request $request): View
    {
        PhotoSession::purgeExpiredThrottled();

        $openSessions = PhotoSession::query()
            ->whereIn('status', ['waiting', 'ready'])
            ->whereNull('started_at')
            ->with(['frame', 'host'])
            ->latest()
            ->take(30)
            ->get()
            ->map(function (PhotoSession $session) {
                $capacity = $this->roster->capacity($session);
                $online = count($this->roster->onlinePeers($session));

                return [
                    'session' => $session,
                    'capacity' => $capacity,
                    'online' => $online,
                    'is_full' => $online >= $capacity,
                    'waiting_seconds' => ($deadline = $session->waitingDeadline()) ? max(0, (int) now()->diffInSeconds($deadline, false)) : 0,
                ];
            });

        return view('user.sessions.index', compact('openSessions'));
    }

    /**
     * Step 1: Buat sesi bilik foto (tanpa potong token di awal; pembayaran dilakukan di Step 6 setelah sesi foto).
     * Pengguna wajib memiliki token minimal sebesar biaya sesi sebelum bilik dibuat.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'frame_id' => ['required', 'exists:frames,id'],
            'title' => ['nullable', 'string', 'max:100'],
            'partner_name' => ['nullable', 'string', 'max:60'],
        ]);

        $frame = Frame::findOrFail($validated['frame_id']);

        $unlockCost = max(1, (int) $frame->price_points);
        $wallet = $request->user()->walletOrCreate();
        if ($wallet->is_frozen || $wallet->token_balance < $unlockCost) {
            return redirect()->back()
                ->withInput()
                ->with('error', "Anda wajib memiliki minimal {$unlockCost} token untuk memulai sesi (saldo Anda: {$wallet->token_balance} token). Silakan top-up token terlebih dahulu.");
        }

        $slotCount = max(1, (int) ($frame->slot_count ?: 2));
        $defaultSlots = [];
        for ($i = 1; $i <= $slotCount; $i++) {
            $defaultSlots[(string) $i] = [
                'slot_number' => $i,
                'owner_role' => $i === 1 ? 'host' : 'partner',
                'owner_name' => "Kotak #{$i} (Belum Dipilih)",
                'claimed' => false,
            ];
        }

        $session = DB::transaction(function () use ($request, $validated, $frame, $slotCount, $defaultSlots) {
            return PhotoSession::create([
                'host_id' => $request->user()->id,
                'frame_id' => $frame->id,
                'title' => ($validated['title'] ?? null) ?: ($frame->title.' - Sesi #'.rand(100, 999)),
                'status' => 'ready',
                'partner_name' => ($validated['partner_name'] ?? null) ?: 'Partner (Undangan)',
                'take_limit' => max(10, $slotCount * 4),
                'current_take' => 0,
                'duration_seconds' => PhotoSession::shootDurationSeconds(),
                'is_paid' => false,
                'unlock_cost' => max(1, (int) $frame->price_points),
                'slot_assignments' => $defaultSlots,
                'room_state' => [
                    'step' => 2,
                    'partner_joined' => false,
                    'low_res_mode' => true,
                    'voice_active' => false,
                    'shutter_trigger' => null,
                    'previews' => [],
                    'takes' => [],
                    'hd_composite_url' => null,
                ],
                'expires_at' => now()->addHours(3),
                'waiting_expires_at' => now()->addMinutes(PhotoSession::waitingMinutes()),
            ]);
        });

        $this->audit->log($request->user(), 'photo_session.created', $session, null, [
            'session_code' => $session->session_code,
            'frame_id' => $frame->id,
            'unlock_cost' => $session->unlock_cost,
        ]);

        return redirect()->route('user.sessions.show', $session->uuid)
            ->with('success', "Bilik foto \"{$session->title}\" berhasil dibuat. Pilih kotak foto Anda terlebih dahulu pada waktu tunggu ".config('photobooth.waiting_minutes', 5).' menit sebelum memulai sesi!');
    }

    /**
     * Tampilkan halaman bilik photobooth live dengan alur 8 langkah.
     */
    public function show(Request $request, string $uuid): View|RedirectResponse
    {
        $session = PhotoSession::where('uuid', $uuid)
            ->with(['frame.creator', 'photos', 'host'])
            ->firstOrFail();

        $endedRedirect = $request->user() ? 'frames.index' : 'home';

        if ($session->status === 'cancelled' || $session->isExpired() || $session->isLiveRoomClosed()) {
            if ($session->isExpired()) {
                $reason = $session->expiryReason();
                $session->purge();
            } elseif ($session->is_paid && $session->isLiveRoomClosed()) {
                if (! ($session->room_state['room_closed'] ?? false)) {
                    $session->closeLiveRoom(false);
                }
                $reason = ($session->room_state['stopped_by_host'] ?? false) ? 'stopped_after_payment' : 'download_timeout';
                $endedRedirect = $request->user() ? 'user.dashboard' : 'home';
            } else {
                $reason = 'cancelled';
            }

            return redirect()->route($endedRedirect)->with('error', $this->endedMessage($reason));
        }

        if ($this->roster->isUserKicked($session, $request->user()?->id)) {
            return redirect()->route($endedRedirect)->with('error', 'Anda telah dikeluarkan dari sesi ini oleh host.');
        }

        $frame = $session->frame ?? Frame::active()->first() ?? new Frame([
            'title' => 'Classic Duo Strip',
            'aspect_ratio' => '2:3',
            'slot_count' => 2,
            'price_points' => 1,
            'layout_config' => [
                'canvas' => ['width' => 800, 'height' => 1200, 'background_color' => '#ffffff'],
                'slots' => [
                    ['order' => 1, 'label' => 'Kotak #1 (Atas)', 'x' => 60, 'y' => 80, 'width' => 680, 'height' => 460],
                    ['order' => 2, 'label' => 'Kotak #2 (Bawah)', 'x' => 60, 'y' => 580, 'width' => 680, 'height' => 460],
                ],
            ],
        ]);

        $isHost = $request->user() && $request->user()->id === $session->host_id;

        // Jika diakses oleh user lain / guest (Step 3: User lain membuka link yang dibagikan)
        if (! $isHost) {
            $roomState = $session->room_state ?? [];
            $partnerName = $request->user()?->name ?? $request->query('partner_name');
            if ($partnerName && $session->partner_name === 'Partner (Undangan)') {
                $session->partner_name = $partnerName;
            }
            $roomState['partner_joined'] = true;
            if (($roomState['step'] ?? 1) < 4) {
                $roomState['step'] = 4;
            }
            $session->room_state = $roomState;
            $session->save();
        }

        $walletBalance = 0;
        if ($request->user()) {
            Cache::put("user_display_name:{$request->user()->id}", $request->user()->name, now()->addHours(2));
            $wallet = Wallet::firstOrCreate(['user_id' => $request->user()->id], ['token_balance' => 0]);
            $walletBalance = (int) $wallet->token_balance;
        }

        return view('user.sessions.show', compact(
            'session',
            'frame',
            'isHost',
            'walletBalance'
        ));
    }

    /**
     * Ambil state real-time bilik foto untuk sinkronisasi antar peserta.
     */
    public function state(Request $request, string $uuid): JsonResponse
    {
        $session = PhotoSession::cachedForLive($uuid);
        abort_unless($session !== null, 404);

        if ($session->isExpired()) {
            $reason = $session->expiryReason();
            $session->purge();

            return response()->json([
                'success' => false,
                'ended' => true,
                'reason' => $reason,
                'message' => $this->endedMessage($reason),
            ], 410);
        }

        if ($session->is_paid && $session->isLiveRoomClosed()) {
            if (! ($session->room_state['room_closed'] ?? false)) {
                $session->closeLiveRoom(false);
            }
            $reason = ($session->room_state['stopped_by_host'] ?? false) ? 'stopped_after_payment' : 'download_timeout';

            return response()->json([
                'success' => false,
                'ended' => true,
                'reason' => $reason,
                'message' => $this->endedMessage($reason),
            ], 410);
        }

        // Jika waktu 4 menit sudah habis dan status masih in_progress, otomatis pindahkan ke awaiting_payment
        if ($session->status === 'in_progress' && $session->started_at && $session->remainingSeconds() <= 0) {
            $session->update([
                'status' => $session->is_paid ? 'completed' : 'awaiting_payment',
                'ended_at' => $session->ended_at ?? now(),
                'payment_expires_at' => $session->is_paid ? null : ($session->payment_expires_at ?? now()->addSeconds((int) config('photobooth.payment_grace_seconds', 120))),
            ]);
        }

        $waitingDeadline = $session->waitingDeadline();
        $paymentDeadline = $session->paymentDeadline();
        $downloadDeadline = $session->downloadDeadline();
        $waitingRemaining = $waitingDeadline ? max(0, (int) now()->diffInSeconds($waitingDeadline, false)) : null;
        $paymentRemaining = $paymentDeadline ? max(0, (int) now()->diffInSeconds($paymentDeadline, false)) : null;
        $downloadRemaining = $downloadDeadline ? max(0, (int) now()->diffInSeconds($downloadDeadline, false)) : null;
        $online = $this->roster->onlinePeers($session);

        $skipLiveFrames = $request->boolean('has_rtc_video');
        $liveFrames = [];
        if (! $skipLiveFrames) {
            $now = now()->timestamp;
            $legacy = Cache::get("rtc_live_frames:{$session->uuid}", []);
            foreach ($legacy as $pid => $frameItem) {
                if (($frameItem['seen'] ?? 0) >= $now - 15) {
                    $liveFrames[$pid] = $frameItem;
                }
            }
            foreach (array_keys($online) as $pid) {
                $perPeer = Cache::get("rtc_live_frame:{$session->uuid}:{$pid}");
                if (is_array($perPeer) && ($perPeer['seen'] ?? 0) >= $now - 15) {
                    $liveFrames[$pid] = $perPeer;
                }
            }
        }

        return response()->json([
            'success' => true,
            'server_time_ms' => (int) round(microtime(true) * 1000),
            'status' => $session->status,
            'partner_name' => $session->partner_name,
            'duration_seconds' => (int) ($session->duration_seconds ?: 240),
            'remaining_seconds' => $session->remainingSeconds(),
            'waiting_remaining_seconds' => $waitingRemaining,
            'waiting_warning' => $waitingRemaining !== null && $waitingRemaining <= (int) config('photobooth.waiting_warning_seconds', 60),
            'payment_remaining_seconds' => $paymentRemaining,
            'download_remaining_seconds' => $downloadRemaining,
            'retention_expires_at' => $session->retentionDeadline()?->toIso8601String(),
            'room_online' => count($online),
            'room_capacity' => $this->roster->capacity($session),
            'room_full' => $this->roster->isFull($session),
            'slots_selected' => $this->roster->selectedSlotsCount($session),
            'all_slots_selected' => $this->roster->allSlotsSelected($session),
            'participants' => $this->roster->participants($session),
            'started_at' => $session->started_at?->toIso8601String(),
            'ended_at' => $session->ended_at?->toIso8601String(),
            'is_paid' => (bool) $session->is_paid,
            'paid_at' => $session->paid_at?->toIso8601String(),
            'unlock_cost' => (int) ($session->unlock_cost ?: 1),
            'current_take' => (int) $session->current_take,
            'max_takes' => max(1, (int) config('photobooth.max_takes_per_session', 10)),
            'takes_used' => max((int) $session->current_take, (int) ($session->room_state['shutter_seq'] ?? 0)),
            'takes_remaining' => max(0, max(1, (int) config('photobooth.max_takes_per_session', 10)) - max((int) $session->current_take, (int) ($session->room_state['shutter_seq'] ?? 0))),
            'slot_assignments' => $session->slot_assignments ?? [],
            'room_state' => $session->room_state ?? [],
            'live_frames' => $liveFrames,
            'db_photos_count' => (int) ($session->photos_count ?? $session->photos->count()),
            'photos' => $session->is_paid
                ? $session->photos->map(fn (SessionPhoto $p) => [
                    'id' => $p->id,
                    'slot_number' => $p->slot_number,
                    'take_number' => $p->take_number,
                    'is_composite' => str_contains($p->file_path, 'hd_strip'),
                    'url' => $p->url,
                ])->values()
                : [],
        ]);
    }

    /**
     * Step 4: Memilih tempat / kotak picture pada frame saat waktu tunggu,
     * atau mengubah / bertukar posisi kotak saat sesi berlangsung.
     */
    public function claimSlot(Request $request, string $uuid): JsonResponse
    {
        $session = PhotoSession::where('uuid', $uuid)->with(['frame', 'host'])->firstOrFail();

        $validated = $request->validate([
            'slot_number' => ['nullable', 'integer', 'min:1', 'max:12'],
            'owner_role' => ['nullable', 'string', 'in:host,partner,both'],
            'owner_name' => ['nullable', 'string', 'max:60'],
            'owner_peer' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/'],
            'prev_peer' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/'],
            'randomize_slots' => ['nullable', 'boolean'],
            'swap_slots' => ['nullable', 'boolean'],
        ]);

        $slotCount = max(1, (int) ($session->frame?->slot_count ?: 2));
        $assignments = $session->slot_assignments ?? [];
        $roomState = $session->room_state ?? [];
        $swappedFrom = null;
        $swappedTo = null;

        if ($request->boolean('randomize_slots')) {
            // Susun ulang / tukar posisi seluruh kotak dengan tetap mempertahankan kepemilikan peer tiap peserta
            $pool = [];
            for ($i = 1; $i <= $slotCount; $i++) {
                $existing = $assignments[(string) $i] ?? null;
                $pool[] = [
                    'owner_role' => $existing['owner_role'] ?? ($i === 1 ? 'host' : 'partner'),
                    'owner_name' => $existing['owner_name'] ?? "Kotak #{$i} (Belum Dipilih)",
                    'owner_peer' => $existing['owner_peer'] ?? null,
                    'owner_user_id' => $existing['owner_user_id'] ?? null,
                    'claimed' => (bool) ($existing['claimed'] ?? ! empty($existing['owner_peer'])),
                    'old_slot' => $i,
                ];
            }

            if ($slotCount >= 2) {
                $originalOrder = array_column($pool, 'old_slot');
                for ($attempt = 0; $attempt < 5; $attempt++) {
                    shuffle($pool);
                    if (array_column($pool, 'old_slot') !== $originalOrder) {
                        break;
                    }
                }
            }

            $oldPreviews = $roomState['previews'] ?? [];
            $newPreviews = [];
            $liveFramesKey = "rtc_live_frames:{$session->uuid}";
            $liveFrames = Cache::get($liveFramesKey, []);
            $peersKey = RoomRoster::peersKey($session);
            $peers = Cache::get($peersKey, []);

            for ($i = 1; $i <= $slotCount; $i++) {
                $entry = $pool[$i - 1];
                $oldSlot = $entry['old_slot'];
                unset($entry['old_slot']);
                $entry['slot_number'] = $i;
                $assignments[(string) $i] = $entry;

                if (isset($oldPreviews[(string) $oldSlot])) {
                    $previewItem = $oldPreviews[(string) $oldSlot];
                    $previewItem['slot_number'] = $i;
                    $newPreviews[(string) $i] = $previewItem;
                }

                $peerId = $entry['owner_peer'] ?? null;
                if ($peerId) {
                    if (isset($liveFrames[$peerId])) {
                        $liveFrames[$peerId]['slot_number'] = $i;
                    }
                    if (isset($peers[$peerId])) {
                        $peers[$peerId]['slot'] = $i;
                    }
                }
            }

            if (! empty($newPreviews)) {
                $roomState['previews'] = $newPreviews;
            }
            $roomState['last_slot_swap'] = [
                'id' => (string) Str::uuid(),
                'randomized' => true,
                'at' => now()->timestamp,
            ];

            Cache::put($liveFramesKey, $liveFrames, now()->addMinutes(5));
            Cache::put($peersKey, $peers, now()->addMinutes(10));
        } else {
            $slotNum = (int) ($validated['slot_number'] ?? 1);
            $role = $validated['owner_role'] ?? (($request->user() && $request->user()->id === $session->host_id) ? 'host' : 'partner');
            $name = $validated['owner_name'] ?? ($role === 'host' ? ($session->host->name ?? 'Host') : ($session->partner_name ?: "Peserta Kotak #{$slotNum}"));

            $ownerPeer = $validated['owner_peer'] ?? null;
            $prevPeer = $validated['prev_peer'] ?? null;
            $userId = $request->user()?->id;

            // Cari kotak yang sebelumnya dipegang oleh peer / user ini (bila ada)
            $myPreviousSlot = null;
            foreach ($assignments as $key => $assignment) {
                $existingPeer = $assignment['owner_peer'] ?? null;
                $existingUser = $assignment['owner_user_id'] ?? null;
                if ($ownerPeer && ($existingPeer === $ownerPeer || ($prevPeer && $existingPeer === $prevPeer))) {
                    $myPreviousSlot = (int) $key;
                    break;
                }
                if (! $ownerPeer && $userId !== null && $existingUser !== null && (int) $existingUser === (int) $userId) {
                    $myPreviousSlot = (int) $key;
                    break;
                }
            }

            $targetAssignment = $assignments[(string) $slotNum] ?? null;
            $currentOwnerPeer = $targetAssignment['owner_peer'] ?? null;
            $currentOwnerUser = $targetAssignment['owner_user_id'] ?? null;
            $isTargetClaimed = ! empty($currentOwnerPeer) || ! empty($targetAssignment['claimed']);

            $isOwnedByOtherPeer = $currentOwnerPeer !== null
                && $currentOwnerPeer !== $ownerPeer
                && (! $prevPeer || $currentOwnerPeer !== $prevPeer);

            $isOwnedByOtherUser = ! $currentOwnerPeer
                && $isTargetClaimed
                && $currentOwnerUser !== null
                && ($userId === null || (int) $currentOwnerUser !== (int) $userId);

            $isOwnedByOther = $isOwnedByOtherPeer || $isOwnedByOtherUser;
            $allowSwap = $request->boolean('swap_slots') || $session->status === 'in_progress';

            if ($isOwnedByOther) {
                // Saat waktu tunggu (sebelum sesi dimulai) dan bukan mode tukar posisi: kotak yang sudah dipilih tidak bisa diisi user lain!
                if (! $allowSwap || $myPreviousSlot === null || $myPreviousSlot === $slotNum) {
                    $ownerLabel = $targetAssignment['owner_name'] ?? 'peserta lain';

                    return response()->json([
                        'success' => false,
                        'code' => 'slot_taken',
                        'message' => "Kotak #{$slotNum} sudah dipilih oleh {$ownerLabel} dan tidak bisa diisi oleh peserta lain.",
                        'slot_assignments' => $assignments,
                    ], 409);
                }

                // Saat sesi berlangsung / mode tukar posisi: tukar posisi kotak antara $myPreviousSlot dan $slotNum
                $swappedFrom = $myPreviousSlot;
                $swappedTo = $slotNum;

                $otherOccupant = $targetAssignment;
                $otherOccupant['slot_number'] = $myPreviousSlot;
                $assignments[(string) $myPreviousSlot] = $otherOccupant;

                $assignments[(string) $slotNum] = [
                    'slot_number' => $slotNum,
                    'owner_role' => $role,
                    'owner_name' => $name,
                    'owner_peer' => $ownerPeer,
                    'owner_user_id' => $userId,
                    'claimed' => true,
                ];

                // Tukar juga preview kanvas & posisi di cache live_frames / peers
                $previews = $roomState['previews'] ?? [];
                $prevA = $previews[(string) $myPreviousSlot] ?? null;
                $prevB = $previews[(string) $slotNum] ?? null;
                if ($prevA) {
                    $prevA['slot_number'] = $slotNum;
                    $previews[(string) $slotNum] = $prevA;
                } else {
                    unset($previews[(string) $slotNum]);
                }
                if ($prevB) {
                    $prevB['slot_number'] = $myPreviousSlot;
                    $previews[(string) $myPreviousSlot] = $prevB;
                } else {
                    unset($previews[(string) $myPreviousSlot]);
                }
                $roomState['previews'] = $previews;
                $roomState['last_slot_swap'] = [
                    'id' => (string) Str::uuid(),
                    'slot_a' => $myPreviousSlot,
                    'slot_b' => $slotNum,
                    'at' => now()->timestamp,
                ];

                $liveFramesKey = "rtc_live_frames:{$session->uuid}";
                $liveFrames = Cache::get($liveFramesKey, []);
                $peersKey = RoomRoster::peersKey($session);
                $peers = Cache::get($peersKey, []);

                if ($ownerPeer) {
                    if (isset($liveFrames[$ownerPeer])) {
                        $liveFrames[$ownerPeer]['slot_number'] = $slotNum;
                    }
                    if (isset($peers[$ownerPeer])) {
                        $peers[$ownerPeer]['slot'] = $slotNum;
                    }
                }
                if ($currentOwnerPeer) {
                    if (isset($liveFrames[$currentOwnerPeer])) {
                        $liveFrames[$currentOwnerPeer]['slot_number'] = $myPreviousSlot;
                    }
                    if (isset($peers[$currentOwnerPeer])) {
                        $peers[$currentOwnerPeer]['slot'] = $myPreviousSlot;
                    }
                }

                Cache::put($liveFramesKey, $liveFrames, now()->addMinutes(5));
                Cache::put($peersKey, $peers, now()->addMinutes(10));
            } else {
                // Kotak tujuan masih kosong (atau sudah milik sendiri): lepaskan kotak lama milik peserta ini
                foreach ($assignments as $key => $assignment) {
                    $existingPeer = $assignment['owner_peer'] ?? null;
                    $existingUser = $assignment['owner_user_id'] ?? null;
                    $isMyOldPeer = $ownerPeer && ($existingPeer === $ownerPeer || ($prevPeer && $existingPeer === $prevPeer));
                    $isMyOldUser = ! $ownerPeer && $userId !== null && $existingUser !== null && (int) $existingUser === (int) $userId;

                    if (($isMyOldPeer || $isMyOldUser) && (int) $key !== $slotNum) {
                        $oldSlotNum = (int) $key;
                        $assignments[$key] = [
                            'slot_number' => $oldSlotNum,
                            'owner_role' => $oldSlotNum === 1 ? 'host' : 'partner',
                            'owner_name' => "Kotak #{$oldSlotNum} (Belum Dipilih)",
                            'claimed' => false,
                        ];
                    }
                }

                $assignments[(string) $slotNum] = [
                    'slot_number' => $slotNum,
                    'owner_role' => $role,
                    'owner_name' => $name,
                    'owner_peer' => $ownerPeer,
                    'owner_user_id' => $userId,
                    'claimed' => true,
                ];

                if ($ownerPeer) {
                    $liveFramesKey = "rtc_live_frames:{$session->uuid}";
                    $liveFrames = Cache::get($liveFramesKey, []);
                    if (isset($liveFrames[$ownerPeer])) {
                        $liveFrames[$ownerPeer]['slot_number'] = $slotNum;
                        Cache::put($liveFramesKey, $liveFrames, now()->addMinutes(5));
                    }

                    $peersKey = RoomRoster::peersKey($session);
                    $peers = Cache::get($peersKey, []);
                    if (isset($peers[$ownerPeer])) {
                        $peers[$ownerPeer]['slot'] = $slotNum;
                        Cache::put($peersKey, $peers, now()->addMinutes(10));
                    }
                }
            }
        }

        if (($roomState['step'] ?? 1) < 4) {
            $roomState['step'] = 4;
        }

        $session->update([
            'slot_assignments' => $assignments,
            'room_state' => $roomState,
        ]);

        return response()->json([
            'success' => true,
            'swapped' => $swappedFrom !== null,
            'swapped_from' => $swappedFrom,
            'swapped_to' => $swappedTo,
            'message' => $swappedFrom !== null
                ? "Posisi berhasil ditukar: Kotak #{$swappedFrom} ⇄ Kotak #{$swappedTo}!"
                : 'Pilihan kotak foto pada frame berhasil diperbarui.',
            'slot_assignments' => $assignments,
            'room_state' => $roomState,
        ]);
    }

    /**
     * Step 5: Pemilik room (Host) memulai sesi foto dengan durasi 4 menit (240 detik) atau menekan tombol jepret sinkron.
     */
    public function startSession(Request $request, string $uuid): JsonResponse
    {
        $session = PhotoSession::where('uuid', $uuid)->firstOrFail();

        $isHost = $request->user() && $request->user()->id === $session->host_id;
        if (! $isHost && ! $request->boolean('allow_guest_demo')) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pemilik room (Host) yang dapat menekan tombol mulai / jepret sesi foto.',
            ], 403);
        }

        $action = $request->input('action', 'start_timer');
        $roomState = $session->room_state ?? [];

        if (in_array($session->status, ['cancelled', 'awaiting_payment', 'completed'], true)) {
            return response()->json([
                'success' => false,
                'code' => 'session_closed',
                'message' => 'Sesi ini sudah berakhir atau dihentikan.',
            ], 409);
        }

        // Sesi baru boleh dimulai bila semua kotak frame terisi peserta yang terhubung, semua kotak sudah dipilih pada waktu tunggu, & host punya token cukup.
        if (! $session->started_at) {
            if (! $this->roster->isFull($session)) {
                $online = count($this->roster->onlinePeers($session));
                $required = $this->roster->capacity($session);

                return response()->json([
                    'success' => false,
                    'code' => 'room_not_full',
                    'online' => $online,
                    'required' => $required,
                    'message' => "Sesi belum bisa dimulai: baru {$online} dari {$required} peserta (sesuai jumlah kotak frame) yang terhubung.",
                ], 422);
            }

            if (! $this->roster->allSlotsSelected($session)) {
                $selected = $this->roster->selectedSlotsCount($session);
                $required = $this->roster->capacity($session);

                return response()->json([
                    'success' => false,
                    'code' => 'slots_not_selected',
                    'selected' => $selected,
                    'required' => $required,
                    'message' => "Sesi belum bisa dimulai: pilih kotak foto terlebih dahulu pada waktu tunggu ({$selected} dari {$required} kotak terpilih).",
                ], 422);
            }

            $hostWallet = $session->host?->walletOrCreate();
            $unlockCost = max(1, (int) ($session->unlock_cost ?: 1));
            if (! $hostWallet || $hostWallet->is_frozen || $hostWallet->token_balance < $unlockCost) {
                return response()->json([
                    'success' => false,
                    'code' => 'insufficient_tokens',
                    'message' => "Host wajib memiliki minimal {$unlockCost} token untuk memulai sesi. Silakan top-up token terlebih dahulu.",
                ], 422);
            }
        }

        if ($action === 'trigger_shutter') {
            $maxTakes = max(1, (int) config('photobooth.max_takes_per_session', 10));
            $currentSeq = (int) ($roomState['shutter_seq'] ?? 0);

            if ($currentSeq >= $maxTakes) {
                return response()->json([
                    'success' => false,
                    'limit_reached' => true,
                    'max_takes' => $maxTakes,
                    'takes_used' => $currentSeq,
                    'message' => "Batas maksimal {$maxTakes} foto per sesi telah tercapai. Silakan lanjut ke pembayaran token untuk menyimpan & mengunduh hasil.",
                ], 422);
            }

            $slotNumber = (int) $request->input('slot_number', 1);
            $takeNumber = $currentSeq + 1;
            $roomState['shutter_seq'] = $takeNumber;
            $roomState['shutter_trigger'] = [
                'id' => (string) Str::uuid(),
                'slot_number' => $slotNumber,
                'take_number' => $takeNumber,
                'triggered_at' => now()->timestamp,
                // Semua peserta menjepret pada waktu server yang sama (3 detik hitung mundur + 2 detik toleransi polling)
                'fire_at_ms' => (int) round(microtime(true) * 1000) + 5000,
            ];
            $roomState['step'] = 5;

            $session->update([
                'status' => 'in_progress',
                'started_at' => $session->started_at ?? now(),
                'room_state' => $roomState,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Hitung mundur jepretan ke-#{$takeNumber} dari {$maxTakes} dimulai!",
                'shutter_trigger' => $roomState['shutter_trigger'],
                'max_takes' => $maxTakes,
                'takes_used' => $takeNumber,
                'takes_remaining' => max(0, $maxTakes - $takeNumber),
                'remaining_seconds' => $session->remainingSeconds(),
            ]);
        }

        // Default: Mulai timer 4 menit (240 detik)
        $duration = (int) $request->input('duration_seconds', 240);
        $roomState['step'] = 5;

        $session->update([
            'status' => 'in_progress',
            'duration_seconds' => $duration,
            'started_at' => now(),
            'ended_at' => null,
            'room_state' => $roomState,
        ]);

        $this->audit->log($request->user(), 'photo_session.started', $session, null, [
            'session_code' => $session->session_code,
            'duration_seconds' => $duration,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesi foto bersama dimulai! Waktu sesi 4 menit berjalan.',
            'status' => $session->status,
            'duration_seconds' => $session->duration_seconds,
            'remaining_seconds' => $session->remainingSeconds(),
            'started_at' => $session->started_at->toIso8601String(),
        ]);
    }

    /**
     * Sinkronisasi preview resolusi rendah & sinyal komunikasi suara (Tanpa menyimpan ke tabel session_photos DB sebelum bayar).
     */
    public function syncPreview(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'slot_number' => ['nullable', 'integer', 'min:1', 'max:12'],
            'take_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'live_slot' => ['nullable', 'integer', 'min:1', 'max:12'],
            'preview_data' => ['nullable', 'string'],
            'live_frame' => ['nullable', 'string'],
            'shutter_take' => ['nullable', 'integer', 'min:1', 'max:200'],
            'shutter_slot' => ['nullable', 'integer', 'min:1', 'max:12'],
            'shutter_frame' => ['nullable', 'string', 'max:3500000'],
            'fetch_shutter_take' => ['nullable', 'integer', 'min:1', 'max:200'],
            'peer_id' => ['nullable', 'string', 'max:32'],
            'peer_name' => ['nullable', 'string', 'max:60'],
            'peer_role' => ['nullable', 'string', 'in:host,partner'],
            'voice_active' => ['nullable', 'boolean'],
            'rtc_signal' => ['nullable', 'array'],
        ]);

        // Jalur cepat pertukaran foto HD sementara saat jepretan (disimpan hanya 45 detik di cache, 0 query DB)
        if (! empty($validated['shutter_take']) || ! empty($validated['fetch_shutter_take'])) {
            $take = (int) ($validated['shutter_take'] ?? $validated['fetch_shutter_take']);
            $slotsKey = "rtc_shutter_slots:{$uuid}:{$take}";
            $slotNums = Cache::get($slotsKey, []);

            if (! empty($validated['shutter_frame']) && ! empty($validated['shutter_slot'])) {
                $slotNum = (int) $validated['shutter_slot'];
                Cache::put("rtc_shutter_frame:{$uuid}:{$take}:{$slotNum}", [
                    'slot_number' => $slotNum,
                    'peer_id' => $validated['peer_id'] ?? null,
                    'frame' => $validated['shutter_frame'],
                    'at' => now()->timestamp,
                ], now()->addSeconds(45));

                if (! in_array($slotNum, $slotNums, true)) {
                    $slotNums[] = $slotNum;
                    Cache::put($slotsKey, $slotNums, now()->addSeconds(45));
                }
            }

            $shutterFrames = [];
            foreach ($slotNums as $sNum) {
                $item = Cache::get("rtc_shutter_frame:{$uuid}:{$take}:{$sNum}");
                if (is_array($item) && ! empty($item['frame'])) {
                    $shutterFrames[(string) $sNum] = $item;
                }
            }

            return response()->json([
                'success' => true,
                'stored_in_db_photos' => false,
                'shutter_take' => $take,
                'shutter_frames' => $shutterFrames,
            ]);
        }

        $needsDbUpdate = (! empty($validated['slot_number']) && ! empty($validated['preview_data']))
            || array_key_exists('voice_active', $validated)
            || ! empty($validated['rtc_signal']);

        // Jalur cepat untuk live_frame webcam: kunci per-peer di cache (0 query database & tanpa saling menimpa)
        if (! $needsDbUpdate && ! empty($validated['live_frame']) && ! empty($validated['peer_id'])) {
            $now = now()->timestamp;
            $peerId = $validated['peer_id'];
            $peersIndexKey = "rtc_live_peers:{$uuid}";
            $livePeerIds = collect(Cache::get($peersIndexKey, []))
                ->filter(fn (int $seen) => $seen >= $now - 15)
                ->all();

            $existingSelf = Cache::get("rtc_live_frame:{$uuid}:{$peerId}");
            $liveSlot = (int) ($validated['live_slot'] ?? $validated['slot_number'] ?? ($existingSelf['slot_number'] ?? 1));
            $selfFrame = [
                'peer_id' => $peerId,
                'name' => $validated['peer_name'] ?? 'Peserta',
                'role' => $validated['peer_role'] ?? 'partner',
                'slot_number' => $liveSlot,
                'frame' => $validated['live_frame'],
                'seen' => $now,
            ];

            Cache::put("rtc_live_frame:{$uuid}:{$peerId}", $selfFrame, now()->addSeconds(30));
            $livePeerIds[$peerId] = $now;
            Cache::put($peersIndexKey, $livePeerIds, now()->addMinutes(5));

            // Kembalikan hanya frame milik peserta lain agar ukuran respons hemat 50%
            $otherFrames = [];
            foreach (array_keys($livePeerIds) as $otherId) {
                if ($otherId === $peerId) {
                    continue;
                }
                $frameItem = Cache::get("rtc_live_frame:{$uuid}:{$otherId}");
                if (is_array($frameItem) && ($frameItem['seen'] ?? 0) >= $now - 15) {
                    $otherFrames[$otherId] = $frameItem;
                }
            }

            return response()->json([
                'success' => true,
                'stored_in_db_photos' => false,
                'live_frames' => $otherFrames,
            ]);
        }

        $session = PhotoSession::where('uuid', $uuid)->firstOrFail();

        $now = now()->timestamp;
        $liveFramesKey = "rtc_live_frames:{$session->uuid}";
        $liveFrames = collect(Cache::get($liveFramesKey, []))
            ->filter(fn (array $f) => ($f['seen'] ?? 0) >= $now - 15)
            ->all();

        if (! empty($validated['live_frame']) && ! empty($validated['peer_id'])) {
            $peerId = $validated['peer_id'];
            $liveSlot = (int) ($validated['live_slot'] ?? $validated['slot_number'] ?? ($liveFrames[$peerId]['slot_number'] ?? 1));
            $liveFrames[$peerId] = [
                'peer_id' => $peerId,
                'name' => $validated['peer_name'] ?? ($request->user()?->name ?? 'Peserta'),
                'role' => $validated['peer_role'] ?? (($request->user() && $request->user()->id === $session->host_id) ? 'host' : 'partner'),
                'slot_number' => $liveSlot,
                'frame' => $validated['live_frame'],
                'seen' => $now,
            ];
            Cache::put($liveFramesKey, $liveFrames, now()->addMinutes(5));
        }

        $roomState = $session->room_state ?? [];
        $shouldSaveDb = false;

        if (! empty($validated['slot_number']) && ! empty($validated['preview_data'])) {
            $slotNumber = (int) $validated['slot_number'];
            $takeNumber = (int) ($validated['take_number'] ?? (($roomState['shutter_seq'] ?? 0) ?: 1));

            $previews = $roomState['previews'] ?? [];
            $previews[(string) $slotNumber] = [
                'slot_number' => $slotNumber,
                'take_number' => $takeNumber,
                'preview_data' => $validated['preview_data'],
                'updated_at' => $now,
            ];
            $roomState['previews'] = $previews;

            // Catat setiap jepretan selama sesi 4 menit agar seluruh hasil jepretan tersimpan
            $takes = $roomState['takes'] ?? [];
            $takeKey = "take_{$takeNumber}_slot_{$slotNumber}";
            $takes[$takeKey] = [
                'take_number' => $takeNumber,
                'slot_number' => $slotNumber,
                'preview_data' => $validated['preview_data'],
                'captured_at' => $now,
            ];
            if (count($takes) > 60) {
                $takes = array_slice($takes, -60, null, true);
            }
            $roomState['takes'] = $takes;
            $shouldSaveDb = true;
        }

        if (array_key_exists('voice_active', $validated)) {
            $roomState['voice_active'] = (bool) $validated['voice_active'];
            $shouldSaveDb = true;
        }

        if (! empty($validated['rtc_signal'])) {
            $roomState['rtc_signal'] = $validated['rtc_signal'];
            $shouldSaveDb = true;
        }

        if ($shouldSaveDb) {
            $session->update(['room_state' => $roomState]);
        }

        return response()->json([
            'success' => true,
            'stored_in_db_photos' => false,
            'message' => 'Preview resolusi rendah disinkronkan (versi HD tetap di lokal perangkat sampai pembayaran selesai).',
            'room_state' => $roomState,
            'live_frames' => $liveFrames,
        ]);
    }

    /**
     * Selesaikan tahap pemotretan & masuk ke tahap Pembayaran Token (Step 6).
     */
    public function finishShoot(Request $request, string $uuid): JsonResponse
    {
        $session = PhotoSession::where('uuid', $uuid)->firstOrFail();

        if ($session->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ini sudah dihentikan oleh host.',
            ], 409);
        }

        $roomState = $session->room_state ?? [];
        $roomState['step'] = 6;

        $session->update([
            'status' => $session->is_paid ? 'completed' : 'awaiting_payment',
            'ended_at' => $session->ended_at ?? now(),
            'payment_expires_at' => $session->is_paid
                ? null
                : ($session->payment_expires_at ?? now()->addSeconds((int) config('photobooth.payment_grace_seconds', 120))),
            'room_state' => $roomState,
        ]);

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'payment_remaining_seconds' => $session->paymentDeadline() ? max(0, (int) now()->diffInSeconds($session->paymentDeadline(), false)) : null,
            'message' => 'Sesi pemotretan selesai. Selesaikan pembayaran token dalam 2 menit untuk mengunduh & menyimpan hasil HD, jika tidak sesi dihapus otomatis.',
        ]);
    }

    /**
     * Host menghentikan sesi (baik sebelum pembayaran maupun setelah pembayaran selesai).
     */
    public function stop(Request $request, PhotoSession $session): JsonResponse
    {
        $user = $request->user();
        if (! $user || ($session->host_id !== $user->id && ! $user->hasRole('superadmin'))) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya host yang dapat menghentikan sesi.',
            ], 403);
        }

        if ($session->is_paid) {
            $session->closeLiveRoom(true);

            $this->audit->log($user, 'photo_session.stopped', $session, null, [
                'session_code' => $session->session_code,
                'was_paid' => true,
            ]);

            return response()->json([
                'success' => true,
                'paid_closed' => true,
                'message' => 'Sesi bilik foto telah diselesaikan dan ditutup. Hasil foto disimpan pada akun Host selama 7 hari.',
                'redirect' => route('user.dashboard'),
            ]);
        }

        $roomState = $session->room_state ?? [];
        $roomState['stopped_by_host'] = true;

        $session->update([
            'status' => 'cancelled',
            'ended_at' => now(),
            'room_state' => $roomState,
        ]);

        $this->audit->log($user, 'photo_session.stopped', $session, null, [
            'session_code' => $session->session_code,
            'was_paid' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesi dihentikan. Seluruh peserta akan diberi tahu dan sesi dihapus otomatis.',
            'redirect' => route('frames.index'),
        ]);
    }

    /**
     * Host mengeluarkan peserta (mis. yang terputus) agar kotaknya bebas dan tidak bisa masuk lagi.
     */
    public function kickParticipant(Request $request, PhotoSession $session): JsonResponse
    {
        $user = $request->user();
        if (! $user || ($session->host_id !== $user->id && ! $user->hasRole('superadmin'))) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya host yang dapat mengeluarkan peserta.',
            ], 403);
        }

        $validated = $request->validate([
            'peer_id' => ['required', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/'],
        ]);

        $peerId = $validated['peer_id'];
        $cachedPeer = $this->roster->onlinePeers($session)[$peerId] ?? null;
        if ($cachedPeer && ($cachedPeer['user_id'] ?? null) === $session->host_id) {
            return response()->json([
                'success' => false,
                'message' => 'Host tidak dapat mengeluarkan dirinya sendiri. Gunakan tombol Hentikan Sesi.',
            ], 422);
        }

        if (! $this->roster->kick($session->fresh(), $peerId)) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta tidak ditemukan di sesi ini.',
            ], 404);
        }

        $session->refresh();

        $this->audit->log($user, 'photo_session.participant_kicked', $session, null, [
            'session_code' => $session->session_code,
            'kicked_peer_id' => $peerId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Peserta dikeluarkan dan kotaknya kini kosong.',
            'slot_assignments' => $session->slot_assignments ?? [],
            'participants' => $this->roster->participants($session),
        ]);
    }

    private function endedMessage(?string $reason): string
    {
        return match ($reason) {
            'waiting_timeout' => 'Waktu ruang tunggu habis dan sesi dihapus otomatis. Silakan buat sesi baru.',
            'payment_timeout' => 'Batas waktu pembayaran 2 menit habis dan sesi dihapus otomatis. Silakan buat sesi baru.',
            'download_timeout' => 'Waktu unduh 2 menit setelah pembayaran telah selesai. Sesi bilik ditutup otomatis dan hasil foto disimpan pada akun Host selama 7 hari.',
            'stopped_after_payment' => 'Sesi bilik foto telah ditutup oleh Host. Hasil foto disimpan pada akun Host selama 7 hari.',
            'retention_expired' => 'Masa penyimpanan hasil sesi 7 hari telah berakhir dan sesi dihapus otomatis.',
            'cancelled' => 'Sesi telah dihentikan oleh host. Silakan buat sesi baru.',
            default => 'Sesi telah berakhir. Silakan buat sesi baru.',
        };
    }

    /**
     * Step 6: Lakukan pembayaran dengan token yang dimiliki untuk membuka download & penyimpanan hasil HD bagi semua user di room.
     */
    public function payWithTokens(Request $request, string $uuid, TopupCreditService $crediting, CreatorPayoutService $payouts): JsonResponse
    {
        $session = PhotoSession::where('uuid', $uuid)->with(['host', 'frame.creator'])->firstOrFail();

        if (! $session->is_paid && ($session->status === 'cancelled' || $session->isExpired())) {
            $reason = $session->status === 'cancelled' ? 'cancelled' : $session->expiryReason();
            if ($session->isExpired()) {
                $session->purge();
            }

            return response()->json([
                'success' => false,
                'ended' => true,
                'message' => $this->endedMessage($reason),
            ], 410);
        }

        if (! $session->is_paid && in_array($session->status, ['waiting', 'ready'], true) && $session->started_at === null) {
            return response()->json([
                'success' => false,
                'session_not_started' => true,
                'message' => 'Pembayaran token hanya aktif setelah sesi dimulai.',
            ], 422);
        }

        $payer = $request->user() ?? $session->host;
        if (! $payer) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masuk terlebih dahulu untuk membayar dengan token.',
            ], 401);
        }

        // Opsi klaim token demo untuk pengujian cepat jika diminta (tetap seimbang di ledger)
        if ($request->boolean('claim_demo_tokens')) {
            DB::transaction(function () use ($payer, $session) {
                $wallet = Wallet::firstOrCreate(['user_id' => $payer->id], ['token_balance' => 0]);
                $wallet->increment('token_balance', 5);
                TokenLot::create([
                    'wallet_id' => $wallet->id,
                    'topup_id' => null,
                    'token_source' => 'BONUS',
                    'initial_tokens' => 5,
                    'remaining_tokens' => 5,
                ]);
                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => null,
                    'journal' => 'DEMO',
                    'account' => 'PROMO_EXPENSE',
                    'direction' => 'DEBIT',
                    'unit' => 'TOKEN',
                    'amount' => 5,
                    'ref_type' => 'PHOTO_SESSION',
                    'ref_id' => $session->id,
                ]);
                LedgerEntry::create([
                    'topup_id' => null,
                    'wallet_id' => $wallet->id,
                    'journal' => 'DEMO',
                    'account' => 'USER_WALLET',
                    'direction' => 'CREDIT',
                    'unit' => 'TOKEN',
                    'amount' => 5,
                    'token_source' => 'BONUS',
                    'ref_type' => 'PHOTO_SESSION',
                    'ref_id' => $session->id,
                ]);
            });
        }

        $downloadGrace = (int) config('photobooth.download_grace_seconds', 120);
        $retentionDays = (int) config('photobooth.host_retention_days', 7);

        if ($session->is_paid) {
            $wallet = Wallet::firstOrCreate(['user_id' => $payer->id], ['token_balance' => 0]);
            $dlRemaining = $session->downloadDeadline() ? max(0, (int) now()->diffInSeconds($session->downloadDeadline(), false)) : $downloadGrace;

            return response()->json([
                'success' => true,
                'already_paid' => true,
                'is_paid' => true,
                'token_balance' => (int) $wallet->token_balance,
                'download_remaining_seconds' => $dlRemaining,
                'retention_days' => $retentionDays,
                'message' => 'Sesi ini sudah dibayar. Silakan segera unduh hasil foto HD Anda.',
            ]);
        }

        $tokensRequired = max(1, (int) ($session->unlock_cost ?: 1));

        // Pastikan dompet tersedia sebelum spend
        Wallet::firstOrCreate(['user_id' => $payer->id], ['token_balance' => 0]);

        $crediting->spend($payer, $tokensRequired, 'PHOTO_SESSION', $session->id);

        $roomState = $session->room_state ?? [];
        $roomState['step'] = 7;
        $roomState['download_started_at'] = now()->timestamp;

        $session->update([
            'is_paid' => true,
            'paid_at' => now(),
            'status' => 'completed',
            'ended_at' => $session->ended_at ?? now(),
            'payment_expires_at' => null,
            'download_expires_at' => now()->addSeconds($downloadGrace),
            'expires_at' => now()->addDays($retentionDays),
            'room_state' => $roomState,
        ]);

        // Kreditkan royalti otomatis ke dompet Creator pemilik frame (jika frame milik akun Creator)
        $royaltyTokens = $payouts->creditCreatorRoyalty($session);

        $this->audit->log($payer, 'photo_session.paid', $session, ['is_paid' => false], [
            'is_paid' => true,
            'session_code' => $session->session_code,
            'tokens_spent' => $tokensRequired,
            'royalty_credited' => $royaltyTokens,
        ]);

        $wallet = Wallet::where('user_id', $payer->id)->first();

        return response()->json([
            'success' => true,
            'is_paid' => true,
            'tokens_spent' => $tokensRequired,
            'token_balance' => (int) ($wallet?->token_balance ?? 0),
            'download_remaining_seconds' => $downloadGrace,
            'retention_days' => $retentionDays,
            'message' => "Pembayaran {$tokensRequired} Token berhasil! Silakan unduh hasil foto HD dalam waktu 2 menit sebelum sesi ditutup otomatis.",
        ]);
    }

    /**
     * Step 7: Simpan foto HD / seluruh hasil jepretan selama sesi 4 menit dari perangkat lokal ke database & storage setelah pembayaran.
     */
    public function uploadPhoto(Request $request, string $uuid): JsonResponse
    {
        $session = PhotoSession::where('uuid', $uuid)->firstOrFail();

        if ($request->boolean('enforce_paid') && ! $session->is_paid) {
            return response()->json([
                'success' => false,
                'requires_payment' => true,
                'message' => 'Sesi belum dibayar. Foto disimpan di lokal perangkat terlebih dahulu dan baru dikumpulkan ke database dalam versi HD setelah pembayaran token.',
            ], 402);
        }

        $request->validate([
            'image_data' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:10240'],
            'slot_number' => ['nullable', 'integer', 'min:1'],
            'take_number' => ['nullable', 'integer', 'min:1'],
            'is_composite' => ['nullable', 'boolean'],
        ]);

        $slotNumber = (int) $request->input('slot_number', 1);
        $takeNumber = (int) $request->input('take_number', max(1, $session->current_take + 1));
        $isComposite = $request->boolean('is_composite');
        $maxTakes = max(1, (int) config('photobooth.max_takes_per_session', 10));

        if ($isComposite) {
            $alreadyExists = SessionPhoto::where('photo_session_id', $session->id)
                ->where('take_number', $takeNumber)
                ->where('file_path', 'like', '%hd_strip%')
                ->exists();

            if (! $alreadyExists) {
                $existingCompositeCount = SessionPhoto::where('photo_session_id', $session->id)
                    ->where('file_path', 'like', '%hd_strip%')
                    ->count();

                if ($existingCompositeCount >= $maxTakes) {
                    return response()->json([
                        'success' => false,
                        'limit_reached' => true,
                        'max_takes' => $maxTakes,
                        'message' => "Batas maksimal {$maxTakes} foto per sesi telah tercapai.",
                    ], 422);
                }
            }
        }

        $sessionsDisk = (string) config('filesystems.sessions_disk', 'public');
        $filePath = null;

        $maxBytes = 2 * 1024 * 1024; // Maks 2 MB per foto HD (kompres otomatis jika melebihi)

        if ($request->hasFile('photo')) {
            $uploaded = $request->file('photo');
            $rawBinary = @file_get_contents($uploaded->getRealPath());
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'jpg');

            if ($rawBinary !== false && strlen($rawBinary) > $maxBytes) {
                [$compressed, $finalExt] = $this->compressImageBinaryToMaxBytes($rawBinary, $ext, $maxBytes);
                $prefix = $isComposite ? "hd_strip_take{$takeNumber}" : "hd_slot{$slotNumber}_take{$takeNumber}";
                $fileName = "sessions/{$session->uuid}/{$prefix}_".Str::random(8).".{$finalExt}";
                Storage::disk($sessionsDisk)->put($fileName, $compressed);
                $filePath = $fileName;
            } else {
                $filePath = $uploaded->store("sessions/{$session->uuid}", $sessionsDisk);
            }
        } elseif ($request->filled('image_data')) {
            $dataUrl = $request->input('image_data');
            if (preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $type)) {
                $data = substr($dataUrl, strpos($dataUrl, ',') + 1);
                $type = strtolower($type[1]);
                if ($type === 'jpeg') {
                    $type = 'jpg';
                }
                $data = base64_decode($data);

                if ($data !== false) {
                    if (strlen($data) > $maxBytes) {
                        [$data, $type] = $this->compressImageBinaryToMaxBytes($data, $type, $maxBytes);
                    }
                    $prefix = $isComposite ? "hd_strip_take{$takeNumber}" : "hd_slot{$slotNumber}_take{$takeNumber}";
                    $fileName = "sessions/{$session->uuid}/{$prefix}_".Str::random(8).".{$type}";
                    Storage::disk($sessionsDisk)->put($fileName, $data);
                    $filePath = $fileName;
                }
            }
        }

        if (! $filePath) {
            return response()->json([
                'success' => false,
                'message' => 'Gambar tidak valid atau gagal diproses.',
            ], 422);
        }

        $sessionPhoto = SessionPhoto::create([
            'photo_session_id' => $session->id,
            'user_id' => $request->user()?->id,
            'file_path' => $filePath,
            'slot_number' => $slotNumber,
            'take_number' => $takeNumber,
        ]);

        if ($takeNumber > $session->current_take) {
            $session->update(['current_take' => $takeNumber]);
        } else {
            $session->increment('current_take');
        }
        $session->flushLiveCache();

        $url = $sessionPhoto->url;

        if ($isComposite) {
            $roomState = $session->room_state ?? [];
            $roomState['hd_composite_url'] = $url;
            $roomState['step'] = 8;
            $session->update(['room_state' => $roomState]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto versi HD berhasil dikumpulkan dan disimpan ke database bilik.',
            'photo' => $sessionPhoto,
            'url' => $url,
        ]);
    }

    /**
     * Masuk ke bilik foto melalui kode ruangan SF-XXXXX (Form Gabung).
     */
    public function join(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $code = strtoupper(trim($request->input('code')));
        $session = $this->findJoinableSession($code);

        if (! $session) {
            return redirect()->back()->withErrors([
                'code' => "Kode ruangan \"{$code}\" tidak ditemukan atau sesi sudah kadaluarsa.",
            ]);
        }

        return redirect()->route('user.sessions.show', $session->uuid);
    }

    /**
     * Masuk ke bilik foto melalui URL tautan langsung /room/{code}.
     */
    public function joinByCode(string $code): RedirectResponse
    {
        $session = $this->findJoinableSession(strtoupper(trim($code)));

        abort_unless($session, 404);

        return redirect()->route('user.sessions.show', $session->uuid);
    }

    /**
     * Cari sesi aktif berdasarkan kode; sesi yang sudah kedaluwarsa atau ruang live-nya sudah ditutup dianggap tidak ada.
     */
    private function findJoinableSession(string $code): ?PhotoSession
    {
        $session = PhotoSession::where('session_code', $code)->active()->first();

        if (! $session) {
            return null;
        }

        if ($session->isExpired()) {
            $session->purge();

            return null;
        }

        if ($session->isLiveRoomClosed()) {
            if ($session->is_paid && ! ($session->room_state['room_closed'] ?? false)) {
                $session->closeLiveRoom(false);
            }

            return null;
        }

        return $session;
    }

    /**
     * Hapus sesi bilik foto aktif beserta seluruh foto yang ada di dalamnya secara permanen.
     */
    public function destroy(Request $request, PhotoSession $session): RedirectResponse
    {
        if ($session->host_id !== $request->user()->id && ! $request->user()->hasRole('superadmin')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus sesi bilik foto ini.');
        }

        $sessionTitle = $session->title;
        $before = [
            'id' => $session->id,
            'session_code' => $session->session_code,
            'title' => $sessionTitle,
            'is_paid' => (bool) $session->is_paid,
        ];

        $session->purge();

        $this->audit->log($request->user(), 'photo_session.deleted', null, $before, null);

        return redirect()->route('user.dashboard')
            ->with('success', "Bilik foto \"{$sessionTitle}\" dan seluruh data fotonya berhasil dihapus secara permanen dari sistem.");
    }

    /**
     * Kompres otomatis gambar HD agar ukurannya tidak melebihi batas (default 2 MB).
     *
     * @return array{0: string, 1: string}
     */
    private function compressImageBinaryToMaxBytes(string $binary, string $extension, int $maxBytes = 2097152): array
    {
        if (strlen($binary) <= $maxBytes || ! function_exists('imagecreatefromstring')) {
            return [$binary, $extension];
        }

        $src = @imagecreatefromstring($binary);
        if (! $src instanceof \GdImage) {
            return [$binary, $extension];
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $best = $binary;

        $encodeJpeg = static function (\GdImage $img, int $quality): string {
            ob_start();
            imagejpeg($img, null, $quality);

            return (string) ob_get_clean();
        };

        // 1. Pertahankan resolusi HD penuh terlebih dahulu sambil menurunkan kualitas JPEG bertahap
        foreach ([92, 86, 80, 72, 64] as $quality) {
            $encoded = $encodeJpeg($src, $quality);
            if ($encoded !== '') {
                $best = $encoded;
                if (strlen($encoded) <= $maxBytes) {
                    imagedestroy($src);

                    return [$encoded, 'jpg'];
                }
            }
        }

        // 2. Jika masih > 2 MB (mis. foto ultra-high-res), turunkan dimensi bertahap
        foreach ([0.85, 0.72, 0.60, 0.48] as $scale) {
            $tw = max(320, (int) round($origW * $scale));
            $th = max(320, (int) round($origH * $scale));
            $resized = imagecreatetruecolor($tw, $th);
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $tw, $th, $origW, $origH);

            foreach ([84, 76, 68] as $quality) {
                $encoded = $encodeJpeg($resized, $quality);
                if ($encoded !== '') {
                    $best = $encoded;
                    if (strlen($encoded) <= $maxBytes) {
                        imagedestroy($resized);
                        imagedestroy($src);

                        return [$encoded, 'jpg'];
                    }
                }
            }

            imagedestroy($resized);
        }

        imagedestroy($src);

        return [$best, 'jpg'];
    }
}
