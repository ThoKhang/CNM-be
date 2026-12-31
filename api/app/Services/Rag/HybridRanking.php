<?php

namespace App\Services\Rag;

use Closure;

/** Gộp thứ hạng ở cấp đoạn. Không cộng trực tiếp độ tương đồng với điểm toàn văn. */
final readonly class HybridRanking
{
    private const DEPTH = 12;

    public const LIMIT = 8;

    private const K = 60;

    private array $terms;

    private array $phrases;

    public function __construct(#[\SensitiveParameter] string $question)
    {
        $text = LocalIndex::normalize($question);
        $this->terms = array_values(array_unique(LocalIndex::terms($text)));
        // Cụm bốn từ giữ được cả những từ nối trong “một đĩa và hai đĩa”.
        $words = explode(' ', $text);
        $phrases = [];
        for ($i = 0; $i + 3 < count($words); $i++) {
            $phrase = implode(' ', array_slice($words, $i, 4));
            if (count(array_unique(LocalIndex::terms($phrase))) >= 2) {
                $phrases[$phrase] = true;
            }
        }
        $this->phrases = array_keys($phrases);
    }

    /** Trong giỏ, « báo giá thay đổi » có thể là thông báo thay đổi giá của sản phẩm. */
    public static function retrievalText(string $question): string
    {
        $plain = LocalIndex::normalize($question);
        if (preg_match('/\b(?:het han|qua han|hieu luc|phieu|lay lai|bao gia cu|tao don|xac nhan don)\b/', $plain)) {
            return $question;
        }

        return preg_replace('/\b(giỏ|gio)( hàng| hang)? (?:thông |thong )?(?:báo|bao) (giá|gia)(?= (?:mới |moi )?(?:thay đổi|thay doi|khác|khac)\b)/iu', '$1$2 hiển thị $3', $question);
    }

    /** Đếm cả tên viết tắt không kèm hãng để tránh lấy bài chung cho một mẫu cụ thể. */
    public static function modelCount(string $normalized): int
    {
        return preg_match_all('/\b(?:revolt|talon|defy|fastroad|fathom|contend|escape|roam|stance|tcr|marlin|checkpoint|fx|domane|allez|tarmac|diverge|sirrus|rockhopper|quick|topstone|trail(?= \d)|podium|hecto|lite drive|pocket drive|pressure drive|floor drive|fixture|register|syntax)\b/', $normalized);
    }

    /** Một lần chọn nguồn không đủ để so thông số của hai mẫu. */
    public static function multipleModels(string $question): bool
    {
        $text = ModelEvidence::normalize($question);
        $brands = preg_match_all('/\b(?:giant|trek|specialized|cannondale|giro|camelbak|lezyne)\b/', $text);
        $models = self::modelCount($text);

        // “Đi trail” là mục đích sử dụng. “Khung 49 và 52” là hai nhãn của cùng bảng cỡ.
        $editions = preg_replace('/\b(?:khung|size|co) [3-7]\d (?:(?:va|hay|hoac|voi|vs) [3-7]\d\b ?)+/', ' ', $text);

        return ($brands > 1 && ! preg_match('/\b(?:hang|thuong hieu)\b/', $text))
            || $models > 1
            || ($models && preg_match('/\b(?:so voi|voi|va|hay|hoac|vs)\s+(?:(?:ban|gen|doi)\s+)?(?:advanced|pro|\d{1,2}(?!\s+(?:cm|mm|kg|inch)))\b/', $editions));
    }

    public function keywords(): string
    {
        return implode(' ', $this->terms);
    }

    /** FULLTEXT có thể bỏ từ ngắn như FX, SL, số đời xe hoặc chưa thấy bản ghi trong giao dịch. */
    public function lexical(string $text, string $title, float $fulltext): float
    {
        $matches = array_intersect($this->terms, explode(' ', $text));
        if (! $matches) {
            return 0.0;
        }
        $title = LocalIndex::normalize($title);
        $heading = array_intersect($matches, explode(' ', $title));
        $phrases = array_filter($this->phrases, fn ($phrase) => str_contains(" $title ", " $phrase "));

        return max(0, $fulltext) + count($matches) + count($heading) + 2 * count($phrases);
    }

    /**
     * Cùng một tập đoạn trên MySQL, đã tính cosine và điểm từ khóa.
     * Kiểm tra mỗi đoạn một lần trong truy vấn, lấy tiếp khi ứng viên lỗi.
     * Hai đoạn khác nhau của cùng bài không được cộng phiếu cho nhau.
     */
    public static function combine(array $rows, Closure $verify, int $deadlineNs): array
    {
        $cache = $ordered = [];
        foreach (['semantic' => 'score', 'keyword' => 'lexical'] as $method => $field) {
            usort($rows, static fn ($a, $b) => $b[$field] <=> $a[$field] ?: $a['part'] <=> $b['part']);
            $ordered[$method] = $rows;
        }
        do {
            $pending = $lists = [];
            foreach ($ordered as $method => $sorted) {
                $lists[$method] = [];
                foreach ($sorted as $row) {
                    if (hrtime(true) >= $deadlineNs) {
                        return [];
                    }
                    if ($method === 'keyword' && $row['lexical'] <= 0) {
                        break;
                    }
                    $part = $row['part'];
                    if (isset($lists[$method][$row['code']]) || ($cache[$part] ?? true) === false) {
                        continue;
                    }
                    if (! isset($cache[$part])) {
                        $pending[$part] = $row;
                    }
                    $lists[$method][$row['code']] = $part;
                    if (count($lists[$method]) === self::DEPTH) {
                        break;
                    }
                }
            }
            if ($pending) {
                $valid = $verify($pending);
                $cache += $valid + array_fill_keys(array_keys($pending), false);
            }
        } while ($pending && count($pending) !== count($valid));

        $votes = $ranks = [];
        $best = null;
        foreach ($lists as $method => $list) {
            $ranks[$method] = array_keys($list);
            foreach (array_values($list) as $i => $part) {
                $rank = $i + 1;
                $best ??= $cache[$part]['score'];
                $votes[$part] ??= ['semantic' => null, 'keyword' => null, 'rrf' => 0.0];
                $votes[$part][$method] = $rank;
                $votes[$part]['rrf'] += 1 / (self::K + $rank);
            }
        }
        if (! $votes) {
            return [];
        }
        uksort($votes, static fn ($a, $b) => $votes[$b]['rrf'] <=> $votes[$a]['rrf'] ?: $a <=> $b);
        $items = [];
        foreach ($votes as $part => $rank) {
            $candidate = $cache[$part];
            $code = $candidate['citation']['ma_nguon'];
            if (isset($items[$code])) {
                continue;
            }
            $rank['rrf'] = round($rank['rrf'], 10);
            $rank['hybrid'] = count($items) + 1;
            $items[$code] = $candidate + ['ranking' => $rank];
            if (count($items) === self::LIMIT) {
                break;
            }
        }
        $ranks['hybrid'] = array_keys($items);

        return compact('items', 'best', 'ranks');
    }
}
