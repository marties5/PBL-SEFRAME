<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Frame;
use App\Models\LedgerEntry;
use App\Models\PhotoSession;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SessionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const PEER_HOST = 'peerhost0001';

    private const PEER_GUEST = 'peerguest002';

    private User $host;

    private User $guestUser;

    private Frame $frame;

    protected function setUp(): void
    {
        parent::setUp();

        $userRole = Role::firstOrCreate(
            ['slug' => RoleSlug::User->value],
            ['name' => 'User', 'is_default' => true]
        );

        $this->host = User::factory()->create(['role_id' => $userRole->id, 'is_active' => true]);
        $this->guestUser = User::factory()->create(['role_id' => $userRole->id, 'is_active' => true]);

        $this->frame = Frame::create([
            'creator_id' => $this->host->id,
            'title' => 'Duo Lifecycle Frame',
            'slug' => 'duo-lifecycle-frame',
            'aspect_ratio' => '2:3',
            'overlay_path' => 'frames/duo.png',
            'layout_config' => ['canvas' => ['width' => 800, 'height' => 1200], 'slots' => []],
            'slot_count' => 2,
            'price_points' => 1,
            'is_active' => true,
        ]);
    }

    private function makeSession(array $attributes = []): PhotoSession
    {
        return PhotoSession::create(array_merge([
            'host_id' => $this->host->id,
            'frame_id' => $this->frame->id,
            'title' => 'Sesi Lifecycle',
            'status' => 'ready',
        ], $attributes));
    }

    /**
     * @param  list<string>  $peerIds
     */
    private function putOnlinePeers(PhotoSession $session, array $peerIds): void
    {
        $peers = [];
        foreach ($peerIds as $index => $peerId) {
            $peers[$peerId] = [
                'name' => 'Peserta '.($index + 1),
                'slot' => $index + 1,
                'user_id' => null,
                'seen' => now()->timestamp,
            ];
        }

        Cache::put("rtc_peers:{$session->uuid}", $peers, now()->addMinutes(10));
    }

    public function test_new_user_registration_grants_three_free_trial_tokens(): void
    {
        $this->post(route('register'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'password-rahasia-123',
            'password_confirmation' => 'password-rahasia-123',
            'role' => 'user',
        ])->assertRedirect();

        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $wallet = Wallet::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(3, $wallet->token_balance);
        $this->assertSame(3, (int) $wallet->lots()->sum('remaining_tokens'));
        $this->assertSame(3, (int) LedgerEntry::where('wallet_id', $wallet->id)->where('direction', 'CREDIT')->sum('amount'));
    }

    public function test_user_without_tokens_cannot_create_a_session(): void
    {
        $this->actingAs($this->host)
            ->from(route('frames.index'))
            ->post(route('user.sessions.store'), ['frame_id' => $this->frame->id])
            ->assertRedirect(route('frames.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('photo_sessions', 0);
    }

    public function test_session_creation_sets_five_minute_waiting_deadline(): void
    {
        $this->host->walletOrCreate()->update(['token_balance' => 3]);

        $this->actingAs($this->host)->post(route('user.sessions.store'), ['frame_id' => $this->frame->id]);

        $session = PhotoSession::firstOrFail();
        $this->assertEqualsWithDelta(300, now()->diffInSeconds($session->waiting_expires_at, false), 3);
    }

    public function test_session_cannot_start_until_every_frame_slot_has_a_connected_participant(): void
    {
        $this->host->walletOrCreate()->update(['token_balance' => 3]);
        $session = $this->makeSession();
        $url = route('user.sessions.start', $session->uuid);

        $this->putOnlinePeers($session, [self::PEER_HOST]);
        $this->actingAs($this->host)->postJson($url, ['action' => 'start_timer'])
            ->assertStatus(422)
            ->assertJson(['code' => 'room_not_full', 'online' => 1, 'required' => 2]);
        $this->assertNull($session->fresh()->started_at);

        $this->putOnlinePeers($session, [self::PEER_HOST, self::PEER_GUEST]);
        $this->actingAs($this->host)->postJson($url, ['action' => 'start_timer'])
            ->assertOk()
            ->assertJson(['success' => true, 'status' => 'in_progress']);
    }

    public function test_host_without_tokens_cannot_start_even_when_room_is_full(): void
    {
        $session = $this->makeSession();
        $this->putOnlinePeers($session, [self::PEER_HOST, self::PEER_GUEST]);

        $this->actingAs($this->host)->postJson(route('user.sessions.start', $session->uuid), ['action' => 'start_timer'])
            ->assertStatus(422)
            ->assertJson(['code' => 'insufficient_tokens']);
    }

    public function test_host_can_stop_session_and_participants_see_cancelled_state_before_cleanup(): void
    {
        $session = $this->makeSession(['status' => 'in_progress', 'started_at' => now()]);

        $this->actingAs($this->guestUser)->postJson(route('user.sessions.stop', $session->uuid))->assertForbidden();

        $this->actingAs($this->host)->postJson(route('user.sessions.stop', $session->uuid))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->getJson(route('user.sessions.state', $session->uuid))
            ->assertOk()
            ->assertJsonPath('status', 'cancelled');

        $this->artisan('sessions:cleanup')->assertSuccessful();
        $this->assertDatabaseHas('photo_sessions', ['id' => $session->id]);

        $this->travel(2)->minutes();
        $this->artisan('sessions:cleanup')->assertSuccessful();
        $this->assertDatabaseMissing('photo_sessions', ['id' => $session->id]);
    }

    public function test_host_can_remove_disconnected_participant_and_removed_peer_is_blocked(): void
    {
        $session = $this->makeSession();
        $session->update(['slot_assignments' => [
            '1' => ['slot_number' => 1, 'owner_role' => 'host', 'owner_name' => 'Host', 'owner_peer' => self::PEER_HOST],
            '2' => ['slot_number' => 2, 'owner_role' => 'partner', 'owner_name' => 'Budi', 'owner_peer' => self::PEER_GUEST],
        ]]);
        $this->putOnlinePeers($session, [self::PEER_HOST]);

        $state = $this->getJson(route('user.sessions.state', $session->uuid))->assertOk();
        $disconnected = collect($state->json('participants'))->firstWhere('peer_id', self::PEER_GUEST);
        $this->assertFalse($disconnected['online']);

        $kickUrl = route('user.sessions.kick', $session->uuid);
        $this->actingAs($this->guestUser)->postJson($kickUrl, ['peer_id' => self::PEER_GUEST])->assertForbidden();

        $this->actingAs($this->host)->postJson($kickUrl, ['peer_id' => self::PEER_GUEST])
            ->assertOk()
            ->assertJson(['success' => true]);

        $assignments = $session->fresh()->slot_assignments;
        $this->assertArrayNotHasKey('owner_peer', $assignments['2']);

        $this->getJson(route('user.sessions.signals.poll', $session->uuid).'?peer='.self::PEER_GUEST)
            ->assertForbidden()
            ->assertJson(['kicked' => true]);

        $this->actingAs($this->host)->postJson($kickUrl, ['peer_id' => 'unknownpeer99'])->assertNotFound();
    }

    public function test_waiting_room_expiry_shows_warning_then_auto_deletes_session(): void
    {
        $session = $this->makeSession(['waiting_expires_at' => now()->addSeconds(45)]);

        $this->getJson(route('user.sessions.state', $session->uuid))
            ->assertOk()
            ->assertJsonPath('waiting_warning', true);

        $this->travel(46)->seconds();

        $this->get(route('user.sessions.show', $session->uuid))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('photo_sessions', ['id' => $session->id]);
    }

    public function test_expired_waiting_session_is_removed_by_cleanup_and_cannot_be_joined(): void
    {
        $session = $this->makeSession(['waiting_expires_at' => now()->subMinute(), 'session_code' => 'SF-OLD01']);

        $this->get(route('room.join', 'SF-OLD01'))->assertNotFound();
        $this->assertDatabaseMissing('photo_sessions', ['id' => $session->id]);
    }

    public function test_unpaid_session_is_deleted_two_minutes_after_photo_session_finishes(): void
    {
        $session = $this->makeSession(['status' => 'in_progress', 'started_at' => now()]);

        $this->postJson(route('user.sessions.finish-shoot', $session->uuid))
            ->assertOk()
            ->assertJsonPath('status', 'awaiting_payment');
        $this->assertNotNull($session->fresh()->payment_expires_at);

        $this->travel(90)->seconds();
        $this->artisan('sessions:cleanup')->assertSuccessful();
        $this->assertDatabaseHas('photo_sessions', ['id' => $session->id]);

        $this->travel(40)->seconds();
        $this->getJson(route('user.sessions.state', $session->uuid))->assertStatus(410);
        $this->assertDatabaseMissing('photo_sessions', ['id' => $session->id]);
    }

    public function test_paid_session_closes_live_room_after_two_minute_download_window_and_purges_after_seven_days(): void
    {
        $session = $this->makeSession([
            'status' => 'completed',
            'is_paid' => true,
            'paid_at' => now(),
            'started_at' => now()->subMinutes(5),
            'ended_at' => now()->subMinute(),
            'download_expires_at' => now()->addSeconds(120),
            'expires_at' => now()->addDays(7),
        ]);

        // Dalam 2 menit setelah pembayaran, ruang live masih terbuka untuk download bersama
        $this->getJson(route('user.sessions.state', $session->uuid))
            ->assertOk()
            ->assertJsonPath('is_paid', true);

        // Setelah 2 menit lewat, ruang live ditutup otomatis namun data sesi tetap tersimpan di Host
        $this->travel(3)->minutes();
        $this->getJson(route('user.sessions.state', $session->uuid))
            ->assertStatus(410)
            ->assertJson(['ended' => true, 'reason' => 'download_timeout']);

        $this->travel(1)->day();
        $this->artisan('sessions:cleanup')->assertSuccessful();
        $this->assertDatabaseHas('photo_sessions', ['id' => $session->id]);

        // Setelah 7 hari berlalu, sesi otomatis terhapus dari database
        $this->travel(7)->days();
        $this->artisan('sessions:cleanup')->assertSuccessful();
        $this->assertDatabaseMissing('photo_sessions', ['id' => $session->id]);
    }

    public function test_host_can_stop_session_after_payment_and_results_remain_saved_on_host_for_seven_days(): void
    {
        $this->host->walletOrCreate()->update(['token_balance' => 5]);
        $session = $this->makeSession([
            'status' => 'awaiting_payment',
            'unlock_cost' => 1,
        ]);

        $this->actingAs($this->host)->postJson(route('user.sessions.pay', $session->uuid))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_paid' => true,
                'retention_days' => 7,
            ]);

        $session->refresh();
        $this->assertNotNull($session->download_expires_at);
        $this->assertNotNull($session->expires_at);
        $this->assertEqualsWithDelta(120, now()->diffInSeconds($session->download_expires_at, false), 5);

        // Host menghentikan / menutup sesi setelah pembayaran berhasil
        $this->actingAs($this->host)->postJson(route('user.sessions.stop', $session->uuid))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'paid_closed' => true,
            ]);

        // Ruang live telah ditutup (410), tetapi sesi tetap tersimpan di DB milik Host selama 7 hari
        $this->getJson(route('user.sessions.state', $session->uuid))->assertStatus(410);
        $this->assertDatabaseHas('photo_sessions', [
            'id' => $session->id,
            'host_id' => $this->host->id,
            'is_paid' => true,
        ]);
    }

    public function test_selected_photo_box_is_locked_against_other_users_and_all_boxes_must_be_selected_before_starting(): void
    {
        $this->host->walletOrCreate()->update(['token_balance' => 3]);
        $session = $this->makeSession([
            'slot_assignments' => [
                '1' => ['slot_number' => 1, 'owner_role' => 'host', 'owner_name' => 'Kotak #1 (Belum Dipilih)', 'claimed' => false],
                '2' => ['slot_number' => 2, 'owner_role' => 'partner', 'owner_name' => 'Kotak #2 (Belum Dipilih)', 'claimed' => false],
            ],
        ]);

        // Kedua peserta terhubung di ruang tunggu tetapi belum memilih kotak (slot = null)
        Cache::put("rtc_peers:{$session->uuid}", [
            self::PEER_HOST => ['name' => 'Host', 'slot' => null, 'user_id' => $this->host->id, 'seen' => now()->timestamp],
            self::PEER_GUEST => ['name' => 'Tamu', 'slot' => null, 'user_id' => $this->guestUser->id, 'seen' => now()->timestamp],
        ], now()->addMinutes(10));

        // 1. Host memilih Kotak #1 saat waktu tunggu
        $this->actingAs($this->host)->postJson(route('user.sessions.claim-slot', $session->uuid), [
            'slot_number' => 1,
            'owner_role' => 'host',
            'owner_name' => $this->host->name,
            'owner_peer' => self::PEER_HOST,
        ])->assertOk()->assertJson(['success' => true]);

        // 2. Peserta lain mencoba memilih Kotak #1 yang sudah terpilih -> harus ditolak (409 slot_taken)
        $this->actingAs($this->guestUser)->postJson(route('user.sessions.claim-slot', $session->uuid), [
            'slot_number' => 1,
            'owner_role' => 'partner',
            'owner_name' => $this->guestUser->name,
            'owner_peer' => self::PEER_GUEST,
        ])->assertStatus(409)->assertJson(['code' => 'slot_taken']);

        // 3. Sebelum semua kotak dipilih, Host belum bisa memulai sesi 4 menit (422 slots_not_selected)
        $this->actingAs($this->host)->postJson(route('user.sessions.start', $session->uuid), [
            'action' => 'start_timer',
        ])->assertStatus(422)->assertJson(['code' => 'slots_not_selected', 'selected' => 1, 'required' => 2]);

        // 4. Peserta kedua memilih Kotak #2 yang masih kosong
        $this->actingAs($this->guestUser)->postJson(route('user.sessions.claim-slot', $session->uuid), [
            'slot_number' => 2,
            'owner_role' => 'partner',
            'owner_name' => $this->guestUser->name,
            'owner_peer' => self::PEER_GUEST,
        ])->assertOk()->assertJson(['success' => true]);

        // 5. Setelah seluruh kotak dipilih pada waktu tunggu, sesi 4 menit dapat dimulai
        $this->actingAs($this->host)->postJson(route('user.sessions.start', $session->uuid), [
            'action' => 'start_timer',
        ])->assertOk()->assertJson(['success' => true, 'status' => 'in_progress']);
    }

    public function test_participants_can_swap_positions_during_in_progress_session_and_save_all_takes(): void
    {
        $this->host->walletOrCreate()->update(['token_balance' => 5]);
        $session = $this->makeSession([
            'status' => 'in_progress',
            'started_at' => now(),
            'is_paid' => true,
            'paid_at' => now(),
            'slot_assignments' => [
                '1' => ['slot_number' => 1, 'owner_role' => 'host', 'owner_name' => 'Host A', 'owner_peer' => self::PEER_HOST, 'claimed' => true],
                '2' => ['slot_number' => 2, 'owner_role' => 'partner', 'owner_name' => 'Partner B', 'owner_peer' => self::PEER_GUEST, 'claimed' => true],
            ],
        ]);
        $this->putOnlinePeers($session, [self::PEER_HOST, self::PEER_GUEST]);

        // Saat sesi berlangsung, Partner B di Kotak #2 bertukar posisi dengan Host A di Kotak #1
        $swapRes = $this->actingAs($this->guestUser)->postJson(route('user.sessions.claim-slot', $session->uuid), [
            'slot_number' => 1,
            'owner_role' => 'partner',
            'owner_name' => 'Partner B',
            'owner_peer' => self::PEER_GUEST,
            'swap_slots' => true,
        ]);
        $swapRes->assertOk()->assertJson(['success' => true, 'swapped' => true]);

        $assignments = $session->fresh()->slot_assignments;
        $this->assertSame(self::PEER_GUEST, $assignments['1']['owner_peer']);
        $this->assertSame(self::PEER_HOST, $assignments['2']['owner_peer']);

        // Selama sesi 4 menit berlangsung, beberapa jepretan (take 1, take 2, take 3) semuanya disimpan tanpa saling menimpa
        $base64Image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        for ($take = 1; $take <= 3; $take++) {
            $this->actingAs($this->host)->postJson(route('user.sessions.photos.store', $session->uuid), [
                'image_data' => $base64Image,
                'slot_number' => 2,
                'take_number' => $take,
                'enforce_paid' => true,
            ])->assertOk()->assertJsonPath('photo.take_number', $take);
        }

        $this->assertSame(3, $session->photos()->count());
        $this->assertSame(3, $session->fresh()->current_take);
    }

    public function test_session_list_shows_only_open_waiting_sessions_to_everyone(): void
    {
        $this->makeSession(['title' => 'Sesi Menunggu Teman', 'session_code' => 'SF-OPEN1']);
        $this->makeSession([
            'title' => 'Sesi Sudah Berjalan',
            'session_code' => 'SF-RUN01',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->get(route('user.sessions.index'))
            ->assertOk()
            ->assertSee('Sesi Menunggu Teman')
            ->assertSee('SF-OPEN1')
            ->assertDontSee('Sesi Sudah Berjalan');
    }
}
