<?php

namespace App\Services\Chat;

use App\Models\PhienChat;
use App\Models\TinNhanChat;
use App\Models\User;
use App\Services\Rag\GroundedAnswer;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ChatMessageService
{
    public function __construct(
        private ChatSessionService $sessions,
        private ConversationTopics $topics,
        private ChatReplyReader $reader,
        private ConversationMemoryService $memory,
    ) {}

    public function history(string $id, string $after, int $size): Collection
    {
        $messages = $this->sessions->find($id)->messages()
            ->where('ma_tin_nhan', '>', $after)
            ->orderBy('ma_tin_nhan')->limit($size + 1)->get();
        $this->reader->refreshCards($messages->take($size));

        return $messages;
    }

    public function store(string $id, string $requestId, string $text, ?int $version = null, ?User $user = null, bool $public = false, ?int $contextVersion = null): TinNhanChat
    {
        $requestId = strtolower($requestId);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $route = $version === null ? ChatRoute::Conversation : ChatRoute::select($text, $public);
        if ($route === ChatRoute::Conversation) {
            return $this->saveTurn($id, $requestId, $text, $version, $user, $contextVersion, $public);
        }

        $reply = match ($route) {
            ChatRoute::OutsideScope => GroundedAnswer::stop('hoi_lai', 'Mình chỉ hỗ trợ về xe đạp và dịch vụ của VELO7. Bạn muốn tìm xe, tìm hiểu cách sử dụng hay tra đơn hàng?'),
            ChatRoute::Clarify => GroundedAnswer::stop('hoi_lai', 'Bạn muốn xem giá và tình trạng còn hàng trước hay xem thông số kỹ thuật trước? Bạn gửi riêng từng câu kèm tên xe giúp mình nhé.'),
            ChatRoute::StoreTerms => GroundedAnswer::stop('thieu_nguon', 'Mình chưa có thông tin đã xác minh cho điều kiện mua hàng này. Bạn kiểm tra ưu đãi, cách thanh toán và tổng tiền tại bước đặt hàng trước khi xác nhận nhé.'),
            ChatRoute::Safety => GroundedAnswer::stop('thieu_nguon', 'Mình chưa có đủ căn cứ để xác nhận cách này an toàn. Bạn hãy đối chiếu hướng dẫn của hãng hoặc nhờ kỹ thuật viên kiểm tra trực tiếp trước khi sử dụng nhé.'),
            default => null,
        };
        if ($reply !== null) {
            return $this->saveTurn($id, $requestId, $text, $version, $user, $contextVersion, $public, $reply + ['giu_ngu_canh' => true, 'rag' => false]);
        }

        $chat = $this->sessions->find($id);
        $lock = Cache::lock('rag:session:'.$chat->getKey(), 15);
        if (! $lock->get()) {
            throw new ChatConflict('DANG_TU_VAN', 'Phiên đang trả lời một câu hỏi. Hãy tải lại trước khi gửi tiếp.');
        }
        try {
            // Chốt trạng thái trước khi gọi mạng, nhả khóa SQL rồi kiểm lại ở lần ghi.
            $before = DB::transaction(function () use ($id, $requestId, $text, $version, $contextVersion, $public) {
                $chat = $this->sessions->find($id, lock: true);

                return $this->check($chat, $requestId, $text, $version, $public, $contextVersion)
                    ?? ['last' => (string) $chat->messages()->max('ma_tin_nhan'), 'version' => $chat->phien_ban_ngu_canh];
            }, 3);
            if ($before instanceof TinNhanChat) {
                return $before;
            }
            $live = $route === ChatRoute::PublicGuide && config('rag.chat_enabled');
            $result = app(GroundedAnswer::class)->answer($text, live: $live, explainFit: true);
            $reply = $result['reply'];
            if ($reply['nguon'] && $result['trace']['generation'] === 'gemini') {
                $reply['sinh_boi_gemini'] = true;
            }

            return $this->saveTurn($id, $requestId, $text, $version, $user, $before['version'], $public, $reply, $before['last']);
        } finally {
            $lock->release();
        }
    }

    private function check(PhienChat $chat, string $requestId, string $text, ?int $version, bool $public, ?int $contextVersion): ?TinNhanChat
    {
        $existing = $chat->messages()->where('ma_yeu_cau', $requestId)
            ->where('nguoi_gui', 'nguoi_dung')->first();

        if ($existing) {
            if ($existing->noi_dung !== $text) {
                throw new ChatConflict('TRUNG_MA_KHAC_NOI_DUNG', 'Mã yêu cầu đã được dùng cho một nội dung khác.');
            }

            $bot = $chat->messages()->where('ma_yeu_cau', $requestId)->where('nguoi_gui', 'bot')->first();
            // Quyền của lượt gửi thuộc UUID, không phụ thuộc nguồn tìm được hay cấu hình lúc gửi lại.
            $meta = $bot?->thong_tin_tu_van;
            $changed = isset($meta['xac_nhan_cong_khai'])
                ? $meta['xac_nhan_cong_khai'] !== $public
                : (($meta['rag'] ?? false) && ! $public);
            if (($version === null) !== ($bot === null) || $changed) {
                throw new ChatConflict('TRUNG_MA_KHAC_CHE_DO', 'Mã yêu cầu đã được dùng ở chế độ gửi khác.');
            }
            if ($bot) {
                $this->reader->refreshCards(collect([$bot]));
            }

            return $bot ?? $existing;
        }

        if ($chat->readOnly()) {
            throw new ChatConflict('PHIEN_CHI_DOC', 'Phiên đã đóng hoặc hết hạn. Vui lòng tạo phiên mới.');
        }

        if ($version !== null && $chat->che_do !== 'bot') {
            throw new ChatConflict('PHIEN_KHONG_DUNG_BOT', 'Phiên đang được chuyển cho nhân viên.');
        }
        $this->memory->checkVersions($chat, $version, $contextVersion);

        return null;
    }

    private function saveTurn(string $id, string $requestId, string $text, ?int $version, ?User $user, ?int $contextVersion,
        bool $public, ?array $prepared = null, ?string $before = null): TinNhanChat
    {
        return DB::transaction(function () use ($id, $requestId, $text, $version, $user, $contextVersion, $public, $prepared, $before) {
            $chat = $this->sessions->find($id, lock: true);
            if ($existing = $this->check($chat, $requestId, $text, $version, $public, $contextVersion)) {
                return $existing;
            }
            if ($before !== null && $before !== (string) $chat->messages()->max('ma_tin_nhan')) {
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
                    if ($ref && $ref !== $this->reader->currentReference($ref)) {
                        $prepared = GroundedAnswer::stop();
                    }
                    $answer = $prepared + ['rag' => true, 'bo_loc' => $chat->bo_loc ?? []];
                } else {
                    $answer = $this->topics->answer($chat, $text, $user);
                }
                $answer['xac_nhan_cong_khai'] = $public;
                $message = $this->reply($chat, $requestId, $answer);
            } else {
                $this->memory->interrupt($chat);
            }
            $chat->tieu_de_phien ??= $version === null ? Str::limit(Str::squish($text), 80) : 'Tư vấn tại cửa hàng';
            $chat->touch();

            return $message;
        }, 3);
    }

    private function reply(PhienChat $chat, string $requestId, array $answer): TinNhanChat
    {
        $saved = $this->memory->applyFilters($chat, $answer);
        $bot = $chat->messages()->make([
            'ma_yeu_cau' => $requestId, 'nguoi_gui' => 'bot',
            'noi_dung' => $answer['noi_dung'], 'trang_thai' => 'da_luu',
        ]);
        $bot->du_lieu_goi_y = array_column($answer['san_pham'], 'ma_san_pham');
        $bot->nguon_trich_dan = array_map(fn ($ref) => Arr::only($ref, ['ma_nguon', 'phien_ban', 'ma_doan']), $answer['nguon']);
        $meta = Arr::only($answer, ['che_do', 'kiem_tra_luc', 'vi_tri_tham_chieu', 'cho_xem_them', 'ngoai_ngan_sach']) + [
            'phien_ban_bo_loc' => $chat->phien_ban_bo_loc,
            'phien_ban_ngu_canh' => $chat->phien_ban_ngu_canh,
        ];
        $internal = Arr::only($answer, ['xac_nhan_cong_khai', 'sinh_boi_gemini', 'cho_moc_gia', 'rag', 'tham_chieu_nguon', 'doi_chieu_khung', 'doi_chieu_danh_sach']);
        if (! empty($answer['mau_tham_khao'])) {
            // MySQL có thể sắp lại khóa của object JSON. Giữ thứ tự thẻ bằng mảng riêng.
            $internal['ma_tham_khao'] = array_column($answer['mau_tham_khao'], 'ma_bien_the');
        }
        if ($answer['san_pham'] && in_array($answer['che_do'], ['tu_van', 'sku'], true)
            && ! isset($answer['vi_tri_tham_chieu']) && ! isset($answer['gia_tham_chieu'])) {
            $internal['doi_chieu_the'] = array_map(SizeGuidance::fingerprint(...), $answer['san_pham']);
        }
        $bot->thong_tin_tu_van = $meta + $internal + ['ma_bien_the' => array_column($answer['san_pham'], 'ma_bien_the')];
        $bot->save();
        $this->memory->remember($chat, $bot, $answer, $saved);
        $bot->tuVan = $meta + Arr::only($answer, ['san_pham', 'nguon', 'mau_tham_khao']) + ['da_cap_nhat' => false];

        return $bot;
    }
}
