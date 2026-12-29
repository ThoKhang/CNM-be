<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceLibrary;
use App\Services\Rag\SourceReferences;
use Database\Seeders\ShopCatalogSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

final class KnowledgeEditionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        Http::preventStrayRequests();
        $this->seed(ShopCatalogSeeder::class);
    }

    public function test_every_accessory_field_can_be_looked_up_only_for_its_own_model(): void
    {
        $search = app(KnowledgeSearch::class);
        $models = [];
        foreach ((new SourceReferences)->entries() as $code => $ref) {
            $specs = $ref['thong_so_hang'] ?? [];
            if (! $specs || isset($specs['Khung'])) {
                continue;
            }
            $source = app(SourceImporter::class)->stage($code);
            $this->assertArrayNotHasKey('nam_mau', $ref);
            $this->assertArrayNotHasKey('goi_y_bien_soan', $source->metadata['tai_lieu']);
            foreach (['Cách chọn', 'Cách dùng'] as $intent) {
                $q = $intent.' '.$source->metadata['ten_san_pham'].'?';
                $hits = $search->preview($q, null, (string) $source->ma_san_pham);
                $this->assertSame([$intent => $ref['goi_y_bien_soan'][$intent]], $hits[0]['thong_so_phu_hop'] ?? null, $q);
                $this->assertStringContainsString('Gợi ý do nhóm biên soạn', $hits[0]['noi_dung']);
            }
            $models[$code] = [$source->metadata['ten_san_pham'], (string) $source->ma_san_pham, $specs];
        }
        $this->assertCount(12, $models);
        foreach ($models as $code => [$name,$id,$specs]) {
            foreach ($specs as $field => $value) {
                $hit = $search->preview("$name $field?", null, $id);
                $this->assertSame([$field => $value], $hit[0]['thong_so_phu_hop'] ?? null, "$name $field");
                $this->assertStringContainsString("$field: $value.", $hit[0]['noi_dung']);
            }
            foreach ($models as $other => [$mentioned]) {
                $q = $mentioned.' '.array_key_first($specs).'?';
                $hits = $search->preview($q, null, $id);
                $this->assertSame($other === $code ? [$code] : [], array_column($hits, 'ma_nguon'), "$name / $q");
            }
            $this->assertSame([], $search->preview("$name đời 2026 ".array_key_first($specs).'?', null, $id));
            $this->assertSame([], $search->preview('Cao 1m70 chọn cỡ nào?', null, $id));
        }
        Http::assertNothingSent();
    }

    public function test_model_suffixes_and_explicit_reference_codes_survive_normalization(): void
    {
        $search = app(KnowledgeSearch::class);
        foreach ([
            ['sp-lezyne-ktv-drive-pro-plus-rear', 'KTV Drive Pro', ' Rear'],
            ['sp-lezyne-lite-drive-1200-plus', 'Lite Drive 1200', ''],
        ] as [$code, $name, $suffix]) {
            $row = app(SourceImporter::class)->stage($code);
            $id = (string) $row->ma_san_pham;
            foreach (['+', ' Plus'] as $marker) {
                $q = $name.$marker.$suffix.' sạc qua cổng nào?';
                $this->assertSame(['Cổng sạc' => 'USB-C'], $search->preview($q, null, $id)[0]['thong_so_phu_hop'] ?? null, $q);
            }
            $this->assertSame([], $search->preview($name.$suffix.' sáng bao nhiêu lumen?', null, $id));
        }
        $bottle = app(SourceImporter::class)->stage('sp-camelbak-podium-24oz');
        $id = (string) $bottle->ma_san_pham;
        $hit = $search->preview('Bình CamelBak Podium 24 oz mã hãng CB-1875 nặng bao nhiêu?', null, $id);
        $this->assertSame(['Khối lượng' => '77 g'], $hit[0]['thong_so_phu_hop'] ?? null);
        $this->assertSame([], $search->preview('Podium 24 oz mã hãng CB-1874 nặng bao nhiêu?', null, $id));
    }

    public function test_pump_limit_cannot_be_used_as_a_tire_pressure_recommendation(): void
    {
        $pump = app(SourceImporter::class)->stage('sp-lezyne-pressure-drive');
        $id = (string) $pump->ma_san_pham;
        $search = app(KnowledgeSearch::class);
        foreach (['Nên bơm bao nhiêu psi?', 'Áp suất khuyến nghị?', 'Lốp xe cần bơm bao nhiêu psi?'] as $q) {
            $this->assertSame([], $search->preview($q, null, $id), $q);
        }
        $hit = $search->preview('Bơm được tối đa bao nhiêu psi?', null, $id);
        $this->assertSame($pump->metadata['tai_lieu']['thong_so_hang']['Áp suất tối đa'],
            $hit[0]['thong_so_phu_hop']['Áp suất tối đa'] ?? null);
    }

    public function test_unknown_year_and_unknown_frame_stay_unknown_after_approval(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $search = app(KnowledgeSearch::class);
        $slug = 'trek-domane-al-2-gen-4';
        foreach (['sp-', 'co-'] as $prefix) {
            $row = app(SourceImporter::class)->stage($prefix.$slug);
            $id = (string) $row->ma_san_pham;
            // Tái hiện bản đã được duyệt trước khi chặn bảng thiếu cỡ. Kiểm bộ đọc với dữ liệu cũ.
            $row->forceFill(['nguoi_duyet' => $admin->getKey(), 'ngay_duyet' => now(),
                'cong_khai' => true, 'dang_dung' => true])->save();
        }
        $this->assertSame([], $search->search('Cao 168 cm đi xe đời 2024 size 52?', null, $id));
        $this->assertSame([], $search->search('Domane AL 2 Gen 4 đời nào?', null, $id));
        $this->assertSame([], $search->search('Domane AL 2 Gen 4 bản US dùng phanh gì?', null, $id));
        $this->assertSame([], $search->search('Domane AL 2 Gen 4 mã 5301358 dùng phanh gì?', null, $id));
        $hit = $search->search('Domane AL 2 Gen 4 mã 5301359 dùng phanh gì?', null, $id)[0];
        $this->assertSame('Đĩa cơ Tektro C550', $hit['thong_so_phu_hop']['Phanh']);
        $this->assertSame($hit, $search->search('Domane AL 2 Gen 4 mã hãng 5301359 phanh gì?', null, $id)[0]);
        $this->assertArrayNotHasKey('nam_mau', $hit['metadata']['tai_lieu']);
        $hit = $search->search('Cao 168 cm đi size 50?', null, $id)[0];
        $this->assertSame('khong_co_du_lieu', $hit['ket_qua_khung_hoi']);
        $this->assertSame(['52', '54'], array_column($hit['khoang_phu_hop'], 'khung'));
        $this->assertStringContainsString('chưa bao phủ hết', $hit['noi_dung']);
        $this->travelTo(now('UTC')->setDate(2027, 6, 29)->startOfDay());
        $this->assertSame([], $search->search('Phanh gì?', null, $id));
        $this->assertNull(app(KnowledgeReader::class)->sizeRanges($id, 168));
    }

    public function test_accessory_upgrade_keeps_the_old_version_and_revocation_blocks_reuse(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'empty-ref');
        try {
            file_put_contents($file, '[]');
            $legacy = new SourceImporter(new SourceLibrary(app(ProductCatalog::class), references: new SourceReferences($file)));
            $code = 'sp-camelbak-podium-24oz';
            $old = $legacy->stage($code);
            $this->assertSame(1, $old->phien_ban);
            $source = app(SourceImporter::class)->stage($code);
            $this->assertSame(2, $source->phien_ban);
            $this->assertSame($source->id, app(SourceImporter::class)->stage($code)->id);
            $this->assertNull($old->refresh()->metadata['tai_lieu']);
            $id = (string) $source->ma_san_pham;
            $search = app(KnowledgeSearch::class);
            $question = 'Khối lượng Podium 24oz CB-1875?';
            $this->assertSame([], $search->search($question, null, $id));
            $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
            $review = app(KnowledgeReview::class);
            $review->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
            $hit = $search->search($question, null, $id)[0];
            $this->assertSame('77 g', $hit['thong_so_phu_hop']['Khối lượng']);
            $this->assertSame([], $search->search('Khối lượng Podium 24oz CB-1902?', null, $id));
            $review->decide($admin, (string) $source->id, $source->dau_noi_dung, false);
            $this->assertSame([], $search->search($question, null, $id));
            $this->assertNull(app(KnowledgeReader::class)->resolve($code, 2, $hit['ma_doan']));
        } finally {
            unlink($file);
        }
    }

    public function test_bad_accessory_identifiers_units_and_mixed_chart_editions_are_rejected(): void
    {
        $all = (new SourceReferences)->entries();
        $file = tempnam(sys_get_temp_dir(), 'edited-references');
        $library = new SourceLibrary(app(ProductCatalog::class), references: new SourceReferences($file));
        $bottle = 'sp-camelbak-podium-24oz';
        $light = 'sp-lezyne-hecto-drive-500xl';
        $chart = 'co-cannondale-quick-3';
        try {
            foreach ([
                [$bottle, ['ma_hang' => 'CB-1874']], [$bottle, ['nam_mau' => 2026]], [$bottle, ['het_hieu_luc' => null]],
                [$bottle, ['thi_truong' => 'VN']], [$bottle, ['url' => 'https://www.camelbak.com.example.org/product/b/CB-1875.html']],
                [$light, ['url' => 'https://example.lezyne.com/products/hecto-drive-500xl-1']],
                [$light, ['thong_so_hang' => ['Dung lượng pin' => '650 lm']]],
                [$light, ['thong_so_hang' => ['Giá' => '12']]], [$light, ['thong_so_hang' => ['Độ sáng tối đa' => '-1 lm']]],
                [$chart, ['ma_hang' => 'C26503U']], [$chart, ['nam_mau' => 2023]], [$chart, ['thi_truong' => 'INT']],
                [$chart, ['url_bo_sung' => 'https://www.cannondale.com/en-us/api/products/9999-COLL2026']],
                ['co-specialized-allez-sport', ['url_bo_sung' => 'https://resources.specialized.com/image/../fake']],
            ] as [$code,$change]) {
                $rows = [$code => array_replace_recursive($all[$code], $change)];
                if (str_starts_with($code, 'co-')) {
                    $rows[] = $all['sp-'.substr($code, 3)];
                }
                file_put_contents($file, json_encode(array_values($rows), JSON_THROW_ON_ERROR));
                try {
                    $library->get($code, forEvidence: true);
                    $this->fail("Dữ liệu không hợp lệ vẫn được nhận cho $code");
                } catch (InvalidArgumentException $e) {
                    $this->assertNotEmpty($e->getMessage());
                }
            }
            $changed = $all[$bottle];
            $changed['goi_y_bien_soan']['Cách chọn'] = 'Chọn bản khác';
            file_put_contents($file, json_encode([$changed], JSON_THROW_ON_ERROR));
            try {
                $library->get($bottle);
                $this->fail('Thay gợi ý phải kiểm lại dấu.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Nội dung đã đổi', $e->getMessage());
            }
            $edited = $all[$light];
            $edited['thong_so_hang']['Độ sáng tối đa'] = '600 lm';
            file_put_contents($file, json_encode([$edited], JSON_THROW_ON_ERROR));
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('Nội dung đã đổi');
            $library->get($light);
        } finally {
            unlink($file);
        }
    }
}
