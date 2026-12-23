<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CartAccessTest extends TestCase
{
    #[DataProvider('routes')]
    public function test_cart_routes_require_authentication(string $method, string $path): void
    {
        $this->json($method, '/api/v1/cart'.$path)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'CHUA_DANG_NHAP');
    }

    public function test_cart_requires_authentication_without_an_accept_header(): void
    {
        $this->get('/api/v1/cart')->assertUnauthorized()->assertJsonPath('code', 'CHUA_DANG_NHAP');
    }

    public static function routes(): iterable
    {
        yield ['GET', ''];
        yield ['POST', '/items'];
        yield ['PATCH', '/items/1'];
        yield ['DELETE', '/items/1'];
        yield ['PATCH', '/items/1/selection'];
        yield ['PATCH', '/selection'];
        yield ['DELETE', '/items'];
        yield ['GET', '/summary'];
        yield ['POST', '/validate'];
    }
}
