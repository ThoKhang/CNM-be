<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Services\Chat\ShoppingNeeds;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ShoppingTestCase;

final class ShoppingCatalogColorTest extends ShoppingTestCase
{
    public function test_every_active_color_is_recognized_as_a_whole_with_and_without_accents(): void
    {
        $needs = app(ShoppingNeeds::class);
        $colors = ProductVariant::where('trang_thai_ban', true)->whereNotNull('mau_sac')->distinct()->pluck('mau_sac');
        $this->assertNotEmpty($colors);
        foreach ($colors as $color) {
            foreach (array_unique([$color, Str::ascii($color)]) as $input) {
                $filters = $needs->parse("Tìm xe màu $input");
                $this->assertSame($color, $filters['mau_sac'] ?? null, $input);
                $this->assertArrayNotHasKey('chat_lieu', $filters, $input);
            }
        }
        $this->assertSame('Carbon', $needs->parse('xe đen khung carbon')['chat_lieu']);
        $this->assertSame('hoi_lai', $this->ask('Tìm xe màu xanh')['che_do']);
        $this->assertSame('hoi_lai', $this->ask('Tìm xe màu xanh bạc hà hoặc xanh bạc')['che_do']);
        Http::assertNothingSent();
    }

    public function test_changed_color_never_relaxes_a_budget_or_recommends_a_retired_variant(): void
    {
        $black = $this->ask('Xe đến trường đen từ 7 triệu đến 8 triệu rưỡi');
        $this->assertSame('khong_khop', $black['che_do']);
        $this->assertSame([], $black['san_pham']);
        $blue = $this->ask('Đổi sang màu xanh đậm', $black['bo_loc']);
        $this->assertSame(7000000, $blue['bo_loc']['gia_tu']);
        $this->assertSame(8500000, $blue['bo_loc']['gia_den']);
        $this->assertSame(['di_hoc'], $blue['bo_loc']['muc_dich']);
        $this->assertSame(['GES3-A-M'], array_column($blue['san_pham'], 'ma_sku'));
        $this->assertSame('Xanh đậm', $blue['san_pham'][0]['mau_sac']);
        $this->assertSame(8490000, $blue['san_pham'][0]['gia_ban']);

        foreach (['Giant Escape 3 màu xanh dương', 'bơm tay màu bạc', 'bình nước màu trắng dưới 380 nghìn',
            'đèn sau màu đen dưới 750 nghìn', 'SKU GRX2-B-M', 'SKU LHD5-B', 'SKU LKTV-B'] as $question) {
            $answer = $this->ask($question);
            $this->assertSame('khong_khop', $answer['che_do'], $question);
            $this->assertSame([], $answer['san_pham'], $question);
        }
        $soldOut = $this->ask('SKU GRX2-A-M');
        $this->assertSame('sku', $soldOut['che_do']);
        $this->assertFalse($soldOut['san_pham'][0]['con_hang']);
        Http::assertNothingSent();
    }

    public function test_new_variants_and_accessories_keep_the_exact_requested_color(): void
    {
        foreach ([
            'Giant TCR Advanced 2 KOM màu xám đậm' => ['GTC2-C-M', 'Xám đậm'],
            'Specialized Allez Sport màu xanh nhạt' => ['SALS-C-52', 'Xanh nhạt'],
            'Cannondale Quick 3 màu trắng' => ['CQU3-C-M', 'Trắng'],
            'bình nước màu xanh bạc hà' => ['CP24-A', 'Xanh bạc hà'],
            'den sau mau den phoi do duoi 750k' => ['LKTV-A', 'Đen phối đỏ'],
            'bơm tay màu đen phối bạc' => ['LPRS-A', 'Đen phối bạc'],
        ] as $question => [$sku, $color]) {
            $answer = $this->ask($question);
            $this->assertSame('tu_van', $answer['che_do'], $question);
            $this->assertSame($color, $answer['bo_loc']['mau_sac'], $question);
            $this->assertSame([$sku], array_column($answer['san_pham'], 'ma_sku'), $question);
            $this->assertSame($color, $answer['san_pham'][0]['mau_sac'], $question);
        }
        $preferred = $this->ask('bơm tay ưu tiên màu đen phối bạc');
        $this->assertSame(['LPRS-A', 'LPD-A'], array_column($preferred['san_pham'], 'ma_sku'));
        $avoid = $this->ask('không lấy màu đen phối bạc', $preferred['bo_loc']);
        $this->assertSame(['Đen phối bạc'], $avoid['bo_loc']['loai_tru_mau_sac']);
        $this->assertSame(['LPD-A'], array_column($avoid['san_pham'], 'ma_sku'));
        Http::assertNothingSent();
    }
}
