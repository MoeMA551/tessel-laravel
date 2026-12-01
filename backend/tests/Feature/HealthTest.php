<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_reports_the_database_as_up(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'database' => 'up'])
            ->assertJsonStructure(['status', 'database', 'time']);
    }

    public function test_health_returns_503_when_the_database_is_down(): void
    {
        // Pretend the database is unreachable
        DB::shouldReceive('select')->andThrow(new RuntimeException('no connection'));

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJson(['status' => 'degraded', 'database' => 'down']);
    }

    public function test_unknown_api_paths_are_404_not_the_react_app(): void
    {
        $this->getJson('/api/does-not-exist')->assertNotFound();
    }
}
