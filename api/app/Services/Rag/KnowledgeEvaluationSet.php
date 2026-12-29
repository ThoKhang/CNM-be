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

        return $this->validate($cases);
    }

    public function validate(array $cases): array
    {
        if (! array_is_list($cases)) {
            throw new InvalidArgumentException('Cần một danh sách câu truy hồi.');
        }
        $ids = [];
        $positives = 0;
        foreach ($cases as $index => $case) {
            if (! is_array($case)) {
                throw new InvalidArgumentException('Câu thử phải là đối tượng JSON.');
            }
            $id = $case['id'] ?? null;
            $question = $case['question'] ?? null;
            $type = $case['type'] ?? null;
            $slug = $case['slug'] ?? null;
            $code = $case['code'] ?? null;
            $version = $case['version'] ?? null;
            $pinned = array_key_exists('dau_tu_lieu', $case) || array_key_exists('dau_bai', $case);
            $stamp = $slug === null ? 'dau_bai' : 'dau_tu_lieu';
            if (! is_string($id) || ! preg_match('/\A[a-zA-Z0-9_-]+\z/', $id) || isset($ids[$id])
                || ! is_string($question) || mb_strlen($question) > 1000 || ! LocalIndex::terms(LocalIndex::normalize($question))
                || ! array_key_exists('code', $case) || array_key_exists('version', $case) === $pinned
                || array_diff(array_keys($case), ['id', 'question', 'type', 'slug', 'code', 'version', $stamp,
                    'thong_so', 'khung', 'khung_hoi', 'ket_qua_khung_hoi'])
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
            $this->validateExpectations($case);
            if (! $pinned && $code === null && $version === null) {
                continue;
            }
            $allowed = $type === null ? array_values($targets) : [$targets[$type]];
            $validTarget = $pinned
                ? is_string($case[$stamp]) && preg_match('/\A[a-f0-9]{64}\z/', $case[$stamp])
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

    /** Không có nguồn, có bảng nhưng không có cỡ phù hợp, và thiếu nhãn là ba kết quả khác nhau. */
    private function validateExpectations(array $case): void
    {
        $id = $case['id'];
        $code = is_string($case['code']) ? $case['code'] : '';
        if (array_key_exists('thong_so', $case)) {
            $fields = $case['thong_so'];
            if (! str_starts_with($code, 'sp-') || ! is_array($fields) || $fields === []
                || array_diff(array_keys($fields), ProductQuestion::fieldNames())
                || ! array_all($fields, fn ($value) => is_string($value) && mb_trim($value) !== '' && mb_strlen($value) <= 200)) {
                throw new InvalidArgumentException("$id · Đáp án thông số sản phẩm không hợp lệ.");
            }
        }
        $frame = static fn ($name) => is_string($name) && preg_match('~\A(?:XXS|XS|S|M|M/L|ML|L|XL|XXL|[3-7]\d)\z~', $name);
        if (array_key_exists('khung', $case)) {
            $frames = $case['khung'];
            if (! str_starts_with($code, 'co-') || ! is_array($frames) || ! array_is_list($frames)
                || ! array_all($frames, $frame)
                || count(array_unique(str_replace('M/L', 'ML', $frames))) !== count($frames)) {
                throw new InvalidArgumentException("$id · Đáp án cỡ khung không hợp lệ.");
            }
        }
        if (array_key_exists('khung_hoi', $case) || array_key_exists('ket_qua_khung_hoi', $case)) {
            $requested = $case['khung_hoi'] ?? null;
            $status = $case['ket_qua_khung_hoi'] ?? null;
            if (! isset($case['khung']) || ! $frame($requested)
                || ! in_array($status, ['phu_hop', 'ngoai_khoang', 'khong_co_du_lieu'], true)
                || ($status === 'phu_hop') !== in_array(str_replace('M/L', 'ML', $requested), str_replace('M/L', 'ML', $case['khung']), true)) {
                throw new InvalidArgumentException("$id · Cỡ được hỏi và kết luận mâu thuẫn.");
            }
        }
    }
}
