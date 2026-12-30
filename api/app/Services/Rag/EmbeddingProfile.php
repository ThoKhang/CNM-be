<?php

namespace App\Services\Rag;

/** Chỉ so sánh các vector tạo bằng cùng mô hình và cùng quy ước định dạng văn bản. */
final readonly class EmbeddingProfile
{
    public const DIMENSIONS = 1536;

    public function __construct(
        public string $provider,
        public string $model,
        public string $format,
    ) {
        foreach ([[$provider, 32], [$model, 100], [$format, 32]] as [$value, $limit]) {
            if (strlen($value) > $limit || ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/', $value)) {
                throw new EmbeddingException('Định danh embedding không hợp lệ.');
            }
        }
        if (config('rag.dimensions') !== self::DIMENSIONS) {
            throw new EmbeddingException('MySQL của dự án yêu cầu RAG_DIMENSIONS=1536.');
        }
    }

    public function attributes(): array
    {
        return [
            'nha_cung_cap' => $this->provider,
            'mo_hinh' => $this->model,
            'so_chieu' => self::DIMENSIONS,
            'dinh_dang' => $this->format,
        ];
    }
}
