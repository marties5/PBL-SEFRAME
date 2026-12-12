<?php

namespace Tests\Feature;

use Tests\TestCase;

class LogViewerTest extends TestCase
{
    public function test_log_viewer_requires_password(): void
    {
        $this->get('/log-viewe')
            ->assertStatus(403)
            ->assertSee('SEFRAME Log Viewer');

        $this->get('/log-viewer?pass=salah')
            ->assertStatus(403)
            ->assertSee('Password salah');
    }

    public function test_log_viewer_unlocks_with_valid_password_on_both_routes(): void
    {
        $this->get('/log-viewe?pass=Rahasia12345')
            ->assertOk()
            ->assertSee('Laravel System Log Viewer');

        $this->get('/log-viewer')
            ->assertOk()
            ->assertSee('Laravel System Log Viewer');
    }
}
