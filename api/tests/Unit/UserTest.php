<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function test_user_maps_to_shop_schema_and_hides_password(): void
    {
        $user = new User;
        $user->setRawAttributes(['ma_nguoi_dung' => 12, 'mat_khau' => 'hidden']);

        $this->assertSame('nguoi_dung', $user->getTable());
        $this->assertSame(12, $user->getKey());
        $this->assertSame('hidden', $user->getAuthPassword());
        $this->assertSame('ngay_tao', $user->getCreatedAtColumn());
        $this->assertSame('ngay_cap_nhat', $user->getUpdatedAtColumn());
        $this->assertArrayNotHasKey('mat_khau', $user->toArray());
        $this->assertFalse($user->isFillable('vai_tro'));
    }
}
