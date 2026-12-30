<?php

namespace App\Services\Chat\Evaluation;

use App\Services\Rag\KnowledgeCode;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\LocalIndex;
use InvalidArgumentException;

/** Bộ chấm nằm ngoài thư viện nguồn và không tham gia khâu lập chỉ mục. */
final readonly class BenchmarkSet
{
    public const BASELINE = '01171c4b908c177fc2a4e0c6db53faf0fab63a938a68d424a312c46d4d8a9960';

    private const SUITES = [
        '31d' => self::BASELINE,
        '31d-v1' => '8c78a89bfa5760751550ee1bbb264e40fcc5cf829e6bf0f7a0125313cdc49b95',
        '32c' => 'ca3c2a00dd895b80472141ca02c077bcddc5570b9841d0480da1823304a617b9',
        '31e' => 'f72c55e716c635b3d420ef494f581605dffcc439bbb468f7f63c37fe0e994a36',
    ];

    private const MODES = [
        'sku', 'tu_van', 'so_sanh', 'hoi_lai', 'khong_khop', 'thieu_nguon', 'huong_dan_thao_tac', 'don_cua_toi',
    ];

    private const FILTERS = [
        'ma_sku', 'nhom', 'danh_muc', 'mau_xe', 'muc_dich', 'thuong_hieu', 'uu_tien_thuong_hieu', 'loai_tru_thuong_hieu',
        'chat_lieu', 'uu_tien_chat_lieu', 'loai_tru_chat_lieu', 'mau_sac', 'uu_tien_mau_sac', 'loai_tru_mau_sac',
        'kich_thuoc_khung', 'kich_thuoc_banh', 'chieu_cao_cm', 'vi_tri', 'loai_bom', 'co_3d', 'uu_tien_3d',
        'gia_tu', 'gom_gia_tu', 'gia_den', 'gom_gia_den', 'gia_mong_muon', 'gia_re_nhat',
    ];

    public array $retrieval;

    public array $advice;

    public string $fingerprint;

    public function __construct(?string $input = null, string $suite = '31d')
    {
        if (! isset(self::SUITES[$suite]) || ($input !== null && $suite !== '31d')) {
            throw new InvalidArgumentException('Chọn bộ 31d, 31d-v1, 31e, 32c hoặc truyền riêng bằng --stdin.');
        }
        $raw = $input ?? @file_get_contents(resource_path("evaluation/$suite.json"), length: KnowledgeFile::MAX_BYTES + 1);
        if (! is_string($raw) || strlen($raw) > KnowledgeFile::MAX_BYTES) {
            throw new InvalidArgumentException('Thiếu bộ đánh giá hoặc dữ liệu vượt 1 MiB.');
        }
        $raw = str_replace("\r\n", "\n", $raw);
        $this->fingerprint = hash('sha256', $raw);
        if ($input === null && ! hash_equals(self::SUITES[$suite], $this->fingerprint)) {
            throw new InvalidArgumentException("Bộ $suite khác bản đã khóa.");
        }
        $data = KnowledgeFile::decode($raw, 'benchmark', false);
        // {} hoặc {"0":...} không được coi là danh sách đáp án rỗng hoặc mảng.
        if (json_encode(json_decode($raw, false, 12, JSON_THROW_ON_ERROR)) !== json_encode($data)
            || count($data) !== 2 || ! is_array($data['retrieval'] ?? null) || ! is_array($data['advice'] ?? null)
            || ! array_is_list($data['advice']) || (! $data['retrieval'] && ! $data['advice'])) {
            throw new InvalidArgumentException('Cần hai danh sách retrieval và advice, có ít nhất một tình huống.');
        }
        $validator = new KnowledgeEvaluationSet;
        $this->retrieval = $data['retrieval'] ? $validator->validate($data['retrieval']) : [];
        $this->advice = $data['advice'];
        $seen = $ids = [];
        foreach ($validator->cases() as $row) {
            $seen[LocalIndex::normalize($row['question'])] = true;
            $ids[$row['id']] = true;
        }
        foreach ([$this->retrieval, $this->advice] as $kind => $cases) {
            foreach ($cases as $index => $case) {
                $id = $case['id'] ?? null;
                if (! is_string($id) || ! preg_match('/\A[A-Za-z][A-Za-z0-9_-]{0,39}\z/', $id) || isset($ids[$id])) {
                    throw new InvalidArgumentException('Mã ca sai hoặc trùng tại vị trí '.($index + 1).'.');
                }
                $ids[$id] = true;
                if ($kind === 1 && (count($case) !== 2 || ! is_array($case['turns'] ?? null)
                    || ! array_is_list($case['turns']) || ! $case['turns'] || count($case['turns']) > 10)) {
                    throw new InvalidArgumentException("$id · Cần 1 đến 10 lượt tư vấn.");
                }
                foreach ($kind === 0 ? [$case] : $case['turns'] as $turn) {
                    $question = $turn['question'] ?? null;
                    if (! is_string($question) || mb_strlen($question) > 1000 || ! ($key = LocalIndex::normalize($question))
                        || isset($seen[$key])) {
                        throw new InvalidArgumentException("$id · Câu trống, dài hoặc trùng câu sau chuẩn hóa.");
                    }
                    $seen[$key] = true;
                    if ($kind === 1) {
                        self::validateTurn($id, $turn);
                    }
                }
            }
        }
    }

    private static function validateTurn(string $id, array $turn): void
    {
        $mode = $turn['mode'] ?? null;
        $cards = $turn['cards'] ?? null;
        $allowed = ['question', 'mode', 'cards', 'filters', 'absent', 'anchor', 'login'];
        if (array_diff(array_keys($turn), $allowed) || ! in_array($mode, self::MODES, true)
            || ! is_array($cards) || ! array_is_list($cards)
            || ! match ($mode) {
                'tu_van' => count($cards) >= 1 && count($cards) <= 3,
                'sku' => count($cards) === 1,
                'so_sanh' => count($cards) === 2,
                default => $cards === [],
            }
            || (array_key_exists('anchor', $turn) && ($turn['anchor'] !== true || $mode !== 'hoi_lai'))
            || (array_key_exists('login', $turn) && $turn['login'] !== true)
            || (($turn['login'] ?? false) !== ($mode === 'don_cua_toi'))) {
            throw new InvalidArgumentException("$id · Chế độ không khớp số thẻ hoặc điều kiện hội thoại.");
        }
        $filters = $turn['filters'] ?? [];
        $absent = $turn['absent'] ?? [];
        if ((array_key_exists('filters', $turn) && (! is_array($filters) || array_is_list($filters)))
            || (array_key_exists('absent', $turn) && (! is_array($absent) || ! array_is_list($absent) || ! $absent))
            || ! array_all([...array_keys($filters), ...$absent], fn ($key) => in_array($key, self::FILTERS, true))
            || count($absent) !== count(array_unique($absent))
            || array_intersect(array_keys($filters), $absent) || in_array(null, $filters, true)) {
            throw new InvalidArgumentException("$id · Điều kiện cần giữ và cần bỏ không hợp lệ.");
        }
        $skus = [];
        foreach ($cards as $card) {
            $sku = $card['sku'] ?? null;
            if (! is_string($sku) || ! preg_match('/\A[A-Z0-9][A-Z0-9_.-]{0,79}\z/', $sku) || isset($skus[$sku])
                || ! is_int($card['price'] ?? null) || $card['price'] <= 0 || ! is_bool($card['stock'] ?? null)
                || (! $card['stock'] && $mode !== 'sku')
                || array_diff(array_keys($card), ['sku', 'price', 'stock', 'demo', 'chart', 'frames'])
                || (array_key_exists('demo', $card) && ! is_bool($card['demo']))) {
                throw new InvalidArgumentException("$id · Thẻ chuẩn sai mã, giá, tồn hoặc cờ minh họa.");
            }
            $skus[$sku] = true;
            if (array_key_exists('chart', $card) || array_key_exists('frames', $card) || isset($filters['chieu_cao_cm'])) {
                $code = $card['chart'] ?? null;
                $frames = $card['frames'] ?? null;
                if (! is_string($code) || ! str_starts_with($code, 'co-') || ! KnowledgeCode::valid($code)
                    || ! is_array($frames) || ! array_is_list($frames) || ! $frames
                    || ! array_all($frames, fn ($f) => is_string($f) && preg_match('~\A(?:XXS|XS|S|M|M/L|ML|L|XL|XXL|[3-7]\d)\z~', $f))
                    || count(array_unique(str_replace('M/L', 'ML', $frames))) !== count($frames) || $mode === 'sku') {
                    throw new InvalidArgumentException("$id · Cần đúng mã bảng và danh sách đầy đủ các khung tham khảo.");
                }
            }
        }
    }
}
