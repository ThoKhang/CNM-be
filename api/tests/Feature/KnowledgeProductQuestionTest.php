<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceReferences;
use Database\Seeders\ShopCatalogSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class KnowledgeProductQuestionTest extends TestCase
{
    use DatabaseTransactions;

    private const ESCAPE = 'giant-escape-3';

    private KnowledgeSearch $search;

    private string $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        Http::preventStrayRequests();
        $this->seed(ShopCatalogSeeder::class);
        $this->search = app(KnowledgeSearch::class);
        $this->id = $this->productId(self::ESCAPE);
    }

    private function productId(string $slug): string
    {
        return (string) Product::where('duong_dan_tinh', $slug)->sole()->getKey();
    }

    private function publish(string $slug): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        foreach (['sp-', 'co-'] as $prefix) {
            $row = app(SourceImporter::class)->stage($prefix.$slug);
            app(KnowledgeReview::class)->decide($admin, (string) $row->id, $row->dau_noi_dung, true);
        }
    }

    public function test_conflicting_edition_is_rejected_even_without_a_height_and_after_approval(): void
    {
        $queries = ['Giant Escape 3 đời 2025 dùng tay đề gì?', 'Giant Escape 3 bản VN 2024',
            'Escape 3 US 2024 và 2025', 'Giant Escape 3 đời 2025 khung nào?', 'Giant Escape 3 bản Mỹ và Anh 2024',
            'Giant Escape 3 đời 2025 cao 1m70 chọn khung nào?', 'Giant Escape 3 phiên bản Đức 2024',
            'Giant Escape 3 bản DE 2024 dùng lốp gì?', 'Escape 3 bản MA dùng lốp gì?', 'Giant Escape 3 Anh dùng tay đề gì?',
            'Giant Escape 3 ban de 2024 dung tay de gi?'];
        foreach (['sp-', 'co-'] as $prefix) {
            app(SourceImporter::class)->stage($prefix.self::ESCAPE);
        }
        $this->assertSame([], $this->search->search('Giant Escape 3 bản US 2024', null, $this->id));
        foreach (['preview', 'search'] as $method) {
            if ($method === 'search') {
                $this->publish(self::ESCAPE);
            }
            foreach ([null, 'san_pham', 'bang_co'] as $type) {
                foreach ($queries as $question) {
                    $this->assertCount(0, $this->search->$method($question, $type, $this->id), $question);
                }
            }
            $this->assertSame('sp-giant-escape-3', $this->search->$method('Giant Escape 3 bản US 2024', null, $this->id)[0]['ma_nguon']);
            $this->assertSame('co-giant-escape-3', $this->search->$method('Bảng cỡ Escape 3 bản US 2024', null, $this->id)[0]['ma_nguon']);
            $this->assertSame('co-giant-escape-3', $this->search->$method('Giant Escape 3 khung cỡ nào?', null, $this->id)[0]['ma_nguon']);
            $this->assertSame([], $this->search->$method('  ?', 'bang_co', $this->id));
            $this->assertSame([], $this->search->$method('cho mình hỏi', 'bang_co', $this->id));
        }
    }

    public function test_every_verified_model_name_is_exclusive_and_its_frame_matches_the_reference(): void
    {
        $importer = app(SourceImporter::class);
        $models = [];
        foreach (app(SourceReferences::class)->entries() as $code => $ref) {
            if (isset($ref['thong_so_hang']['Khung'])) {
                $models[$code] = [$importer->stage($code), $ref['thong_so_hang']['Khung']];
            }
        }
        $this->assertCount(24, $models);
        foreach ($models as $code => [$model, $material]) {
            $question = $model->metadata['ten_san_pham'].' dùng khung gì?';
            foreach ($models as $selected => [$candidate]) {
                $hits = $this->search->preview($question, null, (string) $candidate->ma_san_pham);
                $this->assertSame($code === $selected ? [$code] : [], array_column($hits, 'ma_nguon'), "$question · $selected");
                if ($hits) {
                    $this->assertSame(['Khung' => $material], $hits[0]['thong_so_phu_hop']);
                }
            }
        }
    }

    public function test_both_endpoints_of_every_chart_preserve_all_overlapping_frames(): void
    {
        $importer = app(SourceImporter::class);
        $count = 0;
        foreach (app(SourceReferences::class)->entries() as $code => $ref) {
            if (! str_starts_with($code, 'co-')) {
                continue;
            }
            $source = $importer->stage($code);
            $ranges = $source->du_lieu_co['khoang'];
            foreach ($ranges as $row) {
                foreach ([$row['tu'], $row['den']] as $height) {
                    $question = "Cao $height cm đi size {$row['khung']} có vừa không?";
                    $hits = $this->search->preview($question, null, (string) $source->ma_san_pham);
                    $this->assertSame([$code], array_column($hits, 'ma_nguon'), $question);
                    $this->assertSame('phu_hop', $hits[0]['ket_qua_khung_hoi']);
                    $expected = collect($ranges)->where('tu', '<=', $height)->where('den', '>=', $height)->pluck('khung')->all();
                    $this->assertEqualsCanonicalizing($expected, array_column($hits[0]['khoang_phu_hop'], 'khung'));
                    $count++;
                }
            }
        }
        $this->assertSame(142, $count);
    }

    public function test_nearby_models_do_not_share_frame_facts(): void
    {
        $models = ['giant-revolt-2' => 'Nhôm', 'giant-revolt-advanced-2' => 'Carbon'];
        foreach (array_keys($models) as $slug) {
            $this->publish($slug);
        }
        foreach ($models as $selected => $material) {
            $id = $this->productId($selected);
            foreach (array_keys($models) as $mentioned) {
                $question = str_replace('-', ' ', $mentioned).' dùng khung gì?';
                $hits = $this->search->search($question, null, $id);
                if ($selected !== $mentioned) {
                    $this->assertCount(0, $hits);
                } else {
                    $this->assertCount(1, $hits);
                    $this->assertStringStartsWith($material, $hits[0]['thong_so_phu_hop']['Khung']);
                }
            }
        }
    }

    public function test_missing_fields_do_not_get_a_citation_for_an_unrelated_fact(): void
    {
        $this->publish(self::ESCAPE);
        foreach (['Giant Escape 3 đời 2024 dùng phanh gì?', 'Giant Escape 3 thắng gì?', 'Giant Escape 3 phuộc gì?',
            'Giant Escape 3 lốp và phanh gì?', 'Giant Escape 3 tay đề Shimano Sora', 'Giá Giant Escape 3 bao nhiêu?'] as $q) {
            $this->assertCount(0, $this->search->search($q, null, $this->id), $q);
        }
        $hit = $this->search->search('Escape 3 tay đề và cỡ bánh?', null, $this->id);
        $this->assertSame(['Cỡ bánh' => '700C', 'Tay đề' => 'Shimano ST-EF41 3×7'], $hit[0]['thong_so_phu_hop']);
        $this->assertStringContainsString('Shimano ST-EF41', $hit[0]['noi_dung']);
        $this->assertCount(1, $this->search->search('Giant Escape 3 lốp 700x38C đúng không?', null, $this->id));
        $this->assertCount(0, $this->search->search('Giant Escape 3 lốp 700x40C đúng không?', null, $this->id));
        $this->assertCount(0, $this->search->search('Khung xe cao 170cm có vừa không?', null, $this->id));
        Http::assertNothingSent();
    }

    public function test_short_heights_and_requested_frame_are_distinct_from_the_full_set_of_candidates(): void
    {
        $this->publish(self::ESCAPE);
        foreach (['1m7', '1 m 70', '1,7 m', '1.70m', '170 cm', '1 mét 70', '1M70'] as $height) {
            $hit = $this->search->search("Mình cao $height, đi size M có vừa không?", null, $this->id);
            $this->assertCount(1, $hit, $height);
            $this->assertSame(['S', 'M'], array_column($hit[0]['khoang_phu_hop'], 'khung'));
            $this->assertSame('M', $hit[0]['khung_hoi']);
            $this->assertSame('phu_hop', $hit[0]['ket_qua_khung_hoi']);
        }
        foreach (['L' => 'ngoai_khoang', 'M/L' => 'khong_co_du_lieu'] as $label => $state) {
            $hit = $this->search->search("Cao 1m65 đi size $label được không?", null, $this->id);
            $this->assertSame($state, $hit[0]['ket_qua_khung_hoi']);
            $this->assertSame(['S'], array_column($hit[0]['khoang_phu_hop'], 'khung'));
        }
        $this->assertSame([], $this->search->search('Cao 1m07 nên đi khung gì?', null, $this->id)[0]['khoang_phu_hop']);
        foreach (['1m70 nên đi cỡ gì?', 'Toi cao 1m7 di size nao la hop ly?', 'Em cao 1m70, nặng 60kg, nhờ shop tư vấn chọn size xe phù hợp',
            'Mình cao 1m70, muốn biết size M có phù hợp với mình ko?'] as $q) {
            $hit = $this->search->search($q, null, $this->id);
            $this->assertSame(['S', 'M'], array_column($hit[0]['khoang_phu_hop'], 'khung'), $q);
        }
    }

    public function test_incomplete_or_ambiguous_measurements_cannot_drop_into_generic_search(): void
    {
        $this->publish(self::ESCAPE);
        foreach (['-170 cm', '−170 cm', '1m700', '1,700 m', '1m7 hoặc 170 cm', '1m65–1m75', '1m7 và 1m8', '1m70 size S hay M',
            '1m70 tay đề', '1m70 size ZZ', '170 cm chiều cao yên', '170 cm chiều dài khung', '1m7 giá 5 triệu',
            '- 170 cm', '1m7 mặc size M', '1m7 đi size M, L'] as $bad) {
            $q = "Giant Escape 3 cao $bad chọn khung nào?";
            $this->assertCount(0, $this->search->search($q, null, $this->id), $q);
        }
    }

    public function test_evaluation_fails_when_the_first_source_is_right_but_the_answer_is_wrong(): void
    {
        $this->publish(self::ESCAPE);
        $cases = [
            ['id' => 'F1', 'question' => 'Cao 1m70 chọn size M được không?', 'slug' => self::ESCAPE,
                'code' => 'co-'.self::ESCAPE, 'version' => 1, 'khung' => ['S'], 'khung_hoi' => 'M', 'ket_qua_khung_hoi' => 'ngoai_khoang'],
            ['id' => 'F2', 'question' => 'Tay đề Giant Escape 3?', 'slug' => self::ESCAPE,
                'code' => 'sp-'.self::ESCAPE, 'version' => 1, 'thong_so' => ['Tay đề' => 'Shimano Sora']],
            ['id' => 'F3', 'question' => 'Giant Escape 3 bản VN', 'slug' => self::ESCAPE, 'code' => null, 'version' => null],
        ];
        $path = tempnam(sys_get_temp_dir(), 'answers');
        try {
            $this->app->instance(KnowledgeEvaluationSet::class, new KnowledgeEvaluationSet($path));
            file_put_contents($path, json_encode($cases, JSON_THROW_ON_ERROR));
            $this->assertSame(1, Artisan::call('rag:evaluate'));
            $out = Artisan::output();
            foreach (['Hit@4 2/2', 'Thông số đúng ở hạng 1 · 0/1', 'Tập cỡ khung đúng ở hạng 1 · 0/1', 'Cỡ được hỏi đúng ở hạng 1 · 0/1'] as $line) {
                $this->assertStringContainsString($line, $out);
            }
            $cases[0]['khung'] = ['M', 'S'];
            $cases[0]['ket_qua_khung_hoi'] = 'phu_hop';
            $cases[1]['thong_so'] = ['Tay đề' => 'Shimano ST-EF41 3×7'];
            file_put_contents($path, json_encode($cases, JSON_THROW_ON_ERROR));
            $this->assertSame(0, Artisan::call('rag:evaluate'));

            foreach ([
                [0, ['khung' => null]], [0, ['khung' => ['M', 'M']]], [0, ['khung' => ['M', 'ML', 'M/L']]], [0, ['khung' => ['S']]],
                [0, ['khung' => ['M', 42]]], [0, ['khung' => ['S' => 'M']]], [0, ['khung_hoi' => '!?']],
                [0, ['ket_qua_khung_hoi' => 'khong_co_du_lieu']], [0, ['ket_qua_khung_hoi' => null]],
                [1, ['thong_so' => ['Giá' => 'x']]], [1, ['thong_so' => []]], [1, ['thong_so' => ['Lốp' => ' ']]],
                [1, ['khung' => []]], [2, ['khung' => []]], [2, ['thong_so' => ['Phanh' => 'x']]],
            ] as [$index,$override]) {
                $bad = $cases;
                $bad[$index] = array_replace($bad[$index], $override);
                file_put_contents($path, json_encode($bad, JSON_THROW_ON_ERROR));
                $this->assertSame(1, Artisan::call('rag:evaluate'));
                $this->assertStringNotContainsString('Hit@4', Artisan::output());
            }
        } finally {
            unlink($path);
        }
    }

    public function test_chart_without_measurement_does_not_count_as_a_computed_empty_range(): void
    {
        $this->publish(self::ESCAPE);
        $cases = [
            ['id' => 'C1', 'question' => 'Bảng cỡ Giant Escape 3', 'slug' => self::ESCAPE,
                'code' => 'co-'.self::ESCAPE, 'version' => 1, 'khung' => []],
            ['id' => 'C2', 'question' => 'Giant Escape 3 bản VN', 'slug' => self::ESCAPE, 'code' => null, 'version' => null],
        ];
        $path = tempnam(sys_get_temp_dir(), 'charts');
        try {
            $this->app->instance(KnowledgeEvaluationSet::class, new KnowledgeEvaluationSet($path));
            file_put_contents($path, json_encode($cases, JSON_THROW_ON_ERROR));
            $this->assertSame(1, Artisan::call('rag:evaluate'));
            $this->assertStringContainsString('Tập cỡ khung đúng ở hạng 1 · 0/1', Artisan::output());
            $cases[0]['question'] = 'Giant Escape 3 cao 195 cm chọn khung nào?';
            file_put_contents($path, json_encode($cases, JSON_THROW_ON_ERROR));
            $this->assertSame(0, Artisan::call('rag:evaluate'));
        } finally {
            unlink($path);
        }
    }

    public function test_cli_shows_the_requested_size_result_and_only_supported_attribute_values(): void
    {
        $this->publish(self::ESCAPE);
        $this->artisan('rag:search', ['question' => 'Cao 1m7 đi size L có vừa không?', '--product' => self::ESCAPE])
            ->expectsOutputToContain('Khung L nằm ngoài khoảng')
            ->expectsOutputToContain('S, M')
            ->assertSuccessful();
        $this->artisan('rag:search', ['question' => 'Escape 3 dùng tay đề gì?', '--product' => self::ESCAPE])
            ->expectsOutputToContain('Thông số đối chiếu · Tay đề · Shimano ST-EF41')
            ->assertSuccessful();
        $this->artisan('rag:search', ['question' => 'Giant Escape 3 đời 2025', '--product' => self::ESCAPE])
            ->expectsOutputToContain('Chưa có nguồn phù hợp.')
            ->assertSuccessful();
    }
}
