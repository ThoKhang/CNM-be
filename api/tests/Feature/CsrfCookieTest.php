<?php

namespace Tests\Feature;

use Tests\TestCase;

class CsrfCookieTest extends TestCase
{
    public function test_frontend_can_initialize_a_sanctum_session(): void
    {
        $origin = config('cors.allowed_origins.0');
        $response = $this->getJson('/sanctum/csrf-cookie', ['Origin' => $origin]);

        $response->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertHeader('Access-Control-Allow-Credentials', 'true')
            ->assertCookie('XSRF-TOKEN')
            ->assertCookie(config('session.cookie'));

        $this->assertFalse($response->getCookie('XSRF-TOKEN')->isHttpOnly());
        $this->assertTrue($response->getCookie(config('session.cookie'))->isHttpOnly());
    }
}
