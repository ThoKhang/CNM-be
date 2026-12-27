<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/auth/register';

    private const PAYLOAD = [
        'ho_ten' => 'Phạm Minh Huy',
        'ten_dang_nhap' => 'minh.huy_01',
        'email' => 'huy@example.test',
        'mat_khau' => 'XeDap!123',
    ];

    public function test_registration_normalizes_identity_hashes_password_and_returns_safe_profile(): void
    {
        $this->assertSame('shop_xe_dap_test', DB::connection()->getDatabaseName());
        $response = $this->postJson(self::URL, [
            'ten_dang_nhap' => '  Minh.HUY_01  ',
            'email' => ' HUY@Example.Test ',
            'so_dien_thoai' => '+84901234567',
        ] + self::PAYLOAD)->assertCreated();

        $user = User::where('email', 'huy@example.test')->sole();
        $this->assertSame('minh.huy_01', $user->ten_dang_nhap);
        $this->assertTrue(Hash::check(self::PAYLOAD['mat_khau'], $user->mat_khau));
        $response->assertExactJson(['data' => [
            'ma_nguoi_dung' => (string) $user->getKey(),
            'ho_ten' => self::PAYLOAD['ho_ten'],
            'ten_dang_nhap' => 'minh.huy_01',
            'email' => 'huy@example.test',
            'co_mat_khau' => true,
            'so_dien_thoai' => '+84901234567',
            'anh_dai_dien' => null,
            'vai_tro' => 'user',
            'trang_thai_hoat_dong' => true,
            'thoi_gian_xac_thuc_email' => null,
            'ngay_tao' => $user->ngay_tao->toIso8601String(),
            'ngay_cap_nhat' => $user->ngay_cap_nhat->toIso8601String(),
        ]])->assertJsonMissingPath('data.mat_khau');
    }

    public function test_client_cannot_choose_role_status_or_verification_time(): void
    {
        $this->postJson(self::URL, self::PAYLOAD + [
            'vai_tro' => 'admin',
            'trang_thai_hoat_dong' => false,
            'thoi_gian_xac_thuc_email' => now()->toIso8601String(),
        ])->assertCreated()
            ->assertJsonPath('data.vai_tro', 'user')
            ->assertJsonPath('data.trang_thai_hoat_dong', true)
            ->assertJsonPath('data.thoi_gian_xac_thuc_email', null)
            ->assertJsonPath('data.so_dien_thoai', null);

        $this->assertDatabaseHas('nguoi_dung', [
            'email' => self::PAYLOAD['email'],
            'vai_tro' => 'user',
            'trang_thai_hoat_dong' => true,
            'thoi_gian_xac_thuc_email' => null,
        ]);
    }

    public function test_password_confirmation_preserves_spaces_and_is_not_returned(): void
    {
        $password = ' 123456 ';
        $this->postJson(self::URL, [
            'mat_khau' => $password,
            'mat_khau_confirmation' => $password,
        ] + self::PAYLOAD)->assertCreated()->assertJsonMissingPath('data.mat_khau_confirmation');

        $user = User::where('email', self::PAYLOAD['email'])->sole();
        $this->assertTrue(Hash::check($password, $user->mat_khau));
    }

    public function test_rejects_duplicate_username_or_email_after_normalization(): void
    {
        $this->postJson(self::URL, self::PAYLOAD)->assertCreated();

        foreach (['minh.huy_01', 'MINH.HUY_01', '  Minh.Huy_01  '] as $username) {
            $this->postJson(self::URL, [
                'ten_dang_nhap' => $username, 'email' => 'other@example.test',
            ] + self::PAYLOAD)->assertUnprocessable()->assertJsonValidationErrors('ten_dang_nhap')
                ->assertJsonMissingValidationErrors('email');
        }

        $this->postJson(self::URL, [
            'ten_dang_nhap' => 'other', 'email' => '  HUY@EXAMPLE.TEST ',
        ] + self::PAYLOAD)->assertUnprocessable()->assertJsonValidationErrors('email')
            ->assertJsonMissingValidationErrors('ten_dang_nhap');
    }

    public function test_missing_fields_return_traceable_validation_errors(): void
    {
        $response = $this->postJson(self::URL, [])->assertUnprocessable()
            ->assertJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
            ->assertJsonValidationErrors(array_keys(self::PAYLOAD));

        $this->assertTrue(Str::isUuid($response->json('request_id')));
    }

    public static function invalidFields(): array
    {
        return [
            'blank name' => ['ho_ten', '   '],
            'long name' => ['ho_ten', str_repeat('Đ', 151)],
            'null username' => ['ten_dang_nhap', null],
            'blank username' => ['ten_dang_nhap', '   '],
            'short username' => ['ten_dang_nhap', 'ab'],
            'long username' => ['ten_dang_nhap', str_repeat('a', 51)],
            'at sign' => ['ten_dang_nhap', 'huy@shop'],
            'space' => ['ten_dang_nhap', 'minh huy'],
            'non ASCII' => ['ten_dang_nhap', 'nguyễn'],
            'hyphen' => ['ten_dang_nhap', 'minh-huy'],
            'array username' => ['ten_dang_nhap', ['abc']],
            'invalid email' => ['email', 'abc'],
            'long email' => ['email', str_repeat('a', 256).'@example.test'],
            'short password' => ['mat_khau', '1234567'],
            'wrong confirmation' => ['mat_khau_confirmation', 'khongkhop'],
            'null confirmation' => ['mat_khau_confirmation', null],
            'short phone' => ['so_dien_thoai', '12345678'],
            'long phone' => ['so_dien_thoai', '+1234567890123456'],
            'phone with letters' => ['so_dien_thoai', '090123456a'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_input_does_not_create_a_user(string $field, mixed $value): void
    {
        $before = User::count();
        $response = $this->postJson(self::URL, [$field => $value] + self::PAYLOAD);
        $response->assertUnprocessable()
            ->assertJsonValidationErrors($field === 'mat_khau_confirmation' ? 'mat_khau' : $field);
        $this->assertStringNotContainsString(self::PAYLOAD['mat_khau'], $response->getContent());
        $this->assertSame($before, User::count());
    }
}
