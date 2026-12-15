<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PhotoSession;
use App\Models\SessionSignal;
use App\Models\User;
use App\Services\Session\RoomRoster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SessionSignalController extends Controller
{
    public function __construct(private RoomRoster $roster) {}

    /**
     * Polling signaling: daftarkan kehadiran peer, kembalikan peserta aktif lain
     * dan pesan WebRTC baru yang ditujukan ke peer ini.
     */
    public function poll(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'peer' => ['required', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/'],
            'prev_peer' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/'],
            'slot' => ['nullable', 'integer', 'min:1', 'max:12'],
            'after' => ['nullable', 'integer', 'min:0'],
            'has_rtc_video' => ['nullable', 'boolean'],
        ]);

        $session = PhotoSession::cachedForLive($uuid);
        abort_unless($session !== null, 404);

        $peerId = $validated['peer'];
        $prevPeerId = $validated['prev_peer'] ?? null;
        $slot = isset($validated['slot']) ? (int) $validated['slot'] : null;
        $capacity = max(1, (int) ($session->frame?->slot_count ?: 2));

        if (in_array($session->status, ['cancelled'], true) || $session->isExpired() || $session->isLiveRoomClosed()) {
            if ($session->is_paid && ! ($session->room_state['room_closed'] ?? false) && $session->isLiveRoomClosed()) {
                $session->closeLiveRoom(false);
            }

            return response()->json([
                'success' => false,
                'ended' => true,
                'message' => $session->is_paid
                    ? 'Waktu unduh 2 menit telah selesai. Ruang bilik ditutup dan hasil disimpan pada akun Host selama 7 hari.'
                    : 'Sesi ini sudah berakhir atau dihentikan.',
            ], 410);
        }

        // Ambil user_id & nama dari sesi/cache tanpa query users/roles di setiap poll
        $guard = auth()->guard('web');
        $rawUserId = $guard->hasUser()
            ? $guard->id()
            : ($request->hasSession() ? $request->session()->get($guard->getName()) : null);
        $userId = is_numeric($rawUserId) ? (int) $rawUserId : null;
        $userName = $guard->hasUser()
            ? ($guard->user()?->name ?? 'Tamu')
            : ($userId !== null
                ? Cache::remember("user_display_name:{$userId}", now()->addHours(2), fn () => (string) (User::whereKey($userId)->value('name') ?? 'Peserta'))
                : 'Tamu');

        if ($this->roster->isKicked($session, $peerId, $prevPeerId, $userId)) {
            return response()->json([
                'success' => false,
                'kicked' => true,
                'message' => 'Anda dikeluarkan dari sesi oleh host.',
            ], 403);
        }

        $peers = $this->registerPeer($session, $peerId, $userName, $capacity, $prevPeerId, $slot, $userId);

        if ($peers === null) {
            return response()->json([
                'success' => false,
                'full' => true,
                'capacity' => $capacity,
                'message' => "Room penuh. Frame ini hanya untuk {$capacity} orang.",
            ], 409);
        }

        $afterId = (int) ($validated['after'] ?? 0);
        $sigMaxKey = "rtc_signal_max:{$session->id}:{$peerId}";
        $cachedMaxId = Cache::get($sigMaxKey);

        if ($cachedMaxId !== null && (int) $cachedMaxId <= $afterId) {
            $signals = collect();
        } else {
            $signals = SessionSignal::where('photo_session_id', $session->id)
                ->where('to_peer', $peerId)
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(100)
                ->get(['id', 'from_peer', 'type', 'payload']);

            $maxFound = (int) ($signals->last()?->id ?? $afterId);
            Cache::put($sigMaxKey, max((int) ($cachedMaxId ?? 0), $maxFound), now()->addMinutes(10));
        }

        $skipLiveFrames = (bool) ($validated['has_rtc_video'] ?? false);
        $legacyLiveFrames = $skipLiveFrames ? [] : Cache::get("rtc_live_frames:{$session->uuid}", []);

        return response()->json([
            'success' => true,
            'capacity' => $capacity,
            'server_time_ms' => (int) round(microtime(true) * 1000),
            'peers' => collect($peers)
                ->except($peerId)
                ->map(function (array $peer, string $id) use ($skipLiveFrames, $session, $legacyLiveFrames) {
                    $peerFrame = $skipLiveFrames
                        ? null
                        : (Cache::get("rtc_live_frame:{$session->uuid}:{$id}") ?? ($legacyLiveFrames[$id] ?? null));

                    return [
                        'id' => $id,
                        'name' => $peer['name'],
                        'slot' => $peer['slot'] ?? ($peerFrame['slot_number'] ?? null),
                        'live_frame' => $skipLiveFrames ? null : ($peerFrame['frame'] ?? null),
                    ];
                })
                ->values(),
            'signals' => $signals,
        ]);
    }

    /**
     * Kirim pesan signaling (offer / answer / ice) ke satu peer tujuan.
     */
    public function send(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/'],
            'to' => ['required', 'string', 'regex:/^[A-Za-z0-9]{8,32}$/', 'different:from'],
            'type' => ['required', 'in:offer,answer,ice'],
            'payload' => ['required', 'array'],
        ]);

        $session = PhotoSession::cachedForLive($uuid);
        abort_unless($session !== null, 404);

        // Throttle pembersihan sinyal lama (maks 1x/menit) agar tidak memblokir pengiriman ICE candidate
        if (Cache::add("rtc_signal_cleanup:{$session->id}", true, 60)) {
            SessionSignal::where('photo_session_id', $session->id)
                ->where('created_at', '<', now()->subMinutes(5))
                ->delete();
        }

        $signal = SessionSignal::create([
            'photo_session_id' => $session->id,
            'from_peer' => $validated['from'],
            'to_peer' => $validated['to'],
            'type' => $validated['type'],
            'payload' => $validated['payload'],
        ]);

        // Segera perbarui cache max signal ID untuk peer tujuan agar poll berikutnya langsung menerima offer/answer/ICE
        $toMaxKey = "rtc_signal_max:{$session->id}:{$validated['to']}";
        Cache::put($toMaxKey, max((int) Cache::get($toMaxKey, 0), (int) $signal->id), now()->addMinutes(10));

        return response()->json(['success' => true, 'id' => $signal->id]);
    }

    /**
     * Catat peer aktif di cache. Mengembalikan null bila room sudah penuh
     * (jumlah peserta tidak boleh melebihi jumlah kotak pada frame).
     *
     * @return array<string, array{name: string, seen: int, slot: int|null, user_id: int|null}>|null
     */
    private function registerPeer(PhotoSession $session, string $peerId, string $name, int $capacity, ?string $prevPeerId = null, ?int $slot = null, ?int $userId = null): ?array
    {
        $key = RoomRoster::peersKey($session);

        return Cache::lock("{$key}:lock", 3)->block(2, function () use ($key, $peerId, $name, $capacity, $prevPeerId, $slot, $userId) {
            $now = now()->timestamp;

            $peers = collect(Cache::get($key, []))
                ->filter(fn (array $peer) => $peer['seen'] >= $now - RoomRoster::peerTtl())
                ->all();

            if ($prevPeerId && $prevPeerId !== $peerId) {
                unset($peers[$prevPeerId]);
            }

            if (! isset($peers[$peerId]) && count($peers) >= $capacity) {
                // Jika melebihi kapasitas karena tab lama belum kadaluarsa, geser peer paling lama yang tidak aktif
                $oldestPeerId = collect($peers)->sortBy('seen')->keys()->first();
                if ($oldestPeerId && ($now - $peers[$oldestPeerId]['seen']) >= 3) {
                    unset($peers[$oldestPeerId]);
                } else {
                    return null;
                }
            }

            $existingSlot = $peers[$peerId]['slot'] ?? null;
            $peers[$peerId] = [
                'name' => mb_substr($name, 0, 40),
                'slot' => $slot ?? $existingSlot,
                'user_id' => $userId,
                'seen' => $now,
            ];
            Cache::put($key, $peers, now()->addMinutes(10));

            return $peers;
        });
    }
}
