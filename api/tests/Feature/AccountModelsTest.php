<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Models\VerificationToken;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountModelsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::selectOne('SELECT DATABASE() AS db_name, CURRENT_USER() AS account');
        $this->assertSame('shop_xe_dap_test', $connection->db_name);
        $this->assertStringStartsWith('shop_test@', $connection->account);
        $this->freezeSecond();
    }

    public function test_user_password_defaults_and_vietnamese_timestamps(): void
    {
        $createdAt = now();
        $username = 'minh_'.Str::uuid();
        $user = User::create([
            'ho_ten' => 'Nguyễn Minh',
            'ten_dang_nhap' => $username,
            'email' => Str::uuid().'@example.test',
            'so_dien_thoai' => '+84912345678',
            'anh_dai_dien' => '/avatars/minh.png',
            'mat_khau' => 'test-password',
        ])->refresh();

        $this->assertSame($user->ma_nguoi_dung, $user->getKey());
        $this->assertSame('user', $user->vai_tro);
        $this->assertTrue($user->trang_thai_hoat_dong);
        $this->assertNull($user->thoi_gian_xac_thuc_email);
        $this->assertTrue(Hash::check('test-password', $user->getAuthPassword()));
        $this->assertArrayNotHasKey('mat_khau', $user->toArray());
        $this->assertTrue($user->ngay_cap_nhat->equalTo($createdAt));

        $this->travel(1)->minute();
        $user->thoi_gian_xac_thuc_email = now();
        $user->save();
        $user->refresh();

        $this->assertTrue($user->ngay_tao->equalTo($createdAt));
        $this->assertTrue($user->ngay_cap_nhat->equalTo(now()));
        $this->assertTrue($user->thoi_gian_xac_thuc_email->equalTo(now()));
        $this->assertDatabaseHas('nguoi_dung', [
            'ma_nguoi_dung' => $user->getKey(),
            'ten_dang_nhap' => $username,
            'ho_ten' => 'Nguyễn Minh',
            'so_dien_thoai' => '+84912345678',
            'anh_dai_dien' => '/avatars/minh.png',
        ]);
    }

    public function test_social_accounts_belong_to_their_user_and_hide_provider_ids(): void
    {
        $user = User::factory()->unverified()->create(['mat_khau' => null]);
        $providerId = 'G-'.Str::uuid();
        $accounts = $user->socialAccounts()->createMany([
            ['nha_cung_cap' => 'google', 'ma_nguoi_dung_nha_cung_cap' => $providerId],
            ['nha_cung_cap' => 'facebook', 'ma_nguoi_dung_nha_cung_cap' => (string) Str::uuid()],
        ]);

        $google = SocialAccount::findOrFail($accounts->first()->ma_tai_khoan_mxh);
        $this->assertTrue($google->user->is($user));
        $this->assertNull($google->user->getAuthPassword());
        $this->assertSame($user->getKey(), $google->ma_nguoi_dung);
        $this->assertSame($providerId, $google->ma_nguoi_dung_nha_cung_cap);
        $this->assertTrue($google->ngay_lien_ket->equalTo(now()));
        $this->assertEqualsCanonicalizing($accounts->modelKeys(), $user->socialAccounts->modelKeys());
        $this->assertStringNotContainsString($providerId, $user->toJson());
    }

    public function test_verification_tokens_can_be_loaded_and_marked_used(): void
    {
        $user = User::factory()->unverified()->create();
        $digest = hash('sha256', Str::random(40));
        $createdAt = now();
        $tokens = $user->verificationTokens()->createMany([
            ['loai_xac_thuc' => 'xac_thuc_email', 'ma_token_bam' => $digest, 'thoi_gian_het_han' => now()->addHour()],
            ['loai_xac_thuc' => 'dat_lai_mat_khau', 'ma_token_bam' => hash('sha256', Str::random(40)), 'thoi_gian_het_han' => now()->addMinutes(15)],
        ]);

        $token = VerificationToken::findOrFail($tokens->first()->ma_ban_ghi);
        $this->assertTrue($token->user->is($user));
        $this->assertSame($user->getKey(), $token->ma_nguoi_dung);
        $this->assertSame($digest, $token->ma_token_bam);
        $this->assertNull($token->thoi_gian_su_dung);
        $this->assertTrue($token->thoi_gian_het_han->equalTo(now()->addHour()));
        $this->assertEqualsCanonicalizing($tokens->modelKeys(), $user->verificationTokens->modelKeys());
        $this->assertStringNotContainsString($digest, $user->toJson());

        $this->travel(5)->minutes();
        $token->thoi_gian_su_dung = now();
        $token->save();
        $token->refresh();
        $this->assertTrue($token->ngay_tao->equalTo($createdAt));
        $this->assertTrue($token->thoi_gian_su_dung->equalTo(now()));
    }

    public function test_deleting_a_user_cascades_only_to_their_own_records(): void
    {
        $users = User::factory()->unverified()->count(2)->create();
        foreach ($users as $user) {
            $user->socialAccounts()->create([
                'nha_cung_cap' => 'google',
                'ma_nguoi_dung_nha_cung_cap' => (string) Str::uuid(),
            ]);
            $user->verificationTokens()->create([
                'loai_xac_thuc' => 'xac_thuc_email',
                'ma_token_bam' => hash('sha256', Str::random(40)),
                'thoi_gian_het_han' => now()->addHour(),
            ]);
        }

        $users->first()->delete();
        foreach (['tai_khoan_mang_xa_hoi', 'ma_xac_thuc'] as $table) {
            $this->assertDatabaseMissing($table, ['ma_nguoi_dung' => $users->first()->getKey()]);
            $this->assertDatabaseHas($table, ['ma_nguoi_dung' => $users->last()->getKey()]);
        }
    }

    public function test_role_check_is_case_sensitive(): void
    {
        $user = User::factory()->unverified()->create();
        $user->vai_tro = 'admin';
        $user->save();
        $this->assertSame('admin', $user->refresh()->vai_tro);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('ck_nguoi_dung_vai_tro');
        $user->vai_tro = 'Admin';
        $user->save();
    }

    public static function invalidSocialLinks(): array
    {
        return [
            'unknown provider' => ['github', false, false, 'ck_tai_khoan_mang_xa_hoi_nha_cung_cap'],
            'identity already linked' => ['google', true, true, 'uq_tai_khoan_mang_xa_hoi_cap_1'],
            'second Google account' => ['google', false, false, 'uq_tai_khoan_mang_xa_hoi_cap_2'],
        ];
    }

    #[DataProvider('invalidSocialLinks')]
    public function test_mysql_rejects_invalid_social_links(string $provider, bool $otherUser, bool $sameId, string $constraint): void
    {
        $user = User::factory()->unverified()->create();
        $providerId = (string) Str::uuid();
        $user->socialAccounts()->create([
            'nha_cung_cap' => 'google',
            'ma_nguoi_dung_nha_cung_cap' => $providerId,
        ]);

        $owner = $otherUser ? User::factory()->unverified()->create() : $user;
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($constraint);
        $owner->socialAccounts()->create([
            'nha_cung_cap' => $provider,
            'ma_nguoi_dung_nha_cung_cap' => $sameId ? $providerId : (string) Str::uuid(),
        ]);
    }

    public static function invalidTokenValues(): array
    {
        return [
            'raw token' => ['ma_token_bam', 'not-a-digest', 'ck_ma_xac_thuc_token_bam'],
            'unknown purpose' => ['loai_xac_thuc', 'login', 'ck_ma_xac_thuc_loai'],
            'expires at creation' => ['thoi_gian_het_han', '+0 minutes', 'ck_ma_xac_thuc_het_han'],
            'used after expiry' => ['thoi_gian_su_dung', '+61 minutes', 'ck_ma_xac_thuc_su_dung'],
        ];
    }

    #[DataProvider('invalidTokenValues')]
    public function test_mysql_rejects_invalid_tokens(string $column, string $value, string $constraint): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->verificationTokens()->make([
            'loai_xac_thuc' => 'xac_thuc_email',
            'ma_token_bam' => hash('sha256', Str::random(40)),
            'thoi_gian_het_han' => now()->addHour(),
        ]);
        $token->$column = str_starts_with($column, 'thoi_gian_') ? now()->modify($value) : $value;

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($constraint);
        $token->save();
    }
}
