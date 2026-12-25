<?php

namespace Tests\Unit;

use App\Models\DiaChiNguoiDung;
use App\Models\User;
use App\Policies\DiaChiNguoiDungPolicy;
use PHPUnit\Framework\TestCase;

class DiaChiNguoiDungTest extends TestCase
{
    public function test_address_model_maps_to_shop_schema_and_protects_keys(): void
    {
        $address = new DiaChiNguoiDung;
        $address->setRawAttributes([
            'ma_dia_chi' => 31,
            'ma_nguoi_dung' => 12,
            'ma_nguoi_dung_mac_dinh' => 12,
            'la_dia_chi_mac_dinh' => 1,
        ]);

        $this->assertSame('dia_chi_nguoi_dung', $address->getTable());
        $this->assertSame('ma_dia_chi', $address->getKeyName());
        $this->assertSame(31, $address->getKey());
        $this->assertSame('ngay_tao', $address->getCreatedAtColumn());
        $this->assertNull($address->getUpdatedAtColumn());
        $this->assertFalse($address->isFillable('ma_nguoi_dung'));
        $this->assertFalse($address->isFillable('ma_nguoi_dung_mac_dinh'));
        $this->assertTrue($address->isFillable('ten_nguoi_nhan'));
        $this->assertTrue($address->isFillable('quan_huyen'));
        $this->assertTrue($address->la_dia_chi_mac_dinh);
        $this->assertArrayNotHasKey('ma_nguoi_dung_mac_dinh', $address->toArray());
    }

    public function test_policy_allows_only_owner(): void
    {
        $policy = new DiaChiNguoiDungPolicy;

        $owner = new User;
        $owner->setRawAttributes(['ma_nguoi_dung' => 10]);

        $other = new User;
        $other->setRawAttributes(['ma_nguoi_dung' => 20]);

        $address = new DiaChiNguoiDung;
        $address->setRawAttributes(['ma_dia_chi' => 1, 'ma_nguoi_dung' => 10]);

        $this->assertTrue($policy->view($owner, $address));
        $this->assertTrue($policy->update($owner, $address));
        $this->assertTrue($policy->delete($owner, $address));
        $this->assertTrue($policy->setDefault($owner, $address));

        $this->assertFalse($policy->view($other, $address));
        $this->assertFalse($policy->update($other, $address));
        $this->assertFalse($policy->delete($other, $address));
        $this->assertFalse($policy->setDefault($other, $address));
    }
}
