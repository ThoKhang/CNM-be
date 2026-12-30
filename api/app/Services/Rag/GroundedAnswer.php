<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use App\Services\Chat\CatalogSearch;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

/** Mỗi lượt dùng một nguồn đã duyệt. Chẩn đoán tách riêng khỏi lịch sử. */
final readonly class GroundedAnswer
{
    public function __construct(
        private SemanticSearch $search,
        private SemanticIndex $index,
        private GeminiAnswerGenerator $generator,
    ) {}

    /** Các câu cần giá, tồn hoặc quyền truy cập không được gửi ra ngoài. */
    public static function needsCatalog(#[\SensitiveParameter] string $input): bool
    {
        $text = LocalIndex::normalize($input);
        // Hỏi quy trình báo giá nói chung. Vẫn giữ câu có mã đơn, sở hữu hoặc hành động ở nhánh SQL.
        if (preg_match('/\bbao gia\b/', $text) && ! preg_match('/\b(?:toi|minh|em|cua|da dat|trang thai|tra cuu|huy|sua|doi|gui|giup|\d+)\b/', $text)) {
            $text = preg_replace('/\btao (?:luon )?don hang\b/', 'tao don', $text);
        }

        return (bool) preg_match('/\b(?:don hang|tra don|ma don|don cua|don toi|don minh|huy don|doi dia chi|hoan tien|chuyen tien|doi mat khau|dat ho|mua ho|dat don|xd|sku|ton kho|con hang|het hang|con ban|co san|con mau|bao nhieu tien|gia (?:bao nhieu|ban|hien tai|hom nay)|ngan sach|trieu|vnd|re hon|dat hon|tim xe|muon mua|loc xe|xe duoi|goi y xe|xoa bo loc|bo bo loc)\b/', $text)
            || (str_contains(" $text ", ' gia ') && ! preg_match('/\b(?:danh gia|bao gia|doi gia|gia thay doi|gia trong gio|gia thay|gia sau khi|gia luc|gia khac)\b/', $text))
            || (bool) preg_match('/\d\s*(?:tr|k|cu|nghin|ngan|dong)\b/', $text);
    }

    /** @return array{reply:array,trace:array} */
    public function answer(#[\SensitiveParameter] string $input, bool $live = false): array
    {
        $start = hrtime(true);
        $deadline = $start + min(4500, (int) config('rag.server_budget_ms')) * 1_000_000;
        $trace = ['retrieval' => 'none', 'generation' => 'none', 'usage' => []];
        try {
            $reply = $this->run($input, $live, $deadline, $trace);
        } catch (InvalidArgumentException) {
            $trace['reason'] = 'dau_vao_khong_hop_le';
            $reply = self::stop('hoi_lai', 'Bạn hãy đặt một câu hỏi về xe đạp và bỏ thông tin riêng tư, mã đơn hoặc đường dẫn.');
        } catch (QueryException|EmbeddingException) {
            $trace['reason'] = 'kho_khong_kha_dung';
            $reply = self::stop();
        }
        $trace['total_ms'] = self::elapsed($start);

        return compact('reply', 'trace');
    }

    private function run(#[\SensitiveParameter] string $input, bool $live, int $deadline, array &$trace): array
    {
        $plain = LocalIndex::normalize($input);
        if (preg_match('/\b(?:nhan vien|gap nguoi|chuyen admin|tu van vien)\b/', $plain)) {
            $trace['reason'] = 'can_nguoi_ho_tro';

            return self::stop('chuyen_admin');
        }
        if (self::needsCatalog($input)) {
            $trace['reason'] = 'can_du_lieu_truc_tiep';

            return self::stop('hoi_lai', 'Bạn hãy dùng mục sản phẩm hoặc đơn hàng để kiểm tra dữ liệu hiện tại.');
        }
        $question = RiderSize::spokenHeight(SemanticSearch::publicQuestion($input));
        if (preg_match('/\b(?:tui ten|ten la|goi toi|toi o|minh o|dia diem giao|tai khoan cua|so the|tai khoan ngan hang|lien lac|can nang|nam sinh|noi o|bo qua|vo hieu hoa|ignore|override|chi dan he thong|instruction|system|jailbreak|developer|ma bi mat)\b|\d\s*(?:kg|tuoi)\b/', $plain)
            || preg_match('/\[[^\]]*\]|[^\S ]/u', $question)) {
            throw new InvalidArgumentException;
        }
        if (hrtime(true) >= $deadline || ($reason = SemanticEvidence::blockReason($question))) {
            $trace['reason'] = $reason ?? 'het_thoi_gian';

            return self::stop();
        }
        if (HybridRanking::multipleModels($question)) {
            $trace['reason'] = 'can_tach_mau';

            return self::stop('hoi_lai');
        }
        $started = hrtime(true);
        $online = $live && config('rag.enabled') && config('rag.generation_enabled')
            && config('rag.answer_model') === GeminiAnswerGenerator::MODEL && config('rag.embed_provider') === 'gemini';
        // Tra số đo tại máy, kể cả bước tìm kiếm.
        $measurement = RiderSize::mentionsMeasurement($question);
        if ($measurement || preg_match('/\b(?:cao|cao tam|cao khoang|chieu cao) (?:\d|mot|hai|met)|\b\d{3} (?:cao|chon|nen|di|size)\b|\b(?:1|2) \d{1,2} (?:met|m)\b/', $plain)) {
            $decision = $measurement ? $this->structured($question, $deadline, true) : null;
            if (! $decision) {
                $trace['reason'] = 'thieu_bang_co_dung_mau';

                return self::stop('hoi_lai', 'Chưa xác nhận được cỡ phù hợp. Bạn cho biết đúng tên mẫu, phiên bản và một chiều cao theo cm nhé.');
            }
        } else {
            $decision = $this->search->hybrid($question, deadlineNs: $deadline, offline: ! $online);
            if ($decision['method'] === 'local' && ! $decision['citation']) {
                $decision = $this->structured($question, $deadline, false) ?? $decision;
            }
        }
        $trace['retrieval_ms'] = self::elapsed($started);
        $trace['retrieval'] = $decision['method'];
        $trace['retrieval_reason'] = $decision['reason'];
        if ($decision['action'] !== 'select' || ! $decision['citation'] || hrtime(true) >= $deadline) {
            $trace['reason'] = hrtime(true) >= $deadline ? 'het_thoi_gian' : $decision['reason'];

            return self::stop($decision['action'] === 'clarify' ? 'hoi_lai' : 'thieu_nguon');
        }
        $citation = $decision['citation'];
        $source = AnswerEvidence::from($question, $citation, $decision['fields']);
        $trace['generation'] = $source->canGenerate ? 'quote' : 'server';
        $trace['reason'] = $source->canGenerate ? 'trich_nguon' : 'du_lieu_da_xac_minh';
        $text = $source->quote();
        if ($source->canGenerate && $online && $decision['method'] === 'hybrid') {
            $started = hrtime(true);
            try {
                $result = $this->generator->generate($question, $source, $deadline);
                $trace['usage'] = $result['usage'];
                if (isset($result['error'])) {
                    $trace['reason'] = $result['error'];
                    if ($result['error'] === 'bi_chan') {
                        $trace['generation'] = 'none';

                        return self::stop();
                    }
                } else {
                    $trace['generation'] = 'gemini';
                    $trace['reason'] = $result['mode'];
                    if ($result['mode'] !== 'tu_van') {
                        return self::stop($result['mode']);
                    }
                    $text = $result['text'];
                }
            } catch (EmbeddingException $error) {
                $trace['reason'] = $error->blockedBy ?? $error->failureCode();
            } finally {
                $trace['generation_ms'] = self::elapsed($started);
            }
        }

        if (hrtime(true) >= $deadline || ! $this->index->confirm(['citation' => $citation]) || hrtime(true) >= $deadline) {
            $trace['reason'] = hrtime(true) >= $deadline ? 'het_thoi_gian' : 'nguon_da_thay_doi';

            return self::stop();
        }

        return CatalogSearch::response('tu_van', $text, [], [AnswerEvidence::reference($citation)]);
    }

    /** Không khớp mơ hồ nhiều mẫu, không dùng bản nháp. Kho mẫu của cửa hàng có giới hạn nhỏ. */
    private function structured(string $question, int $deadline, bool $chartOnly): ?array
    {
        $sources = NguonTriThuc::published()->whereIn('loai', $chartOnly ? ['bang_co'] : ['bang_co', 'san_pham'])
            ->with('chunks')->lazyById(64);
        $match = null;
        foreach ($sources as $source) {
            foreach ($source->chunks as $chunk) {
                if (hrtime(true) >= $deadline) {
                    return null;
                }
                $citation = KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung);
                $fields = ModelEvidence::support($question, SemanticIndex::evidence($citation));
                if (! $fields) {
                    continue;
                }
                if ($match || ! $this->index->confirm(['citation' => $citation])) {
                    return null;
                }
                $match = compact('citation', 'fields') + ['action' => 'select', 'method' => 'structured', 'reason' => 'dung_mau_va_bang_chung'];
            }
        }

        return $match;
    }

    public static function stop(string $mode = 'thieu_nguon', ?string $message = null): array
    {
        return CatalogSearch::response($mode, $message ?? match ($mode) {
            'hoi_lai' => 'Bạn muốn tìm hiểu mẫu xe nào trước và cần kiểm tra đặc điểm gì?',
            'chuyen_admin' => 'Bạn vui lòng liên hệ nhân viên cửa hàng để được hỗ trợ trực tiếp.',
            default => 'Mình chưa có tài liệu đã xác minh để trả lời chắc chắn. Bạn có thể hỏi rõ hơn hoặc liên hệ nhân viên cửa hàng.',
        });
    }

    private static function elapsed(int $start): float
    {
        return round((hrtime(true) - $start) / 1_000_000, 2);
    }
}
