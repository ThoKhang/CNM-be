<?php

namespace App\Services\Chat;

use App\Models\PhienChat;
use App\Models\TinNhanChat;
use App\Models\User;
use App\Services\Rag\AnswerEvidence;
use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\KnowledgeReader;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ChatMessageService
{
    public function __construct(
        private ChatSessionService $sessions,
        private CatalogAdvisor $advisor,
        private CatalogSearch $catalog,
        private KnowledgeReader $sources,
    ) {}

    public function history(string $id, string $after, int $size): Collection
    {
        $messages = $this->sessions->find($id)->messages()
            ->where('ma_tin_nhan', '>', $after)
            ->orderBy('ma_tin_nhan')->limit($size + 1)->get();
        $this->refreshCards($messages->take($size));

        return $messages;
    }

    public function store(string $id, string $requestId, string $text, ?int $version = null, ?User $user = null, bool $public = false): TinNhanChat
    {
        $requestId = strtolower($requestId);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        if (! $public || $version === null || GroundedAnswer::needsCatalog($text)) {
            return $this->saveTurn($id, $requestId, $text, $version, $user);
        }

        $chat = $this->sessions->find($id);
        $lock = Cache::lock('rag:session:'.$chat->getKey(), 15);
        if (! $lock->get()) {
            throw new ChatConflict('DANG_TU_VAN', 'Phiên đang trả lời một câu hỏi. Hãy tải lại trước khi gửi tiếp.');
        }
        try {
            // Chốt trạng thái trước khi gọi mạng, nhả khóa SQL rồi kiểm lại ở lần ghi.
            $before = DB::transaction(function () use ($id, $requestId, $text, $version) {
                $chat = $this->sessions->find($id, lock: true);

                return $this->check($chat, $requestId, $text, $version, true)
                    ?? (string) $chat->messages()->max('ma_tin_nhan');
            }, 3);
            if ($before instanceof TinNhanChat) {
                return $before;
            }
            $result = app(GroundedAnswer::class)->answer($text, live: (bool) config('rag.chat_enabled'));

            return $this->saveTurn($id, $requestId, $text, $version, $user, $result['reply'], $before);
        } finally {
            $lock->release();
        }
    }

    private function check(PhienChat $chat, string $requestId, string $text, ?int $version, bool $rag): ?TinNhanChat
    {
        $existing = $chat->messages()->where('ma_yeu_cau', $requestId)
            ->where('nguoi_gui', 'nguoi_dung')->first();

        if ($existing) {
            if ($existing->noi_dung !== $text) {
                throw new ChatConflict('TRUNG_MA_KHAC_NOI_DUNG', 'Mã yêu cầu đã được dùng cho một nội dung khác.');
            }

            $bot = $chat->messages()->where('ma_yeu_cau', $requestId)->where('nguoi_gui', 'bot')->first();
            if (($version === null) !== ($bot === null) || ($bot && ($bot->thong_tin_tu_van['rag'] ?? false) !== $rag)) {
                throw new ChatConflict('TRUNG_MA_KHAC_CHE_DO', 'Mã yêu cầu đã được dùng ở chế độ gửi khác.');
            }
            if ($bot) {
                $this->refreshCards(collect([$bot]));
            }

            return $bot ?? $existing;
        }

        if ($chat->readOnly()) {
            throw new ChatConflict('PHIEN_CHI_DOC', 'Phiên đã đóng hoặc hết hạn. Vui lòng tạo phiên mới.');
        }

        if ($version !== null && $chat->che_do !== 'bot') {
            throw new ChatConflict('PHIEN_KHONG_DUNG_BOT', 'Phiên đang được chuyển cho nhân viên.');
        }
        if ($version !== null && $version !== $chat->phien_ban_bo_loc) {
            throw new ChatConflict('PHIEN_BAN_BO_LOC_CU', 'Bộ lọc đã thay đổi. Vui lòng tải lại phiên.');
        }

        return null;
    }

    private function saveTurn(string $id, string $requestId, string $text, ?int $version, ?User $user,
        ?array $prepared = null, ?string $before = null): TinNhanChat
    {
        return DB::transaction(function () use ($id, $requestId, $text, $version, $user, $prepared, $before) {
            $chat = $this->sessions->find($id, lock: true);
            if ($existing = $this->check($chat, $requestId, $text, $version, $prepared !== null)) {
                return $existing;
            }
            if ($prepared !== null && $before !== (string) $chat->messages()->max('ma_tin_nhan')) {
                throw new ChatConflict('PHIEN_DA_THAY_DOI', 'Đã có tin nhắn khác. Hãy tải lại phiên.');
            }

            $message = $chat->messages()->create([
                'ma_yeu_cau' => $requestId,
                'nguoi_gui' => 'nguoi_dung',
                'noi_dung' => $text,
                'trang_thai' => 'da_luu',
            ]);

            if ($version !== null) {
                if ($prepared !== null) {
                    $ref = $prepared['nguon'][0] ?? null;
                    if ($ref && $ref !== $this->currentReference($ref)) {
                        $prepared = GroundedAnswer::stop();
                    }
                    $answer = $prepared + ['rag' => true, 'bo_loc' => $chat->bo_loc ?? []];
                } else {
                    $lastCards = $this->comparisonCards($chat, $message);
                    $answer = $this->advisor->advise($text, $chat->bo_loc ?? [], $user, lastCards: $lastCards);
                }
                $message = $this->reply($chat, $requestId, $answer);
            }
            $chat->tieu_de_phien ??= $version === null ? Str::limit(Str::squish($text), 80) : 'Tư vấn tại cửa hàng';
            $chat->touch();

            return $message;
        }, 3);
    }

    private function comparisonCards(PhienChat $chat, TinNhanChat $current): array
    {
        $text = CatalogVocabulary::fold($current->noi_dung);
        if (! PriceReference::requested($text) && ! PriceReference::positionOnly($text)) {
            return [];
        }
        // Không tìm ngược qua câu hỏi về đơn hàng, tin lưu thường hoặc một lần đổi chủ đề.
        $messages = $chat->messages()->where('ma_tin_nhan', '<', $current->getKey())
            ->orderByDesc('ma_tin_nhan')->limit(3)->get();
        $last = $messages->first();
        if (! $last || $last->nguoi_gui !== 'bot') {
            return [];
        }
        if ($last->thong_tin_tu_van['cho_moc_gia'] ?? false) {
            $last = $messages->get(2);
        } elseif (PriceReference::positionOnly($text)) {
            return [];
        }
        $meta = $last?->thong_tin_tu_van;
        if (! $last || $last->nguoi_gui !== 'bot' || ! in_array($meta['che_do'] ?? null, ['tu_van', 'so_sanh'], true)
            || $meta['phien_ban_bo_loc'] !== $chat->phien_ban_bo_loc) {
            return [];
        }
        $this->refreshCards(collect([$last]));
        $live = array_column($last->tuVan['san_pham'], null, 'ma_bien_the');

        // Khi thẻ 1 đã bị ẩn, thẻ 2 vẫn là thẻ 2.
        return array_map(fn ($id) => $live[$id] ?? null, $meta['ma_bien_the']);
    }

    private function reply(PhienChat $chat, string $requestId, array $answer): TinNhanChat
    {
        // Tra một SKU là câu hỏi độc lập, không làm mất điều kiện mua đang dùng.
        if (! isset($answer['bo_loc']['ma_sku']) && ($chat->bo_loc ?? []) != $answer['bo_loc']) {
            $chat->bo_loc = $answer['bo_loc'] ?: null;
            $chat->phien_ban_bo_loc++;
        }
        $bot = $chat->messages()->make([
            'ma_yeu_cau' => $requestId, 'nguoi_gui' => 'bot',
            'noi_dung' => $answer['noi_dung'], 'trang_thai' => 'da_luu',
        ]);
        $bot->du_lieu_goi_y = array_column($answer['san_pham'], 'ma_san_pham');
        $bot->nguon_trich_dan = array_map(fn ($ref) => Arr::only($ref, ['ma_nguon', 'phien_ban', 'ma_doan']), $answer['nguon']);
        $meta = Arr::only($answer, ['che_do', 'kiem_tra_luc']) + ['phien_ban_bo_loc' => $chat->phien_ban_bo_loc];
        $bot->thong_tin_tu_van = $meta + Arr::only($answer, ['cho_moc_gia', 'rag']) + ['ma_bien_the' => array_column($answer['san_pham'], 'ma_bien_the')];
        $bot->save();
        $bot->tuVan = $meta + Arr::only($answer, ['san_pham', 'nguon']) + ['da_cap_nhat' => false];

        return $bot;
    }

    private function currentReference(array $ref): ?array
    {
        $source = $this->sources->resolve($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']);

        return $source ? AnswerEvidence::reference($source) : null;
    }

    private function refreshCards(Collection $messages): void
    {
        $bots = $messages->filter(fn ($message) => $message->nguoi_gui === 'bot' && $message->thong_tin_tu_van);
        $ids = $bots->flatMap(fn ($message) => $message->thong_tin_tu_van['ma_bien_the'])->unique()->values()->all();
        $current = $this->catalog->currentCards($ids);
        $resolved = [];
        foreach ($bots as $bot) {
            $meta = $bot->thong_tin_tu_van;
            $cards = $refs = [];
            if (($meta['rag'] ?? false) && $meta['che_do'] === 'tu_van') {
                $ref = $bot->nguon_trich_dan[0] ?? null;
                if ($ref) {
                    $key = implode('|', [$ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']]);
                    $fresh = $resolved[$key] ??= $this->currentReference($ref) ?? false;
                    if ($fresh) {
                        $refs[] = $fresh;
                    }
                }
                if (! $refs) {
                    $meta['che_do'] = 'thieu_nguon';
                    $bot->noi_dung = 'Nguồn của câu trả lời này không còn hiệu lực. Hãy đặt lại câu hỏi để kiểm tra thông tin mới.';
                }
            }
            foreach ($meta['ma_bien_the'] as $position => $id) {
                $card = $current[$id] ?? null;
                if (! $card || $card['ma_san_pham'] !== ($bot->du_lieu_goi_y[$position] ?? null)) {
                    continue;
                }
                if ($bot->nguon_trich_dan) {
                    $ref = $bot->nguon_trich_dan[$position];
                    $key = $ref['ma_doan'];
                    $source = $resolved[$key] ??= $this->sources->resolve($ref['ma_nguon'], $ref['phien_ban'], $key) ?? false;
                    if (! $source || (string) $source['ma_san_pham'] !== $card['ma_san_pham']) {
                        continue;
                    }
                    $refs[] = Arr::only($source, ['ma_nguon', 'phien_ban', 'ma_doan', 'ma_san_pham', 'tieu_de', 'duong_dan']);
                }
                $cards[] = $card;
            }
            $bot->tuVan = Arr::only($meta, ['che_do', 'kiem_tra_luc', 'phien_ban_bo_loc']) + [
                'san_pham' => $cards, 'nguon' => $refs, 'da_cap_nhat' => true, 'cap_nhat_luc' => now('UTC')->toISOString(),
            ];
            if ($meta['ma_bien_the']) {
                $bot->noi_dung = count($cards) === count($meta['ma_bien_the'])
                    ? 'Gợi ý trước đây. Giá và tình trạng trên thẻ vừa được cập nhật. Hãy hỏi lại để kiểm tra điều kiện hiện tại.'
                    : 'Có gợi ý hoặc nguồn không còn khả dụng. Hãy hỏi lại để được tư vấn mới.';
            }
        }
    }
}
