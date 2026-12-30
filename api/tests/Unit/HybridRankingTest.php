<?php

namespace Tests\Unit;

use App\Services\Rag\HybridRanking;
use App\Services\Rag\SemanticEvidence;
use PHPUnit\Framework\TestCase;

final class HybridRankingTest extends TestCase
{
    private static function combine(array $rows, array $reject = [], int $deadline = PHP_INT_MAX): array
    {
        return HybridRanking::combine($rows, static function ($pending) use ($reject) {
            $verified = [];
            foreach ($pending as $row) {
                if (! in_array($row['part'], $reject, true)) {
                    $verified[$row['part']] = [
                        'citation' => ['ma_nguon' => $row['code'], 'ma_doan' => $row['part']],
                        'score' => $row['score'],
                    ];
                }
            }

            return $verified;
        }, $deadline);
    }

    public function test_reciprocal_ranks_are_one_based_and_different_chunks_never_share_votes(): void
    {
        $rows = [
            ['part' => 9, 'code' => 'a', 'score' => 0.99, 'lexical' => 1],
            ['part' => 7, 'code' => 'a', 'score' => 0.7, 'lexical' => 9999],
            ['part' => 6, 'code' => 'b', 'score' => 0.95, 'lexical' => 2],
            ['part' => 3, 'code' => 'c', 'score' => 0.9, 'lexical' => 0],
        ];
        $result = self::combine($rows);
        $this->assertSame(['a', 'b', 'c'], $result['ranks']['semantic']);
        $this->assertSame(['a', 'b'], $result['ranks']['keyword']);
        $this->assertSame(['b', 'a', 'c'], $result['ranks']['hybrid']);
        $this->assertSame(0.99, $result['best']);
        $this->assertSame(round(2 / 62, 10), $result['items']['b']['ranking']['rrf']);
        $this->assertSame(round(1 / 61, 10), $result['items']['a']['ranking']['rrf']);
        $this->assertSame(7, $result['items']['a']['citation']['ma_doan']);
        $this->assertNull($result['items']['a']['ranking']['semantic']);
        $this->assertNull($result['items']['c']['ranking']['keyword']);
        $this->assertSame($result, self::combine(array_reverse($rows)));
    }

    public function test_invalid_candidates_are_replaced_before_capping_both_lists_and_fused_sources(): void
    {
        $rows = [];
        foreach (range(25, 1) as $i) {
            $rows[] = ['part' => $i, 'code' => 's'.$i, 'score' => 0.87, 'lexical' => 1];
        }
        $result = self::combine($rows, range(1, 13));
        $this->assertSame('s14', $result['ranks']['semantic'][0]);
        $this->assertCount(12, $result['ranks']['keyword']);
        $this->assertCount(12, $result['ranks']['semantic']);
        $this->assertCount(8, $result['items']);
        $this->assertSame([], self::combine($rows, range(1, 25)));
        $this->assertSame([], self::combine($rows, [], 0));
        $this->assertSame([], self::combine([]));
    }

    public function test_exact_words_vietnamese_title_and_short_codes_work_without_mysql_score(): void
    {
        $rank = new HybridRanking('Trek FX 2 có phanh gì?');
        $this->assertSame(0.0, $rank->lexical('trekking fxx 20', '', 7));
        $this->assertGreaterThan(0, $rank->lexical('fx 2', 'FX 2', 0));
        $this->assertGreaterThan($rank->lexical('trek fx 2 phanh', '', 0), $rank->lexical('trek fx 2 phanh', 'Phanh Trek FX 2', 0));
        $this->assertFalse(HybridRanking::multipleModels('So xe Trek với Giant có nên nhìn mỗi tên thương hiệu?'));
        $this->assertTrue(HybridRanking::multipleModels('Trek FX 2 Gen 4 và FX 2 Gen 5?'));
        $this->assertFalse(HybridRanking::multipleModels('Khung nào của Giant Talon 2 với 170 cm?'));
    }

    public function test_cart_notices_and_expired_quotes_are_distinct_and_heading_phrases_preserve_stop_words(): void
    {
        $this->assertSame('Trong giỏ hiển thị giá thay đổi', HybridRanking::retrievalText('Trong giỏ báo giá thay đổi'));
        $this->assertSame('gio hang hiển thị gia khac', HybridRanking::retrievalText('gio hang bao gia khac'));
        foreach (['Giỏ báo giá thay đổi và hết hạn', 'Báo giá thay đổi nơi nhận', 'Cần lấy lại báo giá trong giỏ'] as $query) {
            $this->assertSame($query, HybridRanking::retrievalText($query));
        }
        $rank = new HybridRanking('Một đĩa và hai đĩa');
        $this->assertGreaterThan(
            $rank->lexical('mot dia va hai dia', 'Hai đĩa và một đĩa', 2),
            $rank->lexical('mot dia va hai dia', 'Một đĩa và hai đĩa', 2)
        );
    }

    public function test_rrf_does_not_change_the_cosine_floor_or_hide_disagreement(): void
    {
        $e = new SemanticEvidence;
        $article = ['type' => 'huong_dan', 'title' => 'Xe gravel', 'body' => 'Đường sỏi'];
        $sources = ['a' => $article, 'b' => $article];
        $q = 'Xe gravel đi đường hỗn hợp?';
        $this->assertSame('abstain', $e->decideHybrid($q, ['a' => 0.69], $sources, 0.69)['action']);
        $this->assertSame('abstain', $e->decideHybrid($q, ['a' => 0.82], $sources, 0.9)['action']);
        $this->assertSame('clarify', $e->decideHybrid($q, ['a' => 0.85, 'b' => 0.89], $sources, 0.89)['action']);
        $this->assertSame('clarify', $e->decideHybrid($q, ['a' => 0.86, 'b' => 0.85], $sources, 0.86)['action']);
        $this->assertSame('a', $e->decideHybrid($q, ['a' => 0.88, 'b' => 0.85], $sources, 0.88)['code']);
        $this->assertSame('abstain', $e->decideHybrid($q, ['a' => 0.92], $sources, 0.9)['action']);
    }

    public function test_two_frame_labels_or_a_trail_use_do_not_create_another_product(): void
    {
        foreach (['Giữa khung 49 và 52 trên Specialized Allez Sport?', 'Cỡ 49 và 52 Specialized Tarmac SL8 Comp?', 'Nón Giro Fixture Mips II đi trail được không?'] as $q) {
            $this->assertFalse(HybridRanking::multipleModels($q), $q);
        }
        foreach (['Talon 2 và 3', 'Cannondale Trail 5 hoặc Trek FX 2 Gen 4?', 'Giant Revolt 2 hay Advanced 2?'] as $q) {
            $this->assertTrue(HybridRanking::multipleModels($q), $q);
        }
    }
}
