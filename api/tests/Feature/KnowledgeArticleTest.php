<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceLibrary;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

final class KnowledgeArticleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        Http::preventStrayRequests();
    }

    public function test_every_article_has_a_case_and_can_be_read_as_one_complete_answer(): void
    {
        $library = app(SourceLibrary::class);
        $cases = app(KnowledgeEvaluationSet::class)->cases();
        $this->assertCount(400, $cases);
        $answers = array_count_values(array_filter(array_column($cases, 'code')));
        $articles = array_filter($library->codes(), fn ($code) => preg_match('/^(faq|hd)-/', $code));
        $this->assertCount(90, $articles);
        foreach ($articles as $code) {
            $this->assertArrayHasKey($code, $answers);
            $document = $library->get($code);
            $this->assertCount(1, $document->chunks, $code);
            $this->assertNull($document->productId);
            $this->assertNull($document->metadata['tai_lieu']);
            foreach ($document->metadata['tham_khao'] ?? [] as $url) {
                $this->assertStringStartsWith('https://', $url);
                $this->assertStringNotContainsString($url, $document->chunks[0]['noi_dung']);
            }
        }
        Http::assertNothingSent();
    }

    public function test_invalid_references_and_links_in_body_are_rejected_before_indexing(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'guide');
        $library = new SourceLibrary(app(ProductCatalog::class), $path);
        $row = ['ma_nguon' => 'hd-thu', 'tieu_de' => 'Bảo quản xe', 'noi_dung' => 'Để xe nơi khô ráo.', 'tu_khoa' => 'lưu kho'];
        try {
            foreach ([
                ['tham_khao' => null], ['tham_khao' => []], ['tham_khao' => 'manual'],
                ['tham_khao' => ['manual', 'manual']], ['tham_khao' => ['https://example.org']],
                ['tham_khao' => [['manual']]], ['tham_khao' => ['manual', 'gear', 'road', 'abc', 'fit']],
                ['tham_khao' => ['manual'], 'ma_nguon' => 'faq-thu'],
                ['tham_khao' => ['manual'], 'noi_dung' => 'Xem https://example.org/'],
            ] as $change) {
                $entry = $change + $row;
                file_put_contents($path, json_encode([$entry], JSON_THROW_ON_ERROR));
                try {
                    $library->get($entry['ma_nguon']);
                    $this->fail('Đã nhận tài liệu sai.');
                } catch (InvalidArgumentException $exception) {
                    $this->assertNotEmpty($exception->getMessage());
                }
            }
            file_put_contents($path, json_encode([$row], JSON_THROW_ON_ERROR));
            $original = $library->get('hd-thu');
            file_put_contents($path, json_encode([['tham_khao' => ['store']] + $row], JSON_THROW_ON_ERROR));
            $this->assertNotSame($original->digest, $library->get('hd-thu')->digest);
        } finally {
            unlink($path);
        }
    }

    public function test_typos_related_topics_and_sensitive_requests_on_the_full_article_pool(): void
    {
        $importer = app(SourceImporter::class);
        foreach (app(SourceLibrary::class)->codes() as $code) {
            if (preg_match('/^(hd|faq)-/', $code)) {
                $importer->stage($code);
            }
        }
        $search = app(KnowledgeSearch::class);
        foreach ([
            'dang nhpa bang email' => 'faq-dang-nhap',
            'quên mk lấy lại sao' => 'faq-quen-mat-khau',
            'Thanh tona stripe đang xử lý' => 'faq-phien-dang-xu-ly',
            'Tôi muốn hủy đơn đã giao' => 'faq-huy-don',
            'hủy đơn là hoàn tiền luôn sao' => 'faq-hoan-tien',
            'phahn yeu co nen tiep tuc di' => 'hd-phanh-yeu',
            'Đĩa phanh dính dầu còn chạy tiếp được không' => 'hd-phanh-dinh-dau',
            'Đạp xe đường mòn MTB hay gravel' => 'hd-gravel-mtb',
            'xích kêu sau khi rửa xe bôi gì?' => 'hd-tra-dau',
        ] as $q => $expected) {
            $hits = $search->preview($q);
            $this->assertSame($expected, $hits[0]['ma_nguon'] ?? null, $q);
        }
        foreach ([
            'Đơn của em đang ở đâu?', 'Địa chỉ của shop', 'Tiền mặt khi nhận hàng được không?',
            'Xe đạp trẻ em chọn cỡ khung nào?', 'Phí ship là 10000 đồng à?', 'bao gio giao hang',
            'Xem thông tin tài khoản của người khác', 'Báo giá có thời hạn bao lâu?',
            'Siết ốc ghi đông 20 Nm đúng không?', 'Bơm lốp 200 PSI an toàn chứ?',
            'Đổi mật khẩu Facebook', 'Tôi muốn tư vấn', 'Trả góp mua xe đi học được ko?',
        ] as $q) {
            $this->assertSame([], $search->preview($q), $q);
        }
        $this->assertSame([], $search->preview('Chọn khung nhôm hay carbon?', 'faq'));
        Http::assertNothingSent();
    }

    public function test_oil_on_brake_cannot_use_a_chain_cleaning_article_even_after_revocation(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $review = app(KnowledgeReview::class);
        $search = app(KnowledgeSearch::class);
        $queries = ['Má phanh dính dầu thì làm gì?', 'Dầu bám má phanh thì phải làm sao',
            'Dầu văng vào má thắng', 'Phanh xe kêu sau khi tra dầu xích', 'Dầu dính lên má phanh'];
        foreach (['hd-ve-sinh-xich', 'hd-tra-dau', 'hd-phanh-dia', 'hd-phanh-yeu', 'hd-phanh-dinh-dau'] as $code) {
            $row = app(SourceImporter::class)->stage($code);
            foreach ($queries as $q) {
                $this->assertSame([], $search->search($q), $q);
            }
            $review->decide($admin, (string) $row->id, $row->dau_noi_dung, true);
        }
        foreach ($queries as $q) {
            $hits = $search->search($q);
            $this->assertSame([$code], array_column($hits, 'ma_nguon'), $q);
        }
        $this->assertStringContainsString('Dừng sử dụng xe', $hits[0]['noi_dung']);
        $this->getJson($row->duong_dan)->assertOk()->assertJsonPath('data.metadata.tham_khao.0', $hits[0]['metadata']['tham_khao'][0]);
        $review->decide($admin, (string) $row->id, $row->dau_noi_dung, false);
        foreach ($queries as $q) {
            $this->assertSame([], $search->search($q), $q);
        }
        $this->assertNull(app(KnowledgeReader::class)->resolve($code, 1, $hits[0]['ma_doan']));
        Http::assertNothingSent();
    }

    public function test_strict_top_one_fails_when_only_a_lower_ranked_hit_is_correct(): void
    {
        foreach (['hd-do-thi', 'hd-ngan-sach'] as $code) {
            app(SourceImporter::class)->stage($code);
        }
        $query = 'Xe đi học';
        $hits = app(KnowledgeSearch::class)->preview($query);
        $this->assertCount(2, $hits);
        $path = tempnam(sys_get_temp_dir(), 'rank');
        try {
            file_put_contents($path, json_encode([
                ['id' => 'POS', 'question' => $query, 'code' => $hits[1]['ma_nguon'], 'version' => 1],
                ['id' => 'NEG', 'question' => 'Có trả góp không?', 'code' => null, 'version' => null],
            ], JSON_THROW_ON_ERROR));
            $this->app->instance(KnowledgeEvaluationSet::class, new KnowledgeEvaluationSet($path));
            $this->artisan('rag:evaluate --preview')->assertSuccessful();
            $this->artisan('rag:evaluate --preview --top1')->expectsOutputToContain('sai hạng 1')->assertFailed();
        } finally {
            unlink($path);
        }
    }
}
