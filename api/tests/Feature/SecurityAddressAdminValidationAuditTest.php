<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityAddressAdminValidationAuditTest extends TestCase
{
    use DatabaseTransactions;

    private const ADDRESSES = '/api/v1/me/addresses';

    private const USERS = '/api/v1/admin/users';

    private const ADDRESS = [
        'ten_nguoi_nhan' => 'Nguyễn Minh Anh',
        'so_dien_thoai_nhan' => '0901234567',
        'tinh_thanh' => 'TP. Hồ Chí Minh',
        'phuong_xa' => 'Phường Bến Thành',
        'dia_chi_chi_tiet' => '12 Lê Lợi',
    ];

    public static function invalidAddresses(): iterable
    {
        yield 'store missing required fields' => ['POST', [], array_keys(self::ADDRESS)];
        foreach ([
            'ten_nguoi_nhan' => 150,
            'so_dien_thoai_nhan' => 15,
            'tinh_thanh' => 100,
            'quan_huyen' => 100,
            'phuong_xa' => 100,
            'dia_chi_chi_tiet' => 255,
        ] as $field => $max) {
            yield "store too long $field" => ['POST', [$field => str_repeat('1', $max + 1)] + self::ADDRESS, [$field]];
        }
        yield 'store invalid default flag' => ['POST', ['la_dia_chi_mac_dinh' => 'yes'] + self::ADDRESS, ['la_dia_chi_mac_dinh']];
        $badPhone = ['so_dien_thoai_nhan' => '090123456x'];
        yield 'store malformed phone' => ['POST', $badPhone + self::ADDRESS, ['so_dien_thoai_nhan']];
        yield 'update malformed phone' => ['PATCH', $badPhone, ['so_dien_thoai_nhan']];
        foreach (array_keys(self::ADDRESS) as $field) {
            yield "update empty $field" => ['PATCH', [$field => ''], [$field]];
        }
        yield 'update unset current default' => ['PATCH', ['la_dia_chi_mac_dinh' => false], ['la_dia_chi_mac_dinh']];
    }

    #[DataProvider('invalidAddresses')]
    public function test_invalid_address_is_rejected_without_writes(string $method, array $data, array $fields): void
    {
        $user = User::factory()->create()->refresh();
        $this->actingAs($user, 'web');
        $url = self::ADDRESSES;
        if ($method === 'PATCH') {
            $address = $user->diaChis()->create(self::ADDRESS + ['la_dia_chi_mac_dinh' => true]);
            $url .= '/'.$address->getKey();
            $data['quan_huyen'] = 'Quận 1';
        }

        $this->assertRejectedWithoutWrites($method, $url, $data, $fields);
    }

    public static function invalidFilters(): iterable
    {
        yield 'invalid role' => ['vai_tro', 'guest'];
        yield 'invalid active flag' => ['trang_thai_hoat_dong', 'yes'];
        yield 'page below minimum' => ['page', '0'];
        yield 'per page below minimum' => ['per_page', '0'];
        yield 'per page above maximum' => ['per_page', '51'];
        yield 'long keyword' => ['q', str_repeat('a', 256)];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_user_filter_is_rejected_without_writes(string $field, string $value): void
    {
        $this->actingAs(User::factory()->create(['vai_tro' => 'admin'])->refresh(), 'web');
        $url = self::USERS.'?'.http_build_query([$field => $value]);

        $this->assertRejectedWithoutWrites('GET', $url, [], [$field]);
    }

    public static function invalidUserWrites(): iterable
    {
        $user = [
            'ho_ten' => 'Người dùng mới',
            'ten_dang_nhap' => 'audit_admin_user',
            'email' => 'audit-admin-user@example.test',
            'mat_khau' => 'MatKhauMoi123',
            'vai_tro' => 'user',
        ];
        yield 'store missing required fields' => ['POST', '', [], array_keys($user)];
        foreach ([
            'short username' => ['ten_dang_nhap' => 'ab'],
            'long username' => ['ten_dang_nhap' => str_repeat('a', 51)],
            'invalid username' => ['ten_dang_nhap' => 'user@name'],
            'malformed email' => ['email' => 'user@example'],
            'short password' => ['mat_khau' => '1234567'],
            'invalid role' => ['vai_tro' => 'guest'],
            'malformed phone' => ['so_dien_thoai' => '090123456x'],
        ] as $case => $invalid) {
            yield "store $case" => ['POST', '', $invalid + $user, array_keys($invalid)];
            yield "update $case" => ['PATCH', '', $invalid + ['ho_ten' => 'Tên mới'], array_keys($invalid)];
        }
        yield 'store mismatched confirmation' => ['POST', '', $user + ['mat_khau_confirmation' => 'KhacMatKhau'], ['mat_khau']];
        yield 'status missing flag' => ['PATCH', '/status', [], ['trang_thai_hoat_dong']];
        yield 'status invalid flag' => ['PATCH', '/status', ['trang_thai_hoat_dong' => 'yes'], ['trang_thai_hoat_dong']];
        yield 'status long reason' => ['PATCH', '/status', [
            'trang_thai_hoat_dong' => false, 'ly_do' => str_repeat('a', 256),
        ], ['ly_do']];
    }

    #[DataProvider('invalidUserWrites')]
    public function test_invalid_user_write_is_rejected_without_writes(string $method, string $suffix, array $data, array $fields): void
    {
        $this->actingAs(User::factory()->create(['vai_tro' => 'admin'])->refresh(), 'web');
        $url = self::USERS;
        if ($method === 'PATCH') {
            $target = User::factory()->create(['vai_tro' => 'user', 'trang_thai_hoat_dong' => true]);
            $url .= '/'.$target->getKey().$suffix;
        }

        $this->assertRejectedWithoutWrites($method, $url, $data, $fields);
    }

    private function assertRejectedWithoutWrites(string $method, string $url, array $data, array $fields): void
    {
        $connection = DB::connection();
        $connection->forgetRecordModificationState();

        $response = $this->json($method, $url, $data);

        $this->assertFalse($connection->hasModifiedRecords(), "Yêu cầu $method $url đã ghi dữ liệu.");
        $response->assertUnprocessable()->assertJsonValidationErrors($fields);
        $this->assertEqualsCanonicalizing($fields, array_keys($response->json('errors')));
        foreach ($fields as $field) {
            $message = $response->json("errors.$field.0");
            $this->assertIsString($message);
            $this->assertNotEmpty(trim($message));
        }
        $this->assertIsString($response->json('message'));
        $this->assertNotEmpty(trim($response->json('message')));
        $response->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE');
        $id = $response->json('request_id');
        $this->assertTrue(Str::isUuid($id));
        $response->assertHeader('X-Request-Id', $id);
    }
}
