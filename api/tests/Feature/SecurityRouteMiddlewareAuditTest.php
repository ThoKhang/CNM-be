<?php

namespace Tests\Feature;

use App\Http\Middleware\ChiQuanTri;
use App\Http\Middleware\EnsureChatCustomer;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Session\Middleware\StartSession;
use Tests\TestCase;

class SecurityRouteMiddlewareAuditTest extends TestCase
{
    // Chỉ miễn Sanctum cho đúng phương thức và đường dẫn đã duyệt.
    private const WITHOUT_SANCTUM = [
        'GET|HEAD api/v1/health',
        'GET|HEAD api/v1/home',
        'GET|HEAD api/v1/avatars/{name}',
        'GET|HEAD api/v1/catalog-logos/{name}',
        'GET|HEAD api/v1/categories',
        'GET|HEAD api/v1/brands',
        'GET|HEAD api/v1/products',
        'GET|HEAD api/v1/products/{slug}',
        'GET|HEAD api/v1/products/{slug}/related',
        'GET|HEAD api/v1/products/{slug}/reviews',
        'GET|HEAD api/v1/chat/knowledge/{code}/{version}',
        'POST api/v1/auth/register',
        'POST api/v1/auth/verify',
        'POST api/v1/auth/resend',
        'POST api/v1/auth/forgot-password',
        'POST api/v1/auth/reset-password',
        'POST api/v1/auth/login',
        'POST api/v1/stripe/webhook',
    ];

    private const GUEST_CHAT = [
        'GET|HEAD api/v1/chat/sessions',
        'POST api/v1/chat/sessions',
        'GET|HEAD api/v1/chat/sessions/{id}',
        'GET|HEAD api/v1/chat/sessions/{id}/messages',
        'POST api/v1/chat/sessions/{id}/messages',
        'DELETE api/v1/chat/sessions/{id}/memory',
    ];

    public function test_every_api_route_has_the_required_access_middleware_in_execution_order(): void
    {
        $router = app('router');
        $exceptions = [];
        $protectedGroups = [];

        foreach ($router->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }

            $label = implode('|', $route->methods()).' '.$route->uri();
            $group = explode('/', $route->uri())[2];
            $checks = [Authenticate::class, EnsureUserIsActive::class, ChiQuanTri::class, EnsureChatCustomer::class];

            if (in_array($label, self::GUEST_CHAT, true)) {
                $exceptions[] = $label;
                $checks[] = StartSession::class;
                $expected = [StartSession::class, EnsureUserIsActive::class.':optional', EnsureChatCustomer::class];
            } elseif (in_array($label, self::WITHOUT_SANCTUM, true)) {
                $exceptions[] = $label;
                $expected = [];
            } else {
                $protectedGroups[$group] = true;
                $expected = [Authenticate::class.':sanctum', EnsureUserIsActive::class];
                if ($group === 'admin') {
                    $expected[] = ChiQuanTri::class;
                }
            }

            // Laravel đã giải bí danh, loại middleware bị gỡ và sắp theo độ ưu tiên.
            $stack = $router->gatherRouteMiddleware($route);
            $actual = array_filter($stack, fn ($entry) => in_array(explode(':', $entry, 2)[0], $checks, true));
            $this->assertSame($expected, array_values($actual), $label);
        }

        $this->assertEqualsCanonicalizing([...self::WITHOUT_SANCTUM, ...self::GUEST_CHAT], $exceptions);
        foreach (['admin', 'me', 'cart', 'orders', 'reviews', 'checkout'] as $group) {
            $this->assertArrayHasKey($group, $protectedGroups, "Thiếu nhóm route api/v1/$group");
        }
    }
}
