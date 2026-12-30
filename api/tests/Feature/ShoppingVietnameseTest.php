<?php

namespace Tests\Feature;

use App\Services\Chat\ShoppingFilters;
use App\Services\Chat\ShoppingLanguage;
use Tests\Support\ShoppingTestCase;

final class ShoppingVietnameseTest extends ShoppingTestCase
{
    public function test_typing_variations_keep_the_same_constraints_and_skus(): void
    {
        $cases = [
            'Thích đen' => ['ưng đen', 'thik đen'],
            'Đi học dưới 7 triệu' => ['mik la hs can xe di hco duoi 7tr', 'đy hc duwois7tr', 'đi hok duoi7 củ', 'đi hc duoii 7 trẹo',
                'dùng xe để đi học dưới 7 triệu', 'Tui mún mua 1 con xe để đi hc dưới 7tr',
                'dùng để đi học dưới 8 triệu, à nhầm 7 triệu'],
            'Đi làm tối đa 7 triệu 500k' => ['mún xe đy lm max7tr5', 'đi lma k quá 7tr5', 'đi lm 7 củ rưỡi đổ lại'],
            'Đi học cao 1m75, 7tr' => ['sv m75,đy hc,budget7tr', 'cao1m75,7tr,đi hc', 'đi học 7 triệu, cao 165 cm nhầm 175 cm', 'tui cao 1,75, đi hco 7tr', 'e sv m75 budget 7 củ đổ lại kiếm con xe đi hok'],
            'Mũ bảo hiểm đi học 500k' => ['nón bh đy hc 500 k', 'mũ bh đi hok 500k'],
            'Bình nước dưới 500k' => ['bình nc duoi500k'],
            'Đi làm ưu tiên màu đen, không thích đỏ' => ['đy lm, ưng đen, k thik đỏ', 'đi lm, uu tein den, hk thix do', 'đi lm thích đen, hông thích đỏ', 'đi lm thích đen, không hề thích đỏ'],
            'Xe địa hình đi phượt' => ['xe dia hnih dy phuot', 'xe diahinh di phout'],
        ];
        foreach ($cases as $standard => $queries) {
            $expected = $this->ask($standard);
            $this->assertNotSame('hoi_lai', $expected['che_do'], $standard);
            foreach ($queries as $query) {
                $actual = $this->ask($query);
                $this->assertTrue(ShoppingLanguage::isRefinement($query), $query);
                $this->assertSame($expected['che_do'], $actual['che_do'], $query);
                $this->assertEquals($expected['bo_loc'], $actual['bo_loc'], $query);
                $this->assertSame(array_column($expected['san_pham'], 'ma_sku'), array_column($actual['san_pham'], 'ma_sku'), $query);
            }
        }
    }

    public function test_student_wants_a_sporty_look_without_a_sports_requirement_or_a_guessed_size(): void
    {
        $expected = $this->ask('Đi học khoảng 7 triệu cao 175 cm');
        foreach ([
            'Mình là sinh viên, cao 1m75, có khoảng 7 triệu, muốn mua xe đi học mà nhìn thể thao một chút.',
            'mik la sv cao m75 co tam 7tr, mun mua xe di hc nhin the thao xiu',
            'đy hc, gu thể thao, tầm 7 củ, cao 1m75',
            'thích dáng hơi thể thoa, cao 175 cm, đi hco tầm 7tr',
        ] as $query) {
            $result = $this->ask($query);
            $this->assertEquals(['phong_cach' => 'the_thao'] + $expected['bo_loc'], $result['bo_loc'], $query);
            $this->assertSame(['di_hoc'], $result['bo_loc']['muc_dich']);
            $this->assertSame('thieu_nguon', $result['che_do']);
            $this->assertSame([], $result['san_pham']);
            $this->assertStringContainsString('175 cm', $result['noi_dung']);
            $this->assertStringContainsString('dáng thể thao', $result['noi_dung']);
            $this->assertSame($expected['mau_tham_khao'], $result['mau_tham_khao']);
        }
        $this->assertArrayNotHasKey('muc_dich', $this->ask('Tui là sv, tầm 7tr')['bo_loc']);
    }

    public function test_multiple_purposes_are_kept_separate_from_preferences_and_exclusions(): void
    {
        $query = 'Xe đy hc vs lm, từ 6 đến 7 củ, thích dáng thể thao, ưng đen, k thik đỏ, ưu tiên có 3D';
        $result = $this->ask($query);
        $this->assertEquals([
            'nhom' => 'xe-dap', 'muc_dich' => ['di_hoc', 'di_lam'], 'phong_cach' => 'the_thao',
            'gia_tu' => 6000000, 'gia_den' => 7000000, 'gom_gia_tu' => true, 'gom_gia_den' => true,
            'uu_tien_mau_sac' => 'Đen', 'loai_tru_mau_sac' => ['Đỏ'], 'uu_tien_3d' => true,
        ], $result['bo_loc']);
        $this->assertStringContainsString('đi học và đi làm', $result['noi_dung']);
        $this->assertNotEmpty($result['san_pham']);
        foreach ($result['san_pham'] as $card) {
            $this->assertNotSame('Đỏ', $card['mau_sac']);
            $this->assertTrue($card['gia_ban'] >= 6000000 && $card['gia_ban'] <= 7000000);
        }
        $also = $this->ask('cuối tuần còn tập thể thao', $result['bo_loc']);
        $this->assertSame(['di_hoc', 'di_lam', 'the_thao'], $also['bo_loc']['muc_dich']);
        $this->assertSame('the_thao', $also['bo_loc']['phong_cach']);
        $exercise = $this->ask('Xe đạp thể thao để tập thể dục');
        $this->assertSame(['the_thao'], $exercise['bo_loc']['muc_dich']);
        $this->assertArrayNotHasKey('phong_cach', $exercise['bo_loc']);
    }

    public function test_target_price_ranks_without_imposing_a_floor_or_overriding_the_limit(): void
    {
        $response = $this->ask('đi học tầm 6tr5 nhưng tối đa 7 triệu');
        $this->assertSame(6500000, $response['bo_loc']['gia_mong_muon']);
        $this->assertSame(7000000, $response['bo_loc']['gia_den']);
        $this->assertTrue($response['bo_loc']['gom_gia_den']);
        $this->assertArrayNotHasKey('gia_tu', $response['bo_loc']);
        $this->assertSame([6490000, 6400000], array_column($response['san_pham'], 'gia_ban'));
        $strict = $this->ask('đi học khoảng 6,4 triệu, nhưng dưới 6tr490');
        $this->assertFalse($strict['bo_loc']['gom_gia_den']);
        $this->assertSame([6400000], array_column($strict['san_pham'], 'gia_ban'));
        $this->assertArrayNotHasKey('gia_mong_muon', $this->ask('bỏ ngân sách', $strict['bo_loc'])['bo_loc']);
    }

    public function test_explicit_same_unit_corrections_retain_qualifiers_and_other_constraints(): void
    {
        $fixed = $this->ask('Đi học dưới 7tr, à nhầm 8tr, cao 1m70, ghi nhầm 175cm, thik đen')['bo_loc'];
        $this->assertEquals($this->ask('Đi học dưới 8tr cao 1m75 thích đen')['bo_loc'], $fixed);
        $this->assertSame(['Đỏ'], $this->ask('7tr5 k thik đỏ, đi hc')['bo_loc']['loai_tru_mau_sac']);
        $short = $this->ask('đi học, cao 175 k thik đỏ')['bo_loc'];
        $this->assertEquals(175, $short['chieu_cao_cm']);
        $this->assertSame(['Đỏ'], $short['loai_tru_mau_sac']);
        $this->assertArrayNotHasKey('gia_den', $short);
        foreach (['cao 175 khung M', 'cao 175 màu đen', 'cao 175 ngân sách 7tr', 'cao 1,75 không thích đỏ'] as $query) {
            $this->assertEquals(175, $this->ask($query)['bo_loc']['chieu_cao_cm'], $query);
        }
        $this->assertSame('Hồng', $this->ask('xe màu hồng đi học 7tr')['bo_loc']['mau_sac']);
        $this->assertSame('GES3-A-M', $this->ask('SKU GES3-A-M')['bo_loc']['ma_sku']);
        $this->assertSame('SV-HC-K-01', $this->ask('SKU SV-HC-K-01')['bo_loc']['ma_sku']);
    }

    public function test_conflicting_needs_do_not_corrupt_existing_filters(): void
    {
        $existing = $this->ask('Xe đi làm dưới 9 triệu, màu đen')['bo_loc'];
        foreach ([
            'Đi hc, 7 củ hay 8 củ', 'tầm 8tr nhưng tối đa 7tr', 'tầm 7tr nhưng dưới 7tr',
            'đy hc tầm 7', 'đi làm 7 triệu 500', 'đi hc 7tr à nhầm 175cm', 'cao 1m75 hoặc 1m80',
            'đy hc hay đi lm', 'đi hc hoặc lm', 'đi học khoảng 7tr nhưng tối đa 8tr trở lên', 'k thik đy lm', 'khum thik dáng thể thao', 'đi học không tập thể thao',
            'xe đi học và nón bh dưới 7 củ', 'mũ bh + xe đi học 7tr', 'đi học và tập thể dục, ưu tiên có đèn', 'xe đi học 7tr và hỏi phí ship',
            'đi hc, ưu tiên đỏ nhưng k thik đỏ', 'màu xanh', 'Giant Escape 4 tầm 8tr',
        ] as $query) {
            $answer = $this->ask($query, $existing);
            $this->assertSame('hoi_lai', $answer['che_do'], $query);
            $this->assertSame($existing, $answer['bo_loc'], $query);
            $this->assertSame([], $answer['san_pham'], $query);
        }
    }

    public function test_only_typed_style_and_valid_budget_survive_memory_validation(): void
    {
        $this->assertTrue(ShoppingFilters::valid(['phong_cach' => 'the_thao']));
        $this->assertFalse(ShoppingFilters::valid(['phong_cach' => 'nội dung tự do']));
        $this->assertFalse(ShoppingFilters::valid(['nhom' => 'phu-kien', 'phong_cach' => 'the_thao']));
        $this->assertFalse(ShoppingFilters::valid(['gia_mong_muon' => 7]));
        $this->assertFalse(ShoppingFilters::valid(['gia_mong_muon' => 8, 'gia_den' => 7, 'gom_gia_den' => true]));
        $this->assertFalse(ShoppingFilters::valid(['gia_mong_muon' => 7, 'gia_den' => 7, 'gom_gia_den' => false]));
        $this->assertFalse(ShoppingLanguage::isRefinement('Giant Escape 3 nên chọn size nào?'));
        $this->assertFalse(ShoppingLanguage::isRefinement('Cách chọn xe đạp để đi học?'));
    }
}
