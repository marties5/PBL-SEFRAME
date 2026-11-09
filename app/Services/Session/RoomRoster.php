<?php

namespace App\Services\Session;

use App\Models\PhotoSession;
use Illuminate\Support\Facades\Cache;

/**
 * Daftar peserta ruangan (kehadiran peer di cache), blokir peserta yang dikeluarkan host,
 * dan pembersihan kotak milik peserta yang terputus.
 */
class RoomRoster
{
    public static function peersKey(PhotoSession $session): string
    {
        return "rtc_peers:{$session->uuid}";
    }

    public static function kickedKey(PhotoSession $session): string
    {
        return "rtc_kicked:{$session->uuid}";
    }

    public static function peerTtl(): int
    {
        return (int) config('photobooth.peer_ttl_seconds', 12);
    }

    /**
     * Peserta yang masih terhubung (mengirim sinyal dalam batas TTL).
     *
     * @return array<string, array{name: string, slot: int|null, user_id: int|null, seen: int}>
     */
    public function onlinePeers(PhotoSession $session): array
    {
        $threshold = now()->timestamp - self::peerTtl();

        return collect(Cache::get(self::peersKey($session), []))
            ->filter(fn (array $peer) => ($peer['seen'] ?? 0) >= $threshold)
            ->all();
    }

    public function capacity(PhotoSession $session): int
    {
        return max(1, (int) ($session->frame?->slot_count ?: 2));
    }

    public function isFull(PhotoSession $session): bool
    {
        return count($this->onlinePeers($session)) >= $this->capacity($session);
    }

    /**
     * Jumlah kotak foto (1..capacity) yang sudah dipilih peserta pada waktu tunggu / sesi.
     */
    public function selectedSlotsCount(PhotoSession $session): int
    {
        $capacity = $this->capacity($session);
        $assignments = $session->slot_assignments ?? [];
        $online = $this->onlinePeers($session);

        if (empty($assignments)) {
            return min($capacity, count($online));
        }

        $onlineSlots = collect($online)
            ->pluck('slot')
            ->filter(fn ($s) => is_int($s) || (is_numeric($s) && (int) $s >= 1))
            ->map(fn ($s) => (int) $s)
            ->all();

        $selected = 0;
        for ($slot = 1; $slot <= $capacity; $slot++) {
            $item = $assignments[(string) $slot] ?? null;
            $hasAssignedPeer = ! empty($item['owner_peer']) || ! empty($item['claimed']);
            $hasOnlineSlot = in_array($slot, $onlineSlots, true);

            if ($hasAssignedPeer || $hasOnlineSlot) {
                $selected++;
            }
        }

        return $selected;
    }

    /**
     * Apakah seluruh kotak foto pada frame sudah dipilih peserta sebelum sesi dimulai.
     */
    public function allSlotsSelected(PhotoSession $session): bool
    {
        return $this->selectedSlotsCount($session) >= $this->capacity($session);
    }

    /**
     * Susunan peserta per kotak frame + peserta tanpa kotak, lengkap dengan status koneksi.
     *
     * @return list<array{slot: int|null, name: string, peer_id: string|null, online: bool, is_host: bool}>
     */
    public function participants(PhotoSession $session): array
    {
        $online = $this->onlinePeers($session);
        $assignments = $session->slot_assignments ?? [];
        $listed = [];
        $rows = [];

        for ($slot = 1; $slot <= $this->capacity($session); $slot++) {
            $assignment = $assignments[(string) $slot] ?? null;
            $peerId = $assignment['owner_peer'] ?? null;

            if (! $peerId) {
                continue;
            }

            $listed[$peerId] = true;
            $rows[] = [
                'slot' => $slot,
                'name' => $assignment['owner_name'] ?? "Peserta Kotak #{$slot}",
                'peer_id' => $peerId,
                'online' => isset($online[$peerId]),
                'is_host' => ($online[$peerId]['user_id'] ?? null) !== null && ($online[$peerId]['user_id'] === $session->host_id),
            ];
        }

        foreach ($online as $peerId => $peer) {
            if (isset($listed[$peerId])) {
                continue;
            }

            $rows[] = [
                'slot' => $peer['slot'] ?? null,
                'name' => $peer['name'],
                'peer_id' => $peerId,
                'online' => true,
                'is_host' => ($peer['user_id'] ?? null) !== null && $peer['user_id'] === $session->host_id,
            ];
        }

        return $rows;
    }

    /**
     * Keluarkan peserta (terputus maupun online): bebaskan kotaknya, hapus kehadiran & live frame,
     * lalu blokir peer/user tersebut agar tidak bisa langsung masuk lagi.
     */
    public function kick(PhotoSession $session, string $peerId): bool
    {
        $assignments = $session->slot_assignments ?? [];
        $peers = Cache::get(self::peersKey($session), []);
        $found = isset($peers[$peerId]);
        $userId = $peers[$peerId]['user_id'] ?? null;

        foreach ($assignments as $slot => $assignment) {
            if (($assignment['owner_peer'] ?? null) !== $peerId) {
                continue;
            }

            $found = true;
            $slotNumber = (int) $slot;
            $assignments[$slot] = [
                'slot_number' => $slotNumber,
                'owner_role' => $slotNumber === 1 ? 'host' : 'partner',
                'owner_name' => $slotNumber === 1
                    ? ($session->host?->name ?? 'Host')
                    : ($slotNumber === 2 ? 'Partner (Undangan)' : "Peserta Kotak #{$slotNumber}"),
                'claimed' => false,
            ];
        }

        if (! $found) {
            return false;
        }

        $session->update(['slot_assignments' => $assignments]);

        unset($peers[$peerId]);
        Cache::put(self::peersKey($session), $peers, now()->addMinutes(10));

        $liveKey = "rtc_live_frames:{$session->uuid}";
        $liveFrames = Cache::get($liveKey, []);
        unset($liveFrames[$peerId]);
        Cache::put($liveKey, $liveFrames, now()->addMinutes(5));

        $kicked = Cache::get(self::kickedKey($session), ['peers' => [], 'users' => []]);
        $kicked['peers'][$peerId] = now()->timestamp;
        if ($userId) {
            $kicked['users'][$userId] = now()->timestamp;
        }
        Cache::put(self::kickedKey($session), $kicked, now()->addHours(3));

        return true;
    }

    public function isKicked(PhotoSession $session, ?string $peerId, ?string $prevPeerId = null, ?int $userId = null): bool
    {
        $kicked = Cache::get(self::kickedKey($session), ['peers' => [], 'users' => []]);

        foreach ([$peerId, $prevPeerId] as $candidate) {
            if ($candidate && isset($kicked['peers'][$candidate])) {
                if ($peerId && ! isset($kicked['peers'][$peerId])) {
                    $kicked['peers'][$peerId] = now()->timestamp;
                    Cache::put(self::kickedKey($session), $kicked, now()->addHours(3));
                }

                return true;
            }
        }

        return $userId !== null && isset($kicked['users'][$userId]);
    }

    public function isUserKicked(PhotoSession $session, ?int $userId): bool
    {
        return $userId !== null && $this->isKicked($session, null, null, $userId);
    }
}
