<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UsernameTest extends TestCase
{
    use DatabaseTransactions;

    public function test_missing_or_null_username_gets_a_generated_username(): void
    {
        $first = User::create(['ho_ten' => 'Khách A', 'email' => 'missing@example.test']);
        $second = User::create(['ho_ten' => 'Khách B', 'email' => 'null@example.test', 'ten_dang_nhap' => null]);

        foreach ([$first, $second] as $user) {
            $this->assertMatchesRegularExpression('/^user_[a-z0-9]+$/', $user->refresh()->ten_dang_nhap);
        }
        $this->assertNotSame($first->ten_dang_nhap, $second->ten_dang_nhap);
    }

    public function test_username_is_unique_regardless_of_case(): void
    {
        $user = User::factory()->unverified()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        $this->expectExceptionMessage('uq_nguoi_dung_ten_dang_nhap');
        User::factory()->unverified()->create([
            'ten_dang_nhap' => strtoupper($user->ten_dang_nhap),
        ]);
    }

    public static function invalidUsernames(): array
    {
        return [
            'empty' => [''],
            'email' => ['minh@example.test'],
            'spaces only' => ['   '],
            'leading space' => [' minh'],
            'trailing space' => ['minh '],
            'internal space' => ['minh anh'],
            'trailing newline' => ["minh\n"],
        ];
    }

    #[DataProvider('invalidUsernames')]
    public function test_mysql_rejects_invalid_usernames(string $username): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('ck_nguoi_dung_ten_dang_nhap');
        User::factory()->unverified()->create(['ten_dang_nhap' => $username]);
    }

    public function test_seeding_twice_keeps_the_same_three_active_verified_accounts(): void
    {
        $roles = ['admin' => 'admin', 'khach01' => 'user', 'khach02' => 'user'];
        $emails = array_map(fn (string $name) => $name.'@shop.test', array_keys($roles));
        $samples = User::whereIn('email', $emails)->orderBy('email');

        // Exercise the update path even when the test database was already seeded.
        User::where('email', 'admin@shop.test')->update([
            'vai_tro' => 'user',
            'trang_thai_hoat_dong' => false,
            'thoi_gian_xac_thuc_email' => null,
        ]);

        $this->seed();
        $firstIds = $samples->get()->modelKeys();
        $this->assertCount(3, $firstIds);
        $total = User::count();

        $this->seed();
        $accounts = $samples->get();
        $this->assertSame($firstIds, $accounts->modelKeys());
        $this->assertSame($total, User::count());
        $this->assertSame($roles, $accounts->pluck('vai_tro', 'ten_dang_nhap')->all());

        foreach ($accounts as $account) {
            $this->assertSame($account->ten_dang_nhap.'@shop.test', $account->email);
            $this->assertTrue($account->trang_thai_hoat_dong);
            $this->assertNotNull($account->thoi_gian_xac_thuc_email);
            $this->assertTrue(Hash::check('XeDapDev!2026', $account->getAuthPassword()));
        }
    }
}
