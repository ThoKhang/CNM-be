<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use DatabaseTransactions;

    private const FORGOT = '/api/v1/auth/forgot-password';

    private const RESET = '/api/v1/auth/reset-password';

    private const CHANGE = '/api/v1/me/password';

    private const OLD = '  MatKhauCu!123  ';

    private const NEW = '  MatKhauMoi!456  ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::connection()->getDatabaseName());
        $this->freezeSecond();
        Mail::fake();
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['mat_khau' => self::OLD, 'trang_thai_hoat_dong' => true]);
    }

    private function requestToken(User $user): string
    {
        $this->postJson(self::FORGOT, ['email' => $user->email])->assertOk();

        return Mail::sent(ResetPasswordMail::class)->last()->token;
    }

    private function useSession(TestResponse $response): string
    {
        $cookie = config('session.cookie');
        $id = $response->assertCookie($cookie)->getCookie($cookie)->getValue();
        Auth::forgetGuards();
        $this->withCookie($cookie, $id);

        return $id;
    }

    public function test_forgot_hashes_token_normalizes_email_and_preserves_neutral_response_during_cooldown(): void
    {
        $user = $this->account();
        $expected = ['message' => 'Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu.'];
        $body = ['email' => ' '.mb_strtoupper($user->email).' '];
        $this->postJson(self::FORGOT, $body)->assertOk()->assertExactJson($expected);
        $mail = Mail::sent(ResetPasswordMail::class)->sole();
        $this->assertTrue($mail->hasTo($user->email));
        $mail->assertSeeInText('Token: '.$mail->token);
        $mail->assertSeeInText('/dat-lai-mat-khau?token='.$mail->token);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{64}$/', $mail->token);
        $token = $user->verificationTokens()->sole();
        $this->assertSame('dat_lai_mat_khau', $token->loai_xac_thuc);
        $this->assertSame(hash('sha256', $mail->token), $token->ma_token_bam);
        $this->assertNotSame($mail->token, $token->ma_token_bam);
        $this->assertTrue($token->ngay_tao->copy()->addMinutes(15)->equalTo($token->thoi_gian_het_han));
        $blocked = $this->account(['trang_thai_hoat_dong' => false]);
        foreach ([$body, ['email' => $blocked->email], ['email' => 'absent@example.test']] as $payload) {
            $this->postJson(self::FORGOT, $payload)->assertOk()->assertExactJson($expected);
        }
        Mail::assertSent(ResetPasswordMail::class, 1);
        $this->assertSame(0, $blocked->verificationTokens()->count());
        $this->travel(60)->seconds();
        $new = $this->requestToken($user);
        Mail::assertSent(ResetPasswordMail::class, 2);
        $this->assertNotSame($mail->token, $new);
        $this->assertModelMissing($token);
        $this->postJson(self::RESET, ['token' => $mail->token, 'mat_khau' => self::NEW])->assertUnprocessable();
    }

    public function test_reset_link_encodes_the_token_and_trims_the_frontend_url(): void
    {
        config(['app.frontend_url' => 'https://shop.example.test/']);
        (new ResetPasswordMail('a+b/c= d'))->assertSeeInText('https://shop.example.test/dat-lai-mat-khau?token=a%2Bb%2Fc%3D+d');
    }

    public function test_reset_changes_login_revokes_tokens_consumes_once_and_ends_session(): void
    {
        $user = $this->account();
        $user->createToken('phone');
        $raw = $this->requestToken($user);
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
        $id = $this->useSession($this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => self::OLD,
        ])->assertOk());
        $response = $this->postJson(self::RESET, ['token' => $raw, 'mat_khau' => self::NEW])->assertOk()
            ->assertExactJson(['message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại.']);
        $this->assertNotSame($id, $this->useSession($response));
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertTrue(Hash::check(self::NEW, $user->refresh()->mat_khau));
        $this->assertFalse(Hash::check(self::OLD, $user->mat_khau));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNotNull($user->verificationTokens()->sole()->thoi_gian_su_dung);
        $this->postJson(self::RESET, ['token' => $raw, 'mat_khau' => 'Different!789'])->assertUnprocessable()
            ->assertJsonPath('code', 'TOKEN_KHONG_HOP_LE_HOAC_DA_DUNG');
        $this->postJson('/api/v1/auth/login', ['dinh_danh' => $user->email, 'mat_khau' => self::OLD])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['dinh_danh' => $user->email, 'mat_khau' => self::NEW])->assertOk();
    }

    public static function invalidTokens(): array
    {
        return [['expired'], ['email'], ['unknown'], ['locked']];
    }

    #[DataProvider('invalidTokens')]
    public function test_invalid_reset_cannot_change_password_or_consume_token(string $case): void
    {
        $user = $this->account();
        $user->createToken('keep');
        $raw = $this->requestToken($user);
        $token = $user->verificationTokens()->sole();
        if ($case === 'expired') {
            $this->travel(15)->minutes();
        } elseif ($case === 'email') {
            $token->loai_xac_thuc = 'xac_thuc_email';
            $token->save();
        } elseif ($case === 'locked') {
            $user->trang_thai_hoat_dong = false;
            $user->save();
        } else {
            $raw = Str::random(64);
        }
        $response = $this->postJson(self::RESET, ['token' => $raw, 'mat_khau' => self::NEW]);
        if ($case === 'locked') {
            $response->assertForbidden();
        } else {
            $response->assertUnprocessable()->assertJsonPath('code', $case === 'expired'
                ? 'TOKEN_DA_HET_HAN' : 'TOKEN_KHONG_HOP_LE_HOAC_DA_DUNG');
        }
        $this->assertTrue(Hash::check(self::OLD, $user->refresh()->mat_khau));
        $this->assertNull($token->refresh()->thoi_gian_su_dung);
        $this->assertSame(1, $user->tokens()->count());
    }

    public static function roles(): array
    {
        return [['user'], ['admin']];
    }

    #[DataProvider('roles')]
    public function test_change_keeps_session_rotates_id_and_revokes_tokens_for_both_roles(string $role): void
    {
        $user = $this->account(['vai_tro' => $role]);
        $user->createToken('phone');
        $this->requestToken($user);
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
        $id = $this->useSession($this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => self::OLD,
        ])->assertOk());
        $response = $this->patchJson(self::CHANGE, [
            'mat_khau_hien_tai' => self::OLD, 'mat_khau_moi' => self::NEW,
            'mat_khau_moi_confirmation' => self::NEW,
        ])->assertOk()->assertExactJson(['message' => 'Đổi mật khẩu thành công.']);
        $this->assertNotSame($id, $this->useSession($response));
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.vai_tro', $role);
        $this->assertTrue(Hash::check(self::NEW, $user->refresh()->mat_khau));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, $user->verificationTokens()->count());
        Auth::forgetGuards();
        session()->flush();
        $this->withCookie(config('session.cookie'), $id)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_change_rejects_wrong_missing_current_password_reuse_and_confirmation(): void
    {
        $user = $this->account();
        $this->actingAs($user);
        foreach ([
            [['mat_khau_moi' => self::NEW], 'mat_khau_hien_tai'],
            [['mat_khau_hien_tai' => 'wrong', 'mat_khau_moi' => self::NEW], 'mat_khau_hien_tai'],
            [['mat_khau_hien_tai' => self::OLD, 'mat_khau_moi' => self::OLD], 'mat_khau_moi'],
            [['mat_khau_hien_tai' => self::OLD, 'mat_khau_moi' => self::NEW, 'mat_khau_moi_confirmation' => 'wrong'], 'mat_khau_moi'],
            [['mat_khau_hien_tai' => self::OLD, 'mat_khau_moi' => 'short'], 'mat_khau_moi'],
        ] as [$payload, $field]) {
            $this->patchJson(self::CHANGE, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertTrue(Hash::check(self::OLD, $user->refresh()->mat_khau));
    }

    public static function providers(): array
    {
        return [['google'], ['facebook']];
    }

    #[DataProvider('providers')]
    public function test_social_account_can_set_first_password_without_current_password(string $provider): void
    {
        $user = $this->account(['mat_khau' => null]);
        $user->socialAccounts()->create(['nha_cung_cap' => $provider, 'ma_nguoi_dung_nha_cung_cap' => Str::uuid()->toString()]);
        $this->actingAs($user)->patchJson(self::CHANGE, ['mat_khau_moi' => self::NEW])->assertOk();
        $this->assertTrue(Hash::check(self::NEW, $user->refresh()->mat_khau));
    }

    public function test_guest_and_locked_account_cannot_change_password(): void
    {
        $this->patchJson(self::CHANGE, ['mat_khau_moi' => self::NEW])->assertUnauthorized();
        $user = $this->account(['trang_thai_hoat_dong' => false]);
        $this->actingAs($user)->patchJson(self::CHANGE, [
            'mat_khau_hien_tai' => self::OLD, 'mat_khau_moi' => self::NEW,
        ])->assertForbidden();
        $this->assertTrue(Hash::check(self::OLD, $user->refresh()->mat_khau));
    }

    public function test_reset_validation_does_not_consume_token(): void
    {
        $user = $this->account();
        $raw = $this->requestToken($user);
        $this->postJson(self::FORGOT, [])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson(self::FORGOT, ['email' => 'bad'])->assertUnprocessable();
        $this->postJson(self::RESET, [])->assertUnprocessable()->assertJsonValidationErrors(['token', 'mat_khau']);
        foreach ([
            ['token' => 12, 'mat_khau' => self::NEW],
            ['token' => $raw, 'mat_khau' => 'short'],
            ['token' => $raw, 'mat_khau' => self::NEW, 'mat_khau_confirmation' => 'wrong'],
        ] as $body) {
            $this->postJson(self::RESET, $body)->assertUnprocessable();
        }
        $this->assertNull($user->verificationTokens()->sole()->thoi_gian_su_dung);
        $this->postJson(self::RESET, [
            'token' => $raw, 'mat_khau' => self::NEW, 'mat_khau_confirmation' => self::NEW,
        ])->assertOk();
    }

    public function test_bearer_password_change_without_session_revokes_all_access_tokens(): void
    {
        $user = $this->account();
        $bearer = $user->createToken('phone')->plainTextToken;
        $user->createToken('tablet');
        $this->withToken($bearer)->patchJson(self::CHANGE, [
            'mat_khau_hien_tai' => self::OLD, 'mat_khau_moi' => self::NEW,
        ])->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        Auth::forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_expired_reset_token_can_be_replaced_without_touching_email_token(): void
    {
        $user = $this->account();
        $this->requestToken($user);
        $old = $user->verificationTokens()->sole();
        $email = $user->verificationTokens()->create([
            'loai_xac_thuc' => 'xac_thuc_email',
            'ma_token_bam' => hash('sha256', Str::random(64)),
            'thoi_gian_het_han' => now()->addHour(),
        ]);
        $this->travel(16)->minutes();
        $this->requestToken($user);
        $this->assertModelMissing($old);
        $this->assertModelExists($email);
        $this->assertNull($email->refresh()->thoi_gian_su_dung);
        Mail::assertSent(ResetPasswordMail::class, 2);
    }
}
