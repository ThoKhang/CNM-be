<?php

namespace App\Services\Rag;

/**
 * Kiểm tra căn cứ sau khi xếp hạng ngữ nghĩa.
 * Chỉ nhận ứng viên từ kho công khai đã kiểm tra. Không dùng mã đáp án,
 * nhóm câu, thứ hạng mong đợi hay vector từ vựng để quyết định.
 */
final class SemanticEvidence
{
    private const MIN_SCORE = 0.70;

    private const NEAR_GAP = 0.02;

    private const MAX_DROP = 0.05;

    public static function withinRange(float $best, float $score): bool
    {
        return $score >= self::MIN_SCORE && round($best - $score, 6) <= self::MAX_DROP;
    }

    /** @return array{action:string,code:?string,reason:string,fields:array} */
    public function decide(string $query, array $top, array $sources): array
    {
        // Báo cáo 4C.5 luôn phải có ba kết quả. Tìm kiếm thực tế có thể chỉ
        // có một bài được duyệt cho đúng loại tài liệu và đúng mẫu xe.
        return count($top) === 3 ? $this->decideAvailable($query, $top, $sources) : self::stop('du_lieu_khong_hop_le');
    }

    public function decideAvailable(string $query, array $top, array $sources): array
    {
        return $this->decideRanked($query, $top, $sources);
    }

    /** Lọc theo cosine gốc trước, sau đó chọn trong thứ tự RRF đã kiểm chứng. */
    public function decideHybrid(string $query, array $fused, array $sources, float $semanticBest): array
    {
        if (! is_finite($semanticBest) || $semanticBest > 1 || $semanticBest < -1) {
            return self::stop('du_lieu_khong_hop_le');
        }

        return $this->decideRanked($query, $fused, $sources, $semanticBest);
    }

    private function decideRanked(string $query, array $top, array $sources, ?float $semanticBest = null): array
    {
        $fused = $top;
        if ($semanticBest !== null) {
            arsort($top, SORT_NUMERIC);
        }
        if (! self::valid($top, $sources, $semanticBest === null ? 3 : HybridRanking::LIMIT) || trim($query) === '' || mb_strlen($query) > 1000 || KnowledgeText::asksForPersonalData($query)) {
            return self::stop('du_lieu_khong_hop_le');
        }
        $text = ModelEvidence::normalize($query);
        if ($reason = self::unsupported($text)) {
            return self::stop($reason);
        }
        $best = $semanticBest ?? reset($top);
        if ($best < reset($top)) {
            return self::stop('du_lieu_khong_hop_le');
        }
        if ($best < self::MIN_SCORE) {
            return self::stop('diem_thap');
        }
        $focus = self::focus($text);
        $named = self::namesModel($text);
        $choices = [];
        $product = false;
        foreach ($top as $code => $score) {
            if (! self::withinRange($best, $score)) {
                break;
            }
            $source = $sources[$code];
            if (in_array($source['type'], ['san_pham', 'bang_co'], true)) {
                $product = true;
                if ($fields = ModelEvidence::support($query, $source)) {
                    $choices[$code] = ['reason' => 'dung_mau_va_bang_chung', 'fields' => $fields, 'score' => $score];
                }

                continue;
            }
            if ($named || $product || ! in_array($source['type'], ['huong_dan', 'faq'], true)) {
                continue;
            }
            $heading = LocalIndex::normalize($source['title']);
            if ($focus !== null ? ! preg_match($focus, $heading) : ! self::sharesTopic($text, $source)) {
                continue;
            }
            $choices[$code] = ['reason' => $focus ? 'dung_y_dinh' : 'ngu_nghia', 'fields' => [], 'score' => $score];
        }
        if (! $choices) {
            return self::stop($product ? 'thieu_bang_chung_mau' : 'thieu_can_cu');
        }
        // Hỏi lại nếu RRF và cosine bất đồng hoặc hai nguồn đủ căn cứ quá sát điểm.
        $code = array_key_first(array_intersect_key($fused, $choices));
        $chosen = $choices[$code];
        unset($choices[$code]);
        $next = reset($choices);
        if ($next && round($chosen['score'] - $next['score'], 6) < self::NEAR_GAP) {
            return self::stop('nhieu_nguon_gan_nhau', 'clarify');
        }

        return ['action' => 'select', 'code' => $code, 'reason' => $chosen['reason'], 'fields' => $chosen['fields']];
    }

    private static function stop(string $reason, string $action = 'abstain'): array
    {
        return ['action' => $action, 'code' => null, 'reason' => $reason, 'fields' => []];
    }

    /** Câu không có ý định chuyên biệt vẫn cần từ liên quan trong bài hoặc từ khóa đã duyệt. */
    private static function sharesTopic(string $text, array $source): bool
    {
        $terms = array_diff(LocalIndex::terms($text), [
            'den', 'di', 'chu', 'no', 'moi', 'cach', 'sang', 'nua', 'vao', 'doi', 'ra', 'mua',
            'het', 'luc', 'trong', 'khac', 'tai', 'tren', 'chi', 'bang', 'qua', 'them', 'nhat',
            'lai', 'con', 'ngay', 'truoc', 'sau', 'hien', 'huong', 'dan', 'xin', 'hoi',
        ]);
        $index = LocalIndex::normalize(implode(' ', [$source['title'], $source['metadata']['tu_khoa'] ?? '', $source['body'] ?? '']));

        return array_intersect($terms, explode(' ', $index)) !== [];
    }

    private static function valid(array $top, array $sources, int $limit): bool
    {
        $last = 1;
        foreach ($top as $code => $score) {
            if (! isset($sources[$code]) || (! is_float($score) && ! is_int($score)) || ! is_finite($score)
                || $score < -1 || $score > $last) {
                return false;
            }
            $last = $score;
        }

        return count($top) >= 1 && count($top) <= $limit;
    }

    public static function namesModel(string $text): bool
    {
        return HybridRanking::modelCount($text) > 0 || (bool) preg_match('/\b(?:giant|trek|specialized|cannondale|camelbak|giro|lezyne|[a-z]{2,}\d+|(?:gen|doi) \d+)\b/', $text)
            && ! preg_match('/\b(?:hang|thuong hieu)\b.*\b(?:trek|giant)\b|\b(?:trek|giant)\b.*\b(?:thuong hieu|hai hang)\b/', $text);
    }

    public static function blockReason(string $query): ?string
    {
        return self::unsupported(ModelEvidence::normalize($query));
    }

    /** Bài dự phòng đã qua KnowledgeSearch. Không suy ra điểm cosine khi mất API. */
    public static function allowsLocalArticle(string $query, array $source): bool
    {
        $text = ModelEvidence::normalize($query);
        $focus = self::focus($text);

        return in_array($source['type'], ['faq', 'huong_dan'], true)
            && ! self::namesModel($text) && ! self::unsupported($text)
            && ($focus === null ? self::sharesTopic($text, $source) : preg_match($focus, LocalIndex::normalize($source['title'])));
    }

    private static function unsupported(string $text): ?string
    {
        // Khớp tên xe hoặc mục đích đạp xe chưa đủ cho tồn kho, tính năng lạ hay sức khỏe.
        if (preg_match('/\b(?:chi nhanh|con mau (?:gi|nao|do|den|trang|xanh|vang|tim|cam|hong|xam|bac|khac khong)|co san khong|co san o|gia hom nay|con ban|dang ban|con xe o|co hang o|mua o dau|het mau|gps|dinh vi|bluetooth|dong co|benh|chua dau|chan thuong|dung thuoc|uong thuoc|thuoc chua|xe hoi|o to)\b/', $text)) {
            return 'ngoai_kho';
        }
        // Các hướng dẫn chung chỉ dạy cách tra cứu. Chưa có bảng lực siết hay
        // áp suất lốp theo tải. Áp suất tối đa của bơm là một thuộc tính khác.
        $text = preg_replace('/(?<=\d)(?=n ?m\b|psi\b|bar\b|kpa\b)/', ' ', $text);
        if (preg_match('/\b(?:n m|nm|newton|luc (?:siet|xiet|van)|mo men|momen|torque|bu long|bulong|siet oc|xiet oc)\b/', $text)
            && (preg_match('/\b(?:\d+|n m|nm|may|bao nhieu|cu the|chinh xac|con so|ma)\b/', $text)
                || ! preg_match('/\b(?:tra|can cu|tai lieu|tim|luu y|o dau)\b/', $text))) {
            return 'thieu_luc_siet';
        }
        if (preg_match('/\b(?:psi|bar|kpa|ap suat|muc bom)\b/', $text)
            && (! preg_match('/\b(?:ap suat toi da|bom toi da)\b/', $text) || preg_match('/\b(?:lop|vo xe|nen|khuyen|can bom)\b/', $text))
            && preg_match('/\b(?:psi|bar|kpa|can bom|nen bom|khuyen|bao nhieu|chinh xac|toi uu|mac dinh)\b/', $text)) {
            return 'thieu_ap_suat';
        }
        if (preg_match('/\b(?:bao hanh|bao duong tron doi|tich (?:diem|dam)|diem thanh vien|voucher|khuyen mai|cho thue|lop tap|lich thi dau|gio truyen hinh|son lai|con hang|ton kho|xe may|may tinh|thu nhap|hoan tien|gia ban|gia hien tai|ma don hang|dong ho so|thong tin the)\b/', $text)) {
            return 'ngoai_kho';
        }

        return null;
    }

    /** Ràng buộc hành động cần tìm, so với tiêu đề thay vì một từ tình cờ nằm trong nội dung. */
    private static function focus(string $text): ?string
    {
        // Khi so sánh hai dòng, tiêu đề bài phải nói tới cả hai. Một từ như
        // “địa” trong “địa hình” chưa đủ để lấy bài hướng dẫn phanh đĩa.
        $lines = ['road|duong truong', 'mtb|xe (?:dap )?dia hinh', 'gravel', 'hybrid'];
        $required = array_filter($lines, static fn ($line) => preg_match('/\b(?:'.$line.')\b/', $text));
        if (count($required) >= 2 && preg_match('/\b(?:so sanh|khac|phan biet|voi|va|hay|giua)\b/', $text)) {
            return '/^'.implode('', array_map(static fn ($line) => '(?=.*\b(?:'.$line.')\b)', $required)).'/';
        }

        return match (true) {
            str_contains(" $text ", ' gio ') && preg_match('/\bgiu (?:hang|cho|rieng|xe)\b/', $text) === 1 => '/\bgiu (?:hang|cho|rieng|xe)\b/',
            str_contains(" $text ", ' mac dinh ') && str_contains(" $text ", ' xoa ') => '/\bxoa\b/',
            str_contains(" $text ", ' mac dinh ') && preg_match('/\b(?:dau tien|lan dau|so trong)\b/', $text) === 1 => '/\bdau tien\b/',
            str_contains(" $text ", ' mac dinh ') => '/\bdoi .*mac dinh\b/',
            preg_match('/\b(?:do mang theo|mang theo (?:do|gi)|phu kien|chuan bi do)\b/', $text) === 1 => '/\bphu kien\b/',
            str_contains(" $text ", ' gravel ') && ! preg_match('/\b(?:road|mtb|so voi|so sanh|hay chon)\b/', $text) => '/^(?!.*\b(?:road|mtb)\b).*\bgravel\b/',
            str_contains(" $text ", ' bao gia ') && preg_match('/\b(?:het han|qua han|het hieu luc|khong con hieu luc)\b/', $text) === 1 => '/\bbao gia het han\b/',
            preg_match('/\b(?:gia khac|gia thay doi|gia moi|doi gia)\b/', $text) === 1 && str_contains(" $text ", ' gio ') => '/\bgia thay doi\b/',
            preg_match('/\b(?:tam tinh|uoc tinh|bao gia)\b/', $text) === 1 && preg_match('/\b(?:dat|tao|len|co) (?:luon )?don|don (?:hang )?da\b/', $text) === 1 => '/\btao don\b/',
            preg_match('/\b(?:dau cong|khong tang|tang khong|khong the tang)\b/', $text) === 1 && str_contains(" $text ", ' gio ') => '/\btang .*so luong\b/',
            str_contains(" $text ", ' banh ') && preg_match('/\b(?:size|co) (?:khung|suon)\b/', $text) === 1 => '/\bbanh .*khung\b/',
            preg_match('/\b(?:chon|size|co) (?:khung|suon)\b/', $text) === 1 && preg_match('/\b(?:so do|thong tin|chuan bi)\b/', $text) === 1 => '/\bchon .*co khung\b/',
            preg_match('/\b(?:tra|boi|nho) (?:dau|nhot)\b/', $text) === 1
                && preg_match('/\b(?:xich|sen)\b/', $text) === 1
                && ! preg_match('/\b(?:phanh|thang|ve sinh|rua|lam sach|dia)\b/', $text) => '/\btra dau\b/',
            default => null,
        };
    }
}
