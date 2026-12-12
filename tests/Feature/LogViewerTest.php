<?php

namespace Tests\Feature;

use Tests\TestCase;

class LogViewerTest extends TestCase
{
    public function test_log_viewer_is_publicly_accessible_without_password(): void
    {
        $this->get('/log-viewe')
            ->assertOk()
            ->assertSee('Laravel System Log Viewer');

        $this->get('/log-viewer')
            ->assertOk()
            ->assertSee('Laravel System Log Viewer');
    }
}
