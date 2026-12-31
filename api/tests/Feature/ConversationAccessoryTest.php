<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use Illuminate\Support\Facades\Http;
use Tests\Support\ConversationTestCase;

final class ConversationAccessoryTest extends ConversationTestCase
{
    public function test_commute_then_accessories_then_bottle_has_no_phantom_budget_or_white_filter(): void
    {
        $this->askChat('Đi làm dưới 10 triệu');
        $bike = $this->state()['bo_loc'];
        $this->askChat('bạn là ai');
        $accessories = $this->askChat('tôi muốn mua phụ kiện');
        $this->assertEquals(['nhom' => 'phu-kien'], $this->state()['bo_loc']);
        $this->assertStringNotContainsString('10.000.000', $accessories['noi_dung']);
        $this->assertCount(3, $accessories['san_pham']);

        foreach (['tôi muốn mua phụ kiện giá rẻ nhất trang web này',
            'tôi muốn mua phụ kiện giá rẻ nhất trang web này để xài',
            'tôi muốn mua bình nước giá rẻ nhất web này'] as $query) {
            $result = $this->askChat($query, true);
            $this->assertSame(['CP24-A'], array_column($result['san_pham'], 'ma_sku'), $query);
            $this->assertStringContainsString('CamelBak Podium 24oz', $result['noi_dung']);
            $this->assertStringContainsString('239.000 ₫', $result['noi_dung']);
            $this->assertStringContainsString('rẻ nhất', $result['noi_dung']);
            $this->assertStringNotContainsString('10.000.000', $result['noi_dung']);
        }
        $this->assertEquals(['nhom' => 'phu-kien', 'danh_muc' => 'binh-nuoc', 'gia_re_nhat' => true], $this->state()['bo_loc']);
        $this->askChat('Quay lại xe');
        $this->assertSame($bike, $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_web_is_not_white_but_an_explicit_color_remains_a_constraint(): void
    {
        foreach (['phu kien re nhat tren trang web nay', 'Tìm phụ kiện rẻ nhất trang này', 'Phụ kiện giá thấp nhất trên website'] as $query) {
            $reply = $this->askChat($query);
            $this->assertSame(['CP24-A'], array_column($reply['san_pham'], 'ma_sku'), $query);
            $this->assertArrayNotHasKey('mau_sac', $this->state()['bo_loc']);
        }
        foreach (['Phụ kiện màu trắng rẻ nhất trang web này', 'phu kien mau trang re nhat tren web nay'] as $query) {
            $reply = $this->askChat($query);
            $this->assertSame(['GRMII-A'], array_column($reply['san_pham'], 'ma_sku'), $query);
            $this->assertSame('Trắng', $this->state()['bo_loc']['mau_sac']);
        }
        $white = $this->askChat('Bình nước màu trắng');
        $this->assertSame('khong_khop', $white['che_do']);
        $this->assertStringContainsString('bỏ màu', $white['noi_dung']);
        $this->assertSame('Trắng', $this->state()['bo_loc']['mau_sac']);
        $this->assertSame('CP24-A', $this->askChat('Bỏ màu')['san_pham'][0]['ma_sku']);
    }

    public function test_explicit_site_wide_search_can_recover_a_previous_session_with_stale_filters(): void
    {
        $this->askChat('Bình nước trắng dưới 10 triệu');
        $this->assertSame('Trắng', $this->state()['bo_loc']['mau_sac']);
        $reply = $this->askChat('Tôi muốn mua bình nước giá rẻ nhất web này');
        $this->assertSame(['CP24-A'], array_column($reply['san_pham'], 'ma_sku'));
        $this->assertEquals(['nhom' => 'phu-kien', 'danh_muc' => 'binh-nuoc', 'gia_re_nhat' => true], $this->state()['bo_loc']);
        $this->assertStringContainsString('bình nước', mb_strtolower($reply['noi_dung']));
    }

    public function test_accessory_budget_is_refined_locally_and_does_not_follow_a_switch_back_to_bikes(): void
    {
        $this->askChat('Tìm xe đi làm từ 7 đến 10 triệu');
        $this->askChat('Bình nước');
        $this->assertEquals(['nhom' => 'phu-kien', 'danh_muc' => 'binh-nuoc'], $this->state()['bo_loc']);
        $this->askChat('Dưới 350k');
        $black = $this->askChat('Màu đen rẻ nhất');
        $this->assertSame(['CPD21-A'], array_column($black['san_pham'], 'ma_sku'));
        $this->assertSame(350000, $this->state()['bo_loc']['gia_den']);
        $this->assertSame('Đen', $this->state()['bo_loc']['mau_sac']);
        $this->askChat('Tôi muốn mua xe đi học');
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_hoc'], 'mau_sac' => 'Đen'], $this->state()['bo_loc']);
    }

    public function test_only_carries_requested_filters_and_recognizes_negation_in_both_directions(): void
    {
        $this->askChat('Đi làm dưới 10 triệu màu đen');
        $this->askChat('Chuyển sang phụ kiện giữ màu và ngân sách');
        $this->assertEquals(['nhom' => 'phu-kien', 'mau_sac' => 'Đen', 'gia_den' => 10000000, 'gom_gia_den' => false], $this->state()['bo_loc']);
        $this->askChat('Tôi muốn mua xe đi học, giữ nguyên ngân sách và màu');
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_hoc'], 'mau_sac' => 'Đen', 'gia_den' => 10000000, 'gom_gia_den' => false], $this->state()['bo_loc']);
        $this->askChat('Tôi muốn mua bình nước không giữ ngân sách và màu');
        $this->assertEquals(['nhom' => 'phu-kien', 'danh_muc' => 'binh-nuoc'], $this->state()['bo_loc']);
    }

    public function test_cheapest_uses_live_variant_price_stock_visibility_and_explicit_budget(): void
    {
        $this->askChat('Đi làm dưới 10 triệu');
        ProductVariant::where('ma_sku', 'CPC21-A')->update(['gia_ban' => 149000]);
        $ask = 'Tôi muốn mua bình nước rẻ nhất trang web này';
        $this->assertSame(['CPC21-A'], array_column($this->askChat($ask)['san_pham'], 'ma_sku'));
        ProductVariant::where('ma_sku', 'CPC21-A')->update(['so_luong_ton' => 0]);
        ProductVariant::where('ma_sku', 'CP24-A')->update(['trang_thai_ban' => false]);
        $this->assertSame(['CPD21-A'], array_column($this->askChat($ask)['san_pham'], 'ma_sku'));
        $this->assertSame('khong_khop', $this->askChat($ask.' dưới 339k')['che_do']);
        $this->assertSame(['CPD21-A'], array_column($this->askChat($ask.' tối đa 339k')['san_pham'], 'ma_sku'));
        Http::assertNothingSent();
    }
}
