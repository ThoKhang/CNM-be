<?php

namespace App\Services\Rag;

use InvalidArgumentException;

final class KnowledgeEvaluationSet
{
    public function __construct(private readonly ?string $path = null) {}

    /** Không cho câu thiếu đáp án, sai phạm vi hoặc sai kiểu được tính là trả rỗng đúng. */
    public function cases(): array
    {
        $cases = (new KnowledgeFile($this->path ?? resource_path('rag/development.json')))->read();
        $ids = [];
        $positives = 0;
        foreach ($cases as $index => $case) {
            $id = $case['id'] ?? null;
            $question = $case['question'] ?? null;
            $type = $case['type'] ?? null;
            $slug = $case['slug'] ?? null;
            $code = $case['code'] ?? null;
            $version = $case['version'] ?? null;
            $pinned = array_key_exists('dau_tu_lieu', $case);
            if (! is_string($id) || ! preg_match('/\A[a-zA-Z0-9_-]+\z/', $id) || isset($ids[$id])
                || ! is_string($question) || mb_strlen($question) > 1000 || ! LocalIndex::terms(LocalIndex::normalize($question))
                || ! array_key_exists('code', $case) || array_key_exists('version', $case) === $pinned
                || array_diff(array_keys($case), ['id', 'question', 'type', 'slug', 'code', 'version', 'dau_tu_lieu'])
                || ($slug !== null && (! is_string($slug) || strlen($slug) > 280 || ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)))) {
                throw new InvalidArgumentException('Dữ liệu câu thử không hợp lệ hoặc trùng ID tại dòng dữ liệu '.($index + 1).'.');
            }
            $ids[$id] = true;
            $targets = $slug === null
                ? ['faq' => 'faq-', 'huong_dan' => 'hd-']
                : ['san_pham' => KnowledgeCode::product($slug), 'bang_co' => KnowledgeCode::chart($slug)];
            if ($type !== null && (! is_string($type) || ! isset($targets[$type]))) {
                throw new InvalidArgumentException("$id · Loại nguồn không khớp phạm vi câu hỏi.");
            }
            if (! $pinned && $code === null && $version === null) {
                continue;
            }
            $allowed = $type === null ? array_values($targets) : [$targets[$type]];
            $validTarget = $pinned
                ? $slug !== null && is_string($case['dau_tu_lieu']) && preg_match('/\A[a-f0-9]{64}\z/', $case['dau_tu_lieu'])
                : is_int($version) && $version > 0;
            if (! is_string($code) || ! KnowledgeCode::valid($code) || ! $validTarget
                || ! array_any($allowed, fn ($target) => $slug === null ? str_starts_with($code, $target) : $code === $target)) {
                throw new InvalidArgumentException("$id · Sai mã, phiên bản hoặc mẫu xe trong đáp án.");
            }
            $positives++;
        }
        if ($positives === 0 || $positives === count($cases)) {
            throw new InvalidArgumentException('Bộ đánh giá cần cả câu có nguồn và câu cần trả rỗng.');
        }

        return $cases;
    }
}
