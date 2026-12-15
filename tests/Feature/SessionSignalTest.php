<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Frame;
use App\Models\PhotoSession;
use App\Models\Role;
use App\Models\SessionSignal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionSignalTest extends TestCase
{
    use RefreshDatabase;

    private const PEER_A = 'peeraaaa1111';

    private const PEER_B = 'peerbbbb2222';

    private const PEER_C = 'peercccc3333';

    private User $host;

    private PhotoSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $userRole = Role::firstOrCreate(
            ['slug' => RoleSlug::User->value],
            ['name' => 'User', 'is_default' => true]
        );

        $this->host = User::factory()->create(['role_id' => $userRole->id, 'is_active' => true]);

        $frame = Frame::create([
            'creator_id' => $this->host->id,
            'title' => 'Duo Live Frame',
            'slug' => 'duo-live-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/duo.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 1,
            'is_active' => true,
        ]);

        $this->session = PhotoSession::create([
            'host_id' => $this->host->id,
            'frame_id' => $frame->id,
            'title' => 'Sesi Live Bareng',
            'session_code' => 'SF-LIVE1',
            'status' => 'ready',
        ]);
    }

    private function pollUrl(string $peer, int $after = 0): string
    {
        return route('user.sessions.signals.poll', $this->session->uuid).'?peer='.$peer.'&after='.$after;
    }

    public function test_peers_see_each_other_after_polling(): void
    {
        $this->getJson($this->pollUrl(self::PEER_A))
            ->assertOk()
            ->assertJsonPath('peers', []);

        $this->getJson($this->pollUrl(self::PEER_B))
            ->assertOk()
            ->assertJsonCount(1, 'peers')
            ->assertJsonPath('peers.0.id', self::PEER_A);

        $this->getJson($this->pollUrl(self::PEER_A))
            ->assertJsonPath('peers.0.id', self::PEER_B);
    }

    public function test_room_rejects_participants_beyond_frame_slot_count(): void
    {
        $this->getJson($this->pollUrl(self::PEER_A))->assertOk();
        $this->getJson($this->pollUrl(self::PEER_B))->assertOk();

        $this->getJson($this->pollUrl(self::PEER_C))
            ->assertStatus(409)
            ->assertJson(['full' => true, 'capacity' => 2]);

        // Peserta yang sudah ada tetap bisa polling ulang
        $this->getJson($this->pollUrl(self::PEER_A))->assertOk();
    }

    public function test_signal_is_delivered_only_to_target_peer_and_only_once(): void
    {
        $offer = ['type' => 'offer', 'sdp' => 'v=0 dummy'];

        $this->postJson(route('user.sessions.signals.send', $this->session->uuid), [
            'from' => self::PEER_A,
            'to' => self::PEER_B,
            'type' => 'offer',
            'payload' => $offer,
        ])->assertOk();

        $this->getJson($this->pollUrl(self::PEER_C))->assertJsonCount(0, 'signals');

        $response = $this->getJson($this->pollUrl(self::PEER_B));
        $response->assertJsonCount(1, 'signals')
            ->assertJsonPath('signals.0.from_peer', self::PEER_A)
            ->assertJsonPath('signals.0.type', 'offer')
            ->assertJsonPath('signals.0.payload.sdp', 'v=0 dummy');

        $lastId = $response->json('signals.0.id');
        $this->getJson($this->pollUrl(self::PEER_B, $lastId))->assertJsonCount(0, 'signals');
    }

    public function test_signal_rejects_invalid_type_and_self_target(): void
    {
        $url = route('user.sessions.signals.send', $this->session->uuid);

        $this->postJson($url, [
            'from' => self::PEER_A,
            'to' => self::PEER_B,
            'type' => 'script',
            'payload' => ['x' => 1],
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->postJson($url, [
            'from' => self::PEER_A,
            'to' => self::PEER_A,
            'type' => 'offer',
            'payload' => ['x' => 1],
        ])->assertUnprocessable()->assertJsonValidationErrors('to');

        $this->assertDatabaseCount('session_signals', 0);
    }

    public function test_stale_signals_are_pruned_when_new_signal_is_sent(): void
    {
        $old = SessionSignal::create([
            'photo_session_id' => $this->session->id,
            'from_peer' => self::PEER_A,
            'to_peer' => self::PEER_B,
            'type' => 'ice',
            'payload' => ['candidate' => 'old'],
        ]);
        $old->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $this->postJson(route('user.sessions.signals.send', $this->session->uuid), [
            'from' => self::PEER_A,
            'to' => self::PEER_B,
            'type' => 'ice',
            'payload' => ['candidate' => 'fresh'],
        ])->assertOk();

        $this->assertDatabaseMissing('session_signals', ['id' => $old->id]);
        $this->assertDatabaseCount('session_signals', 1);
    }

    public function test_each_participant_claims_own_slot_and_cannot_take_anothers(): void
    {
        $claimUrl = route('user.sessions.claim-slot', $this->session->uuid);

        $this->postJson($claimUrl, ['slot_number' => 1, 'owner_peer' => self::PEER_A, 'owner_name' => 'Ayu'])
            ->assertOk();

        $this->postJson($claimUrl, ['slot_number' => 1, 'owner_peer' => self::PEER_B, 'owner_name' => 'Budi'])
            ->assertStatus(409)
            ->assertJson(['success' => false]);

        $this->postJson($claimUrl, ['slot_number' => 2, 'owner_peer' => self::PEER_B, 'owner_name' => 'Budi'])
            ->assertOk();

        // Pindah kotak melepaskan kotak lama milik peserta yang sama
        $this->postJson($claimUrl, ['slot_number' => 2, 'owner_peer' => self::PEER_A, 'owner_name' => 'Ayu'])
            ->assertStatus(409);

        $assignments = $this->session->fresh()->slot_assignments;
        $this->assertSame(self::PEER_A, $assignments['1']['owner_peer']);
        $this->assertSame(self::PEER_B, $assignments['2']['owner_peer']);
    }

    public function test_host_shutter_trigger_carries_server_fire_time_for_synchronized_capture(): void
    {
        $this->host->walletOrCreate()->update(['token_balance' => 5]);
        $this->getJson($this->pollUrl(self::PEER_A))->assertOk();
        $this->getJson($this->pollUrl(self::PEER_B))->assertOk();

        $before = (int) round(microtime(true) * 1000);

        $this->actingAs($this->host)->postJson(route('user.sessions.start', $this->session->uuid), [
            'action' => 'trigger_shutter',
            'slot_number' => 1,
        ])->assertOk();

        $trigger = $this->session->fresh()->room_state['shutter_trigger'];
        $this->assertGreaterThanOrEqual($before + 5000, $trigger['fire_at_ms']);

        $this->getJson(route('user.sessions.state', $this->session->uuid))
            ->assertOk()
            ->assertJsonPath('room_state.shutter_trigger.fire_at_ms', $trigger['fire_at_ms'])
            ->assertJsonStructure(['server_time_ms']);
    }

    public function test_signal_sent_after_empty_poll_is_immediately_delivered(): void
    {
        // Peer B polling terlebih dahulu saat belum ada sinyal (mengisi cache rtc_signal_max = 0)
        $this->getJson($this->pollUrl(self::PEER_B))
            ->assertOk()
            ->assertJsonCount(0, 'signals');

        // Peer A mengirim WebRTC offer setelahnya
        $this->postJson(route('user.sessions.signals.send', $this->session->uuid), [
            'from' => self::PEER_A,
            'to' => self::PEER_B,
            'type' => 'offer',
            'payload' => ['type' => 'offer', 'sdp' => 'v=0 realtime-fix'],
        ])->assertOk();

        // Poll berikutnya oleh Peer B HARUS langsung menerima offer (tidak tertahan cache 10 menit)
        $this->getJson($this->pollUrl(self::PEER_B))
            ->assertOk()
            ->assertJsonCount(1, 'signals')
            ->assertJsonPath('signals.0.type', 'offer')
            ->assertJsonPath('signals.0.payload.sdp', 'v=0 realtime-fix');
    }

    public function test_transient_shutter_hd_exchange_uses_cache_without_db_writes(): void
    {
        $syncUrl = route('user.sessions.sync-preview', $this->session->uuid);

        $this->postJson($syncUrl, [
            'peer_id' => self::PEER_A,
            'shutter_take' => 1,
            'shutter_slot' => 1,
            'shutter_frame' => 'data:image/jpeg;base64,/9j/peerA',
        ])->assertOk()
            ->assertJsonPath('stored_in_db_photos', false)
            ->assertJsonPath('shutter_frames.1.frame', 'data:image/jpeg;base64,/9j/peerA');

        $this->postJson($syncUrl, [
            'peer_id' => self::PEER_B,
            'shutter_take' => 1,
            'shutter_slot' => 2,
            'shutter_frame' => 'data:image/jpeg;base64,/9j/peerB',
        ])->assertOk()
            ->assertJsonPath('shutter_frames.1.frame', 'data:image/jpeg;base64,/9j/peerA')
            ->assertJsonPath('shutter_frames.2.frame', 'data:image/jpeg;base64,/9j/peerB');

        $this->assertDatabaseCount('session_photos', 0);
    }
}
