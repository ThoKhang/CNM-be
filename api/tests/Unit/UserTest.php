<?php

namespace Tests\Unit;

use App\Models\SocialAccount;
use App\Models\User;
use App\Models\VerificationToken;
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
        $this->assertFalse($user->isFillable('trang_thai_hoat_dong'));
        $this->assertFalse($user->isFillable('thoi_gian_xac_thuc_email'));
    }

    public function test_child_models_protect_ownership_and_sensitive_fields(): void
    {
        $account = new SocialAccount;
        $account->setRawAttributes(['ma_nguoi_dung_nha_cung_cap' => 'provider-id']);
        $this->assertSame('tai_khoan_mang_xa_hoi', $account->getTable());
        $this->assertSame('ma_tai_khoan_mxh', $account->getKeyName());
        $this->assertSame('ngay_lien_ket', $account->getCreatedAtColumn());
        $this->assertArrayNotHasKey('ma_nguoi_dung_nha_cung_cap', $account->toArray());

        $token = new VerificationToken;
        $token->setRawAttributes(['ma_token_bam' => str_repeat('a', 64)]);
        $this->assertSame('ma_xac_thuc', $token->getTable());
        $this->assertSame('ma_ban_ghi', $token->getKeyName());
        $this->assertSame('ngay_tao', $token->getCreatedAtColumn());
        $this->assertArrayNotHasKey('ma_token_bam', $token->toArray());
        $this->assertFalse($token->isFillable('thoi_gian_su_dung'));

        foreach ([$account, $token] as $model) {
            $this->assertNull($model->getUpdatedAtColumn());
            $this->assertFalse($model->isFillable('ma_nguoi_dung'));
            $this->assertFalse($model->isFillable($model->getKeyName()));
        }
    }
}
