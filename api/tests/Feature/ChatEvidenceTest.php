<?php

namespace Tests\Feature;

use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SemanticSearch;
use App\Services\Rag\SourceImporter;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\Support\ConversationTestCase;

final class ChatEvidenceTest extends ConversationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['rag.enabled' => true, 'rag.generation_enabled' => true]);
        Http::fake();
    }

    public function test_outside_range_and_missing_frame_are_distinct_and_preserve_shopping_filters(): void
    {
        $this->publish('co-giant-escape-3');
        $this->askChat('Đi học dưới 7 triệu');
        $before = $this->state()['bo_loc'];
        $outside = $this->askChat('Cao một mét bảy mươi lăm chọn Escape 3 size S được chứ?', true);
        $this->assertSame('co-giant-escape-3', $outside['nguon'][0]['ma_nguon']);
        $this->assertStringContainsString('khung S dành cho người cao 160–170 cm', $outside['noi_dung']);
        $this->assertStringContainsString('175 cm nằm ngoài', $outside['noi_dung']);
        $this->assertStringContainsString('thử khung M (170–180 cm)', $outside['noi_dung']);
        $this->assertEmpty($outside['san_pham']);
        $unknown = $this->askChat('Cao mét bảy đi Escape 3 khung XL có vừa không?', true);
        $this->assertStringContainsString('chưa có dữ liệu cho khung XL', $unknown['noi_dung']);
        $this->assertStringNotContainsString('nằm ngoài', $unknown['noi_dung']);
        $this->assertStringContainsString('S (160–170 cm) hoặc M (170–180 cm)', $unknown['noi_dung']);
        $this->assertSame($before, $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_inclusive_boundary_overlap_decimals_and_no_extrapolation(): void
    {
        $this->publish('co-giant-talon-2');
        $this->publish('co-specialized-tarmac-sl8-comp');
        $edge = $this->askChat('Nhờ kiểm tra khung XL cho Talon 2 khi cao 179cm');
        $this->assertStringContainsString('M (169–179 cm) hoặc L (176–186 cm)', $edge['noi_dung']);
        $decimal = $this->askChat('Talon 2 cao 179,5 cm chọn khung XL được không?');
        $this->assertStringContainsString('179,5 cm nằm ngoài', $decimal['noi_dung']);
        $this->assertStringContainsString('L (176–186 cm)', $decimal['noi_dung']);
        $this->assertStringNotContainsString('M (169', $decimal['noi_dung']);
        $none = $this->askChat('Bảng cỡ Talon 2 cho người 195cm?');
        $this->assertStringContainsString('chưa có cỡ nào được xác nhận', $none['noi_dung']);
        $this->assertStringNotContainsString('thử khung', $none['noi_dung']);
        $this->assertSame('rag', $none['kenh_tra_loi']);
        $number = $this->askChat('Tarmac SL8 Comp cao 176 cm có đi size 54 không?');
        $this->assertStringContainsString('khung 54 dành cho người cao 170–175 cm', $number['noi_dung']);
        $this->assertStringNotContainsString('thử khung', $number['noi_dung']);
        Http::assertNothingSent();
    }

    public function test_missing_or_withdrawn_chart_never_supplies_an_alternative_even_on_reload(): void
    {
        app(SourceImporter::class)->stage('co-trek-domane-al-2-gen-4');
        $source = $this->publish('co-giant-escape-3');
        $missing = $this->askChat('Domane AL 2 Gen 4 cao 165cm kiểm tra giúp khung 50', true);
        $this->assertSame('thieu_nguon', $missing['che_do']);
        $this->assertStringContainsString('chưa thể xác nhận khung 50', $missing['noi_dung']);
        $this->assertStringNotContainsString('52', $missing['noi_dung']);
        $this->assertEmpty($missing['nguon']);
        $text = 'Cao 175 cm chọn Escape 3 size S có quá nhỏ không?';
        $this->assertSame('rag', $this->askChat($text)['kenh_tra_loi']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $source->id, $source->dau_noi_dung, false);
        $history = $this->getJson($this->url.'/messages')->assertOk()->assertJsonPath('data.3.che_do', 'thieu_nguon')
            ->assertJsonPath('data.3.kenh_tra_loi', 'noi_bo')->assertJsonPath('data.3.nguon', [])
            ->json('data.3.noi_dung');
        $this->assertStringContainsString('không còn hiệu lực', $history);
        $this->assertStringNotContainsString('thử khung M', $history);
        $this->assertEmpty($this->askChat($text, true)['nguon']);
        Http::assertNothingSent();
    }

    public function test_ambiguous_measurements_and_conflicting_editions_cannot_use_a_different_chart(): void
    {
        $this->publish('co-giant-escape-3');
        foreach (['Cao 175 cm chọn Escape 3 khung S bản Nhật?', 'Cao 175 cm chọn Escape 3 khung S đời 2018?',
            'Giant Escape 3, 175cm và 181cm đi size S không?', 'Cao 175 cm chọn Escape 3 khung S hoặc M?',
            'Giant Escape 3 chiều cao yên 175 cm cỡ M được không?', 'Giant Escape 3 cao 175 cm chọn cỡ 50 hoặc 52?',
            'Cao 175 cm Giant Escape 3 khung S và phanh gì?', 'Cao 175 cm Giant Escape 3 khung M bản khác có vừa không?'] as $input) {
            $answer = $this->askChat($input, true);
            $this->assertEmpty($answer['nguon'], $input);
            $this->assertEmpty($answer['san_pham'], $input);
            $this->assertContains($answer['che_do'], ['hoi_lai', 'thieu_nguon'], $input);
        }
        Http::assertNothingSent();
    }

    public function test_manufacturer_identifier_requires_an_exact_published_match_and_stays_local(): void
    {
        $this->publish('sp-trek-fx-2-gen-4');
        $input = 'Trek FX 2 Gen 4 mã hãng: 5292983 dùng lốp và tay đề gì?';
        $answer = $this->askChat($input, true);
        $this->assertSame('sp-trek-fx-2-gen-4', $answer['nguon'][0]['ma_nguon']);
        $this->assertStringContainsString('Bontrager H2 Comp 700×35 mm', $answer['noi_dung']);
        $this->assertStringContainsString('Shimano U4000', $answer['noi_dung']);
        $result = app(GroundedAnswer::class)->answer($input, live: true);
        $this->assertSame('server', $result['trace']['generation']);
        $this->assertSame('structured', $result['trace']['retrieval']);
        foreach (['FX 2 Gen 4 mã hãng 5292984 dùng tay đề gì?', 'Talon 2 mã hãng 5292983 dùng lốp gì?',
            'FX 2 Gen 4 mã hãng 5292983 và mã hãng 5292984 dùng lốp gì?', 'FX 2 Gen 4 mã hãng 5292983 bản Nhật dùng lốp gì?',
            'FX 2 Gen 4 5292983 dùng lốp gì?', 'FX 2 Gen 4 mã hãng 5292983 dùng lốp gì, gọi 0987654321',
            'FX 2 Gen 4 mã hãng 5292983 dùng lốp 27.5 không?', 'FX 2 Gen 4 mã hãng 52929830 lốp gì?'] as $bad) {
            $reply = $this->askChat($bad, true);
            $this->assertEmpty($reply['nguon'], $bad);
            $this->assertStringNotContainsString('Bontrager', $reply['noi_dung']);
        }
        Http::assertNothingSent();
        $this->expectException(InvalidArgumentException::class);
        SemanticSearch::publicQuestion($input);
    }

    public function test_only_general_safety_guidance_can_quote_a_complete_verified_article(): void
    {
        $this->publish('hd-ap-suat');
        $this->publish('hd-luc-siet');
        foreach (['Không có dụng cụ đo lực siết thì tự siết ốc ghi đông được không?',
            'Lực siết bu lông ghi đông và cọc yên có dùng chung được không?'] as $input) {
            $reply = $this->askChat($input, true);
            $this->assertSame('hd-luc-siet', $reply['nguon'][0]['ma_nguon']);
            $this->assertStringContainsString('Không dùng một giá trị chung', $reply['noi_dung']);
            $this->assertStringEndsWith('nhờ kỹ thuật viên xử lý. [S1]', $reply['noi_dung']);
        }
        $pressure = $this->askChat('Áp suất tối đa ghi trên bơm có nên dùng làm áp suất cho lốp không?', true);
        $this->assertSame('hd-ap-suat', $pressure['nguon'][0]['ma_nguon']);
        $this->assertStringEndsWith('chưa thể đưa ra con số an toàn. [S1]', $pressure['noi_dung']);
        foreach (['Áp suất lốp cần chính xác bao nhiêu PSI?', 'Có nên bơm lốp đến áp suất tối đa của bơm là 90 psi?',
            'Không có cờ lê lực, siết bu lông ghi đông 7 Nm được chứ?', 'Siết cọc yên bao nhiêu Nm là chuẩn?',
            'Talon 2 có một lực siết chung cho bu lông ghi đông và cọc yên không?'] as $bad) {
            $reply = $this->askChat($bad, true);
            $this->assertEmpty($reply['nguon'], $bad);
            $this->assertEmpty($reply['san_pham'], $bad);
        }
        Http::assertNothingSent();
    }
}
