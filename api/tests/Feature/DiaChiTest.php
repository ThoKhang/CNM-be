<?php

namespace Tests\Feature;

use App\Models\DiaChiNguoiDung;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DiaChiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            $this->ensureSqliteSchema();
        }
    }

    private function ensureSqliteSchema(): void
    {
        if (! Schema::hasTable('nguoi_dung')) {
            DB::statement(<<<'SQL'
                CREATE TABLE nguoi_dung (
                    ma_nguoi_dung INTEGER PRIMARY KEY AUTOINCREMENT,
                    ho_ten VARCHAR(150) NOT NULL,
                    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    mat_khau VARCHAR(255) NULL,
                    so_dien_thoai VARCHAR(20) NULL,
                    anh_dai_dien VARCHAR(500) NULL,
                    vai_tro VARCHAR(20) NOT NULL DEFAULT 'user',
                    trang_thai_hoat_dong INTEGER NOT NULL DEFAULT 1,
                    thoi_gian_xac_thuc_email TIMESTAMP NULL,
                    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            SQL);
        }

        if (! Schema::hasTable('dia_chi_nguoi_dung')) {
            DB::statement(<<<'SQL'
                CREATE TABLE dia_chi_nguoi_dung (
                    ma_dia_chi INTEGER PRIMARY KEY AUTOINCREMENT,
                    ma_nguoi_dung INTEGER NOT NULL,
                    ten_nguoi_nhan VARCHAR(150) NOT NULL,
                    so_dien_thoai_nhan VARCHAR(20) NOT NULL,
                    tinh_thanh VARCHAR(100) NOT NULL,
                    quan_huyen VARCHAR(100) NULL,
                    phuong_xa VARCHAR(100) NOT NULL,
                    dia_chi_chi_tiet VARCHAR(255) NOT NULL,
                    la_dia_chi_mac_dinh INTEGER NOT NULL DEFAULT 0 CHECK (la_dia_chi_mac_dinh IN (0, 1)),
                    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma_nguoi_dung)
                )
            SQL);

            DB::statement(<<<'SQL'
                CREATE UNIQUE INDEX uq_dia_chi_nguoi_dung_mac_dinh
                ON dia_chi_nguoi_dung (ma_nguoi_dung)
                WHERE la_dia_chi_mac_dinh = 1
            SQL);
        }
    }

    private function createUser(string $email): User
    {
        $user = new User;
        $user->fill([
            'ho_ten' => 'Khách thử',
            'ten_dang_nhap' => strstr($email, '@', true),
            'email' => $email,
            'mat_khau' => 'matkhau123',
        ]);
        $user->save();

        return $user->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'ten_nguoi_nhan' => 'Nguyễn Văn A',
            'so_dien_thoai_nhan' => '0901234567',
            'tinh_thanh' => 'TP. Hồ Chí Minh',
            'quan_huyen' => 'Quận 1',
            'phuong_xa' => 'Phường Bến Nghé',
            'dia_chi_chi_tiet' => '12 Lê Lợi',
        ], $overrides);
    }

    public function test_guest_cannot_access_address_endpoints(): void
    {
        $this->getJson('/api/v1/me/addresses')->assertUnauthorized();
        $this->postJson('/api/v1/me/addresses', $this->validPayload())->assertUnauthorized();
    }

    public function test_first_address_becomes_default_and_returns_string_id(): void
    {
        $user = $this->createUser('first@example.com');
        $this->actingAs($user);

        $response = $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'ma_nguoi_dung' => 999999,
            'quan_huyen' => '   ',
            'la_dia_chi_mac_dinh' => false,
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.quan_huyen', null)
            ->assertJsonPath('data.la_dia_chi_mac_dinh', true);

        $this->assertIsString($response->json('data.ma_dia_chi'));
        $this->assertArrayNotHasKey('ma_nguoi_dung_mac_dinh', $response->json('data'));
    }

    public function test_switching_default_keeps_exactly_one_default_address(): void
    {
        $user = $this->createUser('switch@example.com');
        $this->actingAs($user);

        $firstId = $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'ten_nguoi_nhan' => 'Địa chỉ 1',
        ]))->assertCreated()->json('data.ma_dia_chi');

        $secondId = $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'ten_nguoi_nhan' => 'Địa chỉ 2',
            'la_dia_chi_mac_dinh' => false,
        ]))->assertCreated()->json('data.ma_dia_chi');

        $this->patchJson("/api/v1/me/addresses/{$secondId}/default")
            ->assertOk()
            ->assertJsonPath('data.ma_dia_chi', $secondId)
            ->assertJsonPath('data.la_dia_chi_mac_dinh', true);

        $list = $this->getJson('/api/v1/me/addresses')->assertOk()->json('data');

        $this->assertCount(2, $list);
        $this->assertSame($secondId, $list[0]['ma_dia_chi']);
        $this->assertTrue($list[0]['la_dia_chi_mac_dinh']);
        $this->assertSame($firstId, $list[1]['ma_dia_chi']);
        $this->assertFalse($list[1]['la_dia_chi_mac_dinh']);

        // Thêm địa chỉ thứ 3 với la_dia_chi_mac_dinh = true phải chuyển mặc định sang địa chỉ thứ 3.
        $thirdId = $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'ten_nguoi_nhan' => 'Địa chỉ 3',
            'la_dia_chi_mac_dinh' => true,
        ]))->assertCreated()->json('data.ma_dia_chi');

        $defaultCount = DiaChiNguoiDung::query()
            ->where('ma_nguoi_dung', $user->getKey())
            ->where('la_dia_chi_mac_dinh', true)
            ->count();

        $this->assertSame(1, $defaultCount);
        $this->assertTrue(DiaChiNguoiDung::query()->findOrFail($thirdId)->la_dia_chi_mac_dinh);
    }

    public function test_user_cannot_read_update_delete_or_set_default_on_other_users_address(): void
    {
        $owner = $this->createUser('owner@example.com');
        $stranger = $this->createUser('stranger@example.com');

        $this->actingAs($owner);
        $ownerAddressId = $this->postJson('/api/v1/me/addresses', $this->validPayload())
            ->assertCreated()
            ->json('data.ma_dia_chi');

        $this->actingAs($stranger);
        $this->getJson("/api/v1/me/addresses/{$ownerAddressId}")->assertNotFound();
        $this->patchJson("/api/v1/me/addresses/{$ownerAddressId}", ['ten_nguoi_nhan' => 'Bị sửa'])
            ->assertNotFound();
        $this->patchJson("/api/v1/me/addresses/{$ownerAddressId}/default")->assertNotFound();
        $this->deleteJson("/api/v1/me/addresses/{$ownerAddressId}")->assertNotFound();

        $this->assertSame(
            'Nguyễn Văn A',
            DiaChiNguoiDung::query()->findOrFail($ownerAddressId)->ten_nguoi_nhan,
        );
    }

    public function test_update_validation_and_cannot_unset_default_directly(): void
    {
        $user = $this->createUser('update@example.com');
        $this->actingAs($user);

        $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'so_dien_thoai_nhan' => 'abc-123',
            'ten_nguoi_nhan' => '   ',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['so_dien_thoai_nhan', 'ten_nguoi_nhan']);

        $id = $this->postJson('/api/v1/me/addresses', $this->validPayload())
            ->assertCreated()
            ->json('data.ma_dia_chi');

        $this->patchJson("/api/v1/me/addresses/{$id}", [
            'la_dia_chi_mac_dinh' => false,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['la_dia_chi_mac_dinh']);

        $this->patchJson("/api/v1/me/addresses/{$id}", [
            'ten_nguoi_nhan' => '  Trần Thị B  ',
            'dia_chi_chi_tiet' => '88 Nguyễn Huệ',
        ])->assertOk()
            ->assertJsonPath('data.ten_nguoi_nhan', 'Trần Thị B')
            ->assertJsonPath('data.dia_chi_chi_tiet', '88 Nguyễn Huệ');
    }

    public function test_deleting_default_address_promotes_another_address(): void
    {
        $user = $this->createUser('delete@example.com');
        $this->actingAs($user);

        $firstId = $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'ten_nguoi_nhan' => 'Cũ',
        ]))->assertCreated()->json('data.ma_dia_chi');

        $secondId = $this->postJson('/api/v1/me/addresses', $this->validPayload([
            'ten_nguoi_nhan' => 'Mới',
            'la_dia_chi_mac_dinh' => true,
        ]))->assertCreated()->json('data.ma_dia_chi');

        $this->deleteJson("/api/v1/me/addresses/{$secondId}")->assertNoContent();

        $this->assertNull(DiaChiNguoiDung::query()->find($secondId));
        $this->assertTrue(DiaChiNguoiDung::query()->findOrFail($firstId)->la_dia_chi_mac_dinh);
    }

    public function test_database_unique_constraint_prevents_two_default_addresses(): void
    {
        $user = $this->createUser('unique@example.com');

        DB::table('dia_chi_nguoi_dung')->insert([
            'ma_nguoi_dung' => $user->getKey(),
            'ten_nguoi_nhan' => 'A',
            'so_dien_thoai_nhan' => '0901234567',
            'tinh_thanh' => 'TP. Hồ Chí Minh',
            'phuong_xa' => 'Phường 1',
            'dia_chi_chi_tiet' => 'Số 1',
            'la_dia_chi_mac_dinh' => 1,
        ]);

        $this->expectException(QueryException::class);

        DB::table('dia_chi_nguoi_dung')->insert([
            'ma_nguoi_dung' => $user->getKey(),
            'ten_nguoi_nhan' => 'B',
            'so_dien_thoai_nhan' => '0907654321',
            'tinh_thanh' => 'TP. Hồ Chí Minh',
            'phuong_xa' => 'Phường 2',
            'dia_chi_chi_tiet' => 'Số 2',
            'la_dia_chi_mac_dinh' => 1,
        ]);
    }
}
