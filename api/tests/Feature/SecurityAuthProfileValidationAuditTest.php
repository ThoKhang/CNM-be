<?php

namespace Tests\Feature;

use App\Http\Controllers\SocialLinkManagementController;
use App\Models\User;
use App\Services\VerificationTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityAuthProfileValidationAuditTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'MatKhauCu123';

    private const NEW_PASSWORD = 'MatKhauMoi123';

    public static function invalidAuthRequests(): iterable
    {
        $register = [
            'ho_ten' => 'Người dùng mới',
            'ten_dang_nhap' => 'audit_register',
            'email' => 'audit-register@example.test',
            'mat_khau' => self::PASSWORD,
        ];
        yield 'register missing required fields' => ['register', [], array_keys($register)];
        foreach ([
            'invalid characters' => 'user@name',
            'too short' => 'ab',
            'too long' => str_repeat('a', 51),
        ] as $case => $name) {
            yield "register username $case" => ['register', ['ten_dang_nhap' => $name] + $register, ['ten_dang_nhap']];
        }
        yield 'register invalid email' => ['register', ['email' => 'invalid'] + $register, ['email']];
        yield 'register short password' => ['register', ['mat_khau' => '1234567'] + $register, ['mat_khau']];
        yield 'register mismatched confirmation' => ['register', ['mat_khau_confirmation' => self::NEW_PASSWORD] + $register, ['mat_khau']];
        yield 'register invalid phone' => ['register', ['so_dien_thoai' => '090123456x'] + $register, ['so_dien_thoai']];

        $login = ['dinh_danh' => 'audit@example.test', 'mat_khau' => self::PASSWORD];
        foreach (array_keys($login) as $field) {
            yield "login missing $field" => ['login', array_diff_key($login, [$field => true]), [$field]];
            yield "login empty $field" => ['login', [$field => ''] + $login, [$field]];
            yield "login whitespace $field" => ['login', [$field => '   '] + $login, [$field]];
        }

        yield 'verify missing token' => ['verify', [], ['token']];
        foreach (['resend', 'forgot-password'] as $path) {
            yield "$path missing email" => [$path, [], ['email']];
            yield "$path invalid email" => [$path, ['email' => 'invalid'], ['email']];
        }

        $reset = ['token' => Str::random(64)];
        yield 'reset missing token' => ['reset-password', ['mat_khau' => self::NEW_PASSWORD], ['token']];
        yield 'reset missing password' => ['reset-password', $reset, ['mat_khau']];
        yield 'reset short password' => ['reset-password', $reset + ['mat_khau' => '1234567'], ['mat_khau']];
        yield 'reset mismatched confirmation' => ['reset-password', $reset + [
            'mat_khau' => self::NEW_PASSWORD, 'mat_khau_confirmation' => self::PASSWORD,
        ], ['mat_khau']];
    }

    #[DataProvider('invalidAuthRequests')]
    public function test_invalid_auth_request_is_rejected_without_writes(string $path, array $data, array $fields): void
    {
        if ($path === 'reset-password' && isset($data['token'])) {
            // Mã còn hiệu lực để lỗi mật khẩu không bị che bởi lỗi mã và không làm mất lượt dùng.
            User::factory()->create()->verificationTokens()->create([
                'loai_xac_thuc' => VerificationTokenService::PASSWORD,
                'ma_token_bam' => hash('sha256', $data['token']),
                'thoi_gian_het_han' => now()->addMinutes(15),
            ]);
        }

        $this->assertRejectedWithoutWrites('POST', "/api/v1/auth/$path", $data, $fields);
        $this->assertGuest('web');
    }

    public static function invalidProfileRequests(): iterable
    {
        yield 'profile empty name' => ['PATCH', '/me', ['ho_ten' => ''], 'ho_ten'];
        yield 'profile long name' => ['PATCH', '/me', ['ho_ten' => str_repeat('a', 151)], 'ho_ten'];
        yield 'profile invalid phone' => ['PATCH', '/me', ['ho_ten' => 'Tên mới', 'so_dien_thoai' => '090123456x'], 'so_dien_thoai'];

        $current = ['mat_khau_hien_tai' => self::PASSWORD];
        yield 'change missing current password' => ['PATCH', '/me/password', ['mat_khau_moi' => self::NEW_PASSWORD], 'mat_khau_hien_tai'];
        yield 'change missing new password' => ['PATCH', '/me/password', $current, 'mat_khau_moi'];
        yield 'change short password' => ['PATCH', '/me/password', $current + ['mat_khau_moi' => '1234567'], 'mat_khau_moi'];
        yield 'change same password' => ['PATCH', '/me/password', $current + ['mat_khau_moi' => self::PASSWORD], 'mat_khau_moi'];
        yield 'change mismatched confirmation' => ['PATCH', '/me/password', $current + [
            'mat_khau_moi' => self::NEW_PASSWORD, 'mat_khau_moi_confirmation' => self::PASSWORD,
        ], 'mat_khau_moi'];

        yield 'link missing password' => ['POST', '/me/social/google/link', [], 'mat_khau_hien_tai'];
        yield 'link incorrect password' => ['POST', '/me/social/google/link', ['mat_khau_hien_tai' => 'incorrect'], 'mat_khau_hien_tai'];
    }

    #[DataProvider('invalidProfileRequests')]
    public function test_invalid_profile_request_is_rejected_without_writes(string $method, string $path, array $data, string $field): void
    {
        config(['services.google' => [
            'client_id' => 'test-client',
            'client_secret' => Str::random(32),
            'redirect' => 'http://localhost/oauth/google/callback',
        ]]);
        $user = User::factory()->create(['mat_khau' => self::PASSWORD])->refresh();
        $this->actingAs($user, 'web');

        $this->assertRejectedWithoutWrites($method, "/api/v1$path", $data, [$field]);
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertFalse(session()->has(SocialLinkManagementController::INTENT));
    }

    private function assertRejectedWithoutWrites(string $method, string $url, array $data, array $fields): void
    {
        Mail::fake();
        $connection = DB::connection();
        $connection->forgetRecordModificationState();

        $response = $this->json($method, $url, $data);

        $response->assertUnprocessable()
            ->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
            ->assertJsonValidationErrors($fields);
        $this->assertIsString($response->json('message'));
        $this->assertNotEmpty(trim($response->json('message')));
        $this->assertEqualsCanonicalizing($fields, array_keys($response->json('errors')));
        foreach ($fields as $field) {
            $this->assertIsString($response->json("errors.$field.0"));
            $this->assertNotEmpty(trim($response->json("errors.$field.0")));
        }
        $id = $response->json('request_id');
        $this->assertTrue(Str::isUuid($id));
        $response->assertHeader('X-Request-Id', $id);
        $this->assertFalse($connection->hasModifiedRecords(), "Yêu cầu $method $url đã ghi dữ liệu.");
        Mail::assertNothingOutgoing();
    }
}
