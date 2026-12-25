<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const DEV_PASSWORD = 'XeDapDev!2026';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            $this->seedAccount('admin', 'Quản trị viên', 'admin');
            $this->seedAccount('khach01', 'Nguyễn Minh Anh', 'user');
            $this->seedAccount('khach02', 'Trần Quốc Bảo', 'user');
        });
    }

    private function seedAccount(string $username, string $name, string $role): void
    {
        $user = User::firstOrNew(['email' => $username.'@shop.test']);
        $user->ten_dang_nhap = $username;
        $user->ho_ten = $name;
        $user->vai_tro = $role;
        $user->trang_thai_hoat_dong = true;
        $user->ngay_tao ??= now();
        $user->thoi_gian_xac_thuc_email ??= $user->ngay_tao;

        if (! $user->mat_khau || ! Hash::check(self::DEV_PASSWORD, $user->mat_khau)) {
            $user->mat_khau = self::DEV_PASSWORD;
        }

        $user->save();
    }
}
