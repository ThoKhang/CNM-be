<?php

namespace Tests\Feature;

use App\Mail\VerifyEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use DatabaseTransactions;

    private const VERIFY = '/api/v1/auth/verify';

    private const RESEND = '/api/v1/auth/resend';

    private const INVALID = 'TOKEN_KHONG_HOP_LE_HOAC_DA_DUNG';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::connection()->getDatabaseName());
        $this->freezeSecond();
        Mail::fake();
    }

    private function register(): User
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'ho_ten' => 'Phạm Minh Huy',
            'ten_dang_nhap' => 'xac_thuc_01',
            'email' => 'xac_thuc_01@example.test',
            'mat_khau' => 'XeDap!123',
        ])->assertCreated();

        $user = User::findOrFail($response->json('data.ma_nguoi_dung'));
        Mail::assertSent(VerifyEmail::class, 1);
        $mail = Mail::sent(VerifyEmail::class)->sole();
        $this->assertTrue($mail->hasTo($user->email));
        $this->assertStringNotContainsString($mail->token, $response->getContent());

        return $user;
    }

    public function test_registration_sends_the_raw_token_and_stores_only_its_hash_for_one_hour(): void
    {
        $user = $this->register();
        $mail = Mail::sent(VerifyEmail::class)->sole();
        $mail->assertSeeInText('Token: '.$mail->token);
        $mail->assertSeeInText('/xac-minh-email?token='.$mail->token);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{64}$/', $mail->token);

        $record = $user->verificationTokens()->sole();
        $this->assertSame('xac_thuc_email', $record->loai_xac_thuc);
        $this->assertSame(hash('sha256', $mail->token), $record->ma_token_bam);
        $this->assertDatabaseMissing('ma_xac_thuc', ['ma_token_bam' => $mail->token]);
        $this->assertTrue($record->ngay_tao->addHour()->equalTo($record->thoi_gian_het_han));
        $this->assertNull($record->thoi_gian_su_dung);
        $this->assertNull($user->thoi_gian_xac_thuc_email);
    }

    public function test_verification_link_encodes_the_token_and_trims_the_frontend_url(): void
    {
        config(['app.frontend_url' => 'https://shop.example.test/']);
        (new VerifyEmail('a+b/c= d'))->assertSeeInText('https://shop.example.test/xac-minh-email?token=a%2Bb%2Fc%3D+d');
    }

    public function test_verification_updates_both_timestamps_once_and_rejects_replay(): void
    {
        $user = $this->register();
        $body = ['token' => Mail::sent(VerifyEmail::class)->sole()->token];
        $this->travel(5)->minutes();
        $verifiedAt = now();
        $this->postJson(self::VERIFY, $body)->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.thoi_gian_xac_thuc_email', $verifiedAt->toIso8601String())
            ->assertJsonMissingPath('data.mat_khau');

        $this->travel(1)->minute();
        $this->postJson(self::VERIFY, $body)->assertUnprocessable()
            ->assertJsonPath('code', self::INVALID)
            ->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
        $this->assertTrue($user->refresh()->thoi_gian_xac_thuc_email->equalTo($verifiedAt));
        $this->assertTrue($user->verificationTokens()->sole()->thoi_gian_su_dung->equalTo($verifiedAt));
    }

    public function test_expired_token_is_rejected_and_can_be_replaced(): void
    {
        $user = $this->register();
        $old = $user->verificationTokens()->sole();
        $this->travel(61)->minutes();
        $this->postJson(self::VERIFY, ['token' => Mail::sent(VerifyEmail::class)->sole()->token])
            ->assertUnprocessable()->assertJsonPath('code', 'TOKEN_DA_HET_HAN')
            ->assertJsonFragment(['message' => 'Mã xác thực đã hết hạn. Vui lòng yêu cầu mã mới.']);
        $this->assertNull($old->refresh()->thoi_gian_su_dung);
        $this->assertNull($user->refresh()->thoi_gian_xac_thuc_email);

        $this->postJson(self::RESEND, ['email' => $user->email])->assertOk();
        $this->assertModelMissing($old);
        Mail::assertSent(VerifyEmail::class, 2);
    }

    public function test_password_reset_token_is_neither_accepted_nor_revoked_by_email_verification(): void
    {
        $user = User::factory()->unverified()->create();
        $raw = Str::random(64);
        $reset = $user->verificationTokens()->create([
            'ma_token_bam' => hash('sha256', $raw),
            'loai_xac_thuc' => 'dat_lai_mat_khau',
            'thoi_gian_het_han' => now()->addHour(),
        ]);
        $this->postJson(self::VERIFY, ['token' => $raw])->assertUnprocessable()
            ->assertJsonPath('code', self::INVALID);
        $this->assertNull($user->refresh()->thoi_gian_xac_thuc_email);
        $this->postJson(self::RESEND, ['email' => $user->email])->assertOk();
        $this->assertNull($reset->refresh()->thoi_gian_su_dung);
        Mail::assertSent(VerifyEmail::class, 1);
    }

    public function test_resend_enforces_cooldown_from_registration_and_only_the_new_token_works(): void
    {
        $user = $this->register();
        $old = Mail::sent(VerifyEmail::class)->sole()->token;
        $body = ['email' => $user->email];
        $this->travel(59)->seconds();
        $this->postJson(self::RESEND, $body)->assertTooManyRequests()->assertHeader('Retry-After', '1');
        Mail::assertSent(VerifyEmail::class, 1);

        $this->travel(1)->second();
        $this->postJson(self::RESEND, ['email' => ' '.strtoupper($user->email).' '])->assertOk();
        $this->postJson(self::RESEND, $body)->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')->assertJsonPath('code', 'QUA_NHIEU_YEU_CAU');
        Mail::assertSent(VerifyEmail::class, 2);
        $new = Mail::sent(VerifyEmail::class)->last()->token;
        $this->assertNotSame($old, $new);
        $this->assertSame(hash('sha256', $new), $user->verificationTokens()->sole()->ma_token_bam);
        $this->postJson(self::VERIFY, ['token' => $old])->assertUnprocessable()->assertJsonPath('code', self::INVALID);
        $this->postJson(self::VERIFY, ['token' => $new])->assertOk();
    }

    public function test_unknown_and_verified_accounts_get_the_same_response_and_request_limit(): void
    {
        $verified = User::factory()->create();
        $before = DB::table('ma_xac_thuc')->count();
        $unknown = ['email' => 'absent@example.test'];
        $existing = ['email' => $verified->email];
        $message = $this->postJson(self::RESEND, $unknown)->assertOk()->json();
        $this->postJson(self::RESEND, $existing)->assertOk()->assertExactJson($message);
        $this->assertSame($before, DB::table('ma_xac_thuc')->count());
        Mail::assertNothingSent();

        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->postJson(self::RESEND)->assertOk()->assertExactJson($message);
        Mail::assertSent(VerifyEmail::class, fn (VerifyEmail $mail) => $mail->hasTo($user->email));
        foreach ([$unknown, $existing, ['email' => $user->email]] as $body) {
            $this->postJson(self::RESEND, $body)->assertTooManyRequests();
        }
    }

    public function test_guest_must_supply_string_token_or_valid_email(): void
    {
        $this->postJson(self::VERIFY)->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->postJson(self::VERIFY, ['token' => 123])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->postJson(self::RESEND)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson(self::RESEND, ['email' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('email');
        Mail::assertNothingSent();
    }
}
