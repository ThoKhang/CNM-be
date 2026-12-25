<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_checks_mysql_and_returns_json(): void
    {
        DB::shouldReceive('select')->once()->andReturn([]);

        $origin = config('cors.allowed_origins.0');
        $this->getJson('/api/v1/health', ['Origin' => $origin])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertHeader('Access-Control-Allow-Credentials', 'true')
            ->assertCookie(config('session.cookie'))
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_health_hides_connection_details_on_failure(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new PDOException('private hostname'));

        $this->getJson('/api/v1/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'unavailable']);
    }

    public function test_only_the_configured_frontend_gets_credentialed_cors(): void
    {
        $origin = config('cors.allowed_origins.0');
        $this->withHeaders(['Origin' => $origin, 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/v1/health')
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        $this->withHeader('Origin', 'https://foreign.example')
            ->options('/api/v1/health')
            ->assertHeader('Access-Control-Allow-Origin', $origin);
    }
}
