<?php

namespace App\Services\Rag;

use Illuminate\Support\Arr;
use InvalidArgumentException;

/** Các câu được phép trả về. Trường kỹ thuật và bảng cỡ chỉ do máy chủ dựng. */
final readonly class AnswerEvidence
{
    // Chỉ các bài tư vấn có các ý tách rời mới được rút gọn. Bản khác giữ nguyên cả đoạn.
    private const SHORTENABLE = [
        'hd-gravel' => '83153934bf1fc37240fcd53fc2041dbda74677968fe02156a5d166be764aaa13',
        'hd-road-gravel' => '9a36a224a755a427b2fd4b40df8db297afed2e571515bb736070dcd8df9bb385',
        'hd-hybrid-road' => '86a3ce00a0f5b183fb802e878cf75d2b131e5d01e984c331d5a193b5cc28d75b',
        'hd-do-thi' => '51c630fd924ad0ec28fc8b86100fdf30b54939dcdffa3091b0922265b6f0a9a2',
        'hd-duong-truong' => '26f6d60c7a23d87f9693c98a7a9ca93ed887f7478a27b9edfaee0aaf0ccf9db0',
    ];

    private function __construct(
        public array $sentences,
        public bool $complete,
        public bool $canGenerate,
        public int $minimum = 1,
    ) {}

    public static function from(string $question, array $citation, array $fields): self
    {
        $body = KnowledgeText::clean($citation['noi_dung'], 1000);
        if (preg_match('/\[\s*S\d+\s*\]/iu', $body)) {
            throw new InvalidArgumentException;
        }
        if (in_array($citation['loai'], ['faq', 'huong_dan'], true)) {
            $sentences = preg_split('/(?<=[.!?])\s+/u', $body, -1, PREG_SPLIT_NO_EMPTY);
            $complete = (self::SHORTENABLE[$citation['ma_nguon']] ?? null) !== hash('sha256', $body);
            // Giữ nguyên hướng dẫn an toàn và các đoạn dài.
            $safety = preg_match('/\b(?:phanh|luc siet|ap suat|va cham|nguy hiem|chan thuong|ngung su dung|dung su dung)\b/', LocalIndex::normalize($body));
            if ($safety || count($sentences) > 8 || mb_strlen($body) > 650) {
                return new self([$body], true, false);
            }

            $comparison = in_array($citation['ma_nguon'], ['hd-road-gravel', 'hd-hybrid-road'], true);

            return new self($sentences, $complete, true, $comparison ? 2 : 1);
        }

        if (! $fields || $fields !== ModelEvidence::support($question, SemanticIndex::evidence($citation))) {
            throw new InvalidArgumentException;
        }
        $meta = $citation['metadata'];
        $document = $meta['tai_lieu'];
        $title = self::modelTitle($citation);
        if ($fields === ['khoang_chieu_cao']) {
            $height = RiderSize::extractHeight($question);
            $plain = ModelEvidence::normalize($question);
            $requested = $height === null ? ModelEvidence::requestedFrames($plain) : [];
            $frames = [];
            foreach ($citation['du_lieu_co']['khoang'] as $row) {
                if ($requested && ! in_array(ModelEvidence::normalize($row['khung']), $requested, true)) {
                    continue;
                }
                if ($height === null || ($height >= $row['tu'] && $height <= $row['den'])) {
                    $frames[] = $row['khung'].' ('.$row['tu'].'–'.$row['den'].' cm)';
                }
            }
            if (! $frames) {
                throw new InvalidArgumentException;
            }
            $hint = $height !== null && count($frames) > 1
                ? 'Chiều cao nằm trong vùng giao nhau, bạn nên thử từng cỡ trước khi chọn.'
                : 'Đây là bảng tham khảo, bạn nên thử xe trước khi chọn.';

            return new self([$title.' — '.implode(', ', $frames).'. '.$hint], true, false);
        }
        $specs = ($document['thong_so_hang'] ?? []) + ($meta['thong_so'] ?? []);
        $values = [];
        foreach ($fields as $field) {
            $values[] = $field === 'mo_ta' ? explode("\n", $body)[0] : $field.': '.$specs[$field].'.';
        }

        return new self([$title.' — '.implode(' ', $values).' Hãy đối chiếu phiên bản sản phẩm thực tế.'], true, false);
    }

    private static function modelTitle(array $citation): string
    {
        $meta = $citation['metadata'];
        $document = $meta['tai_lieu'];
        $edition = array_filter([$document['thi_truong'] ?? null, $document['nam_mau'] ?? null]);
        $name = $meta['ten_san_pham'] ?? $citation['tieu_de'];

        return $name.($edition ? ' ('.implode(', ', $edition).')' : '');
    }

    /** Giải thích giới hạn của bảng. Không coi khung ngoài khoảng là một kết quả phù hợp. */
    public static function explainFit(RiderSize $size, array $citation): ?self
    {
        $meta = $citation['metadata'];
        $rows = $citation['du_lieu_co']['khoang'] ?? [];
        if (! $rows || $citation['loai'] !== 'bang_co' || ModelEvidence::modelRemainder($size->remaining, $meta) === null) {
            return null;
        }
        $matching = array_filter($rows, fn ($row) => $size->height >= $row['tu'] && $size->height <= $row['den']);
        $comparison = $size->describe(['nguon' => $citation, 'khoang_phu_hop' => $matching]);
        $status = $comparison['ket_qua_khung_hoi'] ?? null;
        if ($status === 'phu_hop' || ($status === null && $matching)) {
            return null;
        }
        $height = str_replace('.', ',', (string) $size->height).' cm';
        $text = 'Theo bảng cỡ '.self::modelTitle($citation).', ';
        if ($status === 'ngoai_khoang') {
            $requested = array_find($rows, fn ($row) => ModelEvidence::normalize($row['khung']) === ModelEvidence::normalize($size->frame));
            $text .= "khung {$requested['khung']} dành cho người cao {$requested['tu']}–{$requested['den']} cm. Chiều cao $height nằm ngoài khoảng này.";
        } elseif ($status === 'khong_co_du_lieu') {
            $text .= "mình chưa có dữ liệu cho khung {$size->frame} nên chưa thể xác nhận cỡ này.";
        } else {
            $text .= "chưa có cỡ nào được xác nhận cho người cao $height.";
        }
        if (! $matching) {
            if ($status !== null) {
                $text .= " Bảng hiện có cũng chưa ghi nhận cỡ nào khác cho $height.";
            }
            $text .= " Để tìm mẫu khác, bạn gửi lại chiều cao $height kèm mục đích sử dụng và ngân sách nhé.";
        } else {
            $options = array_map(fn ($r) => "{$r['khung']} ({$r['tu']}–{$r['den']} cm)", $matching);
            $text .= ($status === 'ngoai_khoang' ? ' Bạn có thể thử khung ' : " Với $height, bạn có thể thử khung ").implode(' hoặc ', $options).'.';
            if (count($options) > 1) {
                $text .= ' Bạn nằm trong khoảng giao nhau, nên thử từng cỡ để so sánh tư thế lái.';
            }
        }

        return new self([$text], true, false);
    }

    /** Dựng lại bằng chuỗi gốc sau khi kiểm chứng từng câu và thứ tự. */
    public function validate(object $answer): array
    {
        $mode = $answer->che_do ?? null;
        if (count((array) $answer) !== 3 || ! is_array($answer->noi_dung ?? null) || ! is_array($answer->nguon ?? null)) {
            throw new InvalidArgumentException;
        }
        if (in_array($mode, ['hoi_lai', 'thieu_nguon', 'chuyen_admin'], true) && $answer->noi_dung === [] && $answer->nguon === []) {
            return ['mode' => $mode];
        }
        if ($mode !== 'tu_van' || $answer->nguon !== ['S1'] || ! $answer->noi_dung) {
            throw new InvalidArgumentException;
        }
        $allowed = array_map(fn ($text) => $text.' [S1]', $this->sentences);
        $selected = [];
        foreach ($answer->noi_dung as $text) {
            $position = array_search($text, $allowed, true);
            if ($position === false || ($selected && $position <= array_key_last($selected))) {
                throw new InvalidArgumentException;
            }
            $selected[$position] = $allowed[$position];
        }
        if ($this->complete ? $selected !== $allowed : (array_diff(range(0, $this->minimum - 1), array_keys($selected)) || count($selected) > 3)) {
            throw new InvalidArgumentException;
        }

        return ['mode' => 'tu_van', 'text' => implode(' ', $selected)];
    }

    public function quote(): string
    {
        return implode(' ', $this->sentences).' [S1]';
    }

    public static function reference(array $citation): array
    {
        return ['nhan' => 'S1'] + Arr::only($citation, [
            'ma_nguon', 'phien_ban', 'ma_doan', 'ma_san_pham', 'tieu_de', 'duong_dan',
        ]);
    }
}
