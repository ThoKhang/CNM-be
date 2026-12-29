<?php

namespace Tests\Support;

use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\SourceLibrary;

/** Phiếu riêng cho đúng một bản mô phỏng khi thử nâng cấp và thu hồi. */
trait ReviewsFixture
{
    private function reviewFixture(string $code, ?SourceLibrary $library = null): void
    {
        $document = ($library ?? app(SourceLibrary::class))->get($code);
        $stamp = (new KnowledgeChecklist)->assessCatalog($document, app(ProductCatalog::class))['dau_hien_tai'];
        $path = tempnam(sys_get_temp_dir(), 'review-fixture');
        try {
            file_put_contents($path, json_encode([[
                'ket_luan' => 'de_nghi_duyet', 'doi_chieu' => 'Test',
                'ghi_chu' => 'Chỉ dùng trong giao dịch thử', 'nguon' => [$code => $stamp],
            ]], JSON_THROW_ON_ERROR));
            $this->app->instance(KnowledgeChecklist::class, new KnowledgeChecklist($path));
        } finally {
            unlink($path);
        }
    }
}
