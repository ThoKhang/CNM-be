<?php

namespace App\Services\Chat;

use App\Models\PhienChat;
use App\Models\TinNhanChat;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Bộ nhớ chỉ tồn tại trên phiên đã được phân quyền. Các thao tác ghi chạy
 * dưới khóa hàng phien_chat cùng giao dịch với cặp tin người dùng và bot.
 */
final readonly class ConversationMemoryService
{
    public function __construct(private ChatReplyReader $reader) {}

    /** Cùng phép chiếu khi xem và khi gửi. GET không ghi DB hay gia hạn. */
    public function snapshot(PhienChat $session, bool $detail): array
    {
        $chat = clone $session;
        $this->expire($chat);
        $data = [
            'bo_loc' => (object) ($chat->bo_loc ?? []),
            'phien_ban_bo_loc' => $chat->phien_ban_bo_loc,
            'phien_ban_ngu_canh' => $chat->phien_ban_ngu_canh,
            'ngu_canh_het_han' => $chat->ngu_canh_het_han?->toISOString(),
        ];
        if (! $detail) {
            return $data;
        }

        $topic = $chat->bo_loc ? 'nhu_cau' : null;
        $cards = [];
        $interest = null;
        if ($message = $this->anchor($chat)) {
            $topic = $chat->ngu_canh['chu_de'];
            $ordered = $this->ordered($message);
            foreach ($ordered as $index => $card) {
                if ($card) {
                    $cards[] = ['vi_tri' => $index + 1, 'ma_san_pham' => $card['ma_san_pham'], 'ma_bien_the' => $card['ma_bien_the']];
                }
            }
            // Một thẻ do xếp hạng không chứng minh người dùng đã chọn mẫu đó.
            if ($topic === 'tham_chieu') {
                $position = $chat->ngu_canh['vi_tri'];
                $interest = $position ? ($ordered[$position - 1]['ma_san_pham'] ?? null) : null;
            } elseif ($topic === 'kien_thuc') {
                $interest = $message->tuVan['nguon'][0]['ma_san_pham'] ?? null;
            } elseif (count($cards) === 1 && ($topic === 'sku' || count($chat->bo_loc['mau_xe'] ?? []) === 1)) {
                $interest = $cards[0]['ma_san_pham'];
            }
            // Danh sách để hỏi tiếp có thứ tự riêng, không được tính là gợi ý đã xác minh.
            if (isset($message->thong_tin_tu_van['ma_tham_khao'])) {
                $cards = [];
            }
        }

        $saved = $chat->ngu_canh['tam_luu']['bo_loc'] ?? null;

        return $data + ['ngu_canh' => [
            'chu_de' => $topic, 'goi_y_gan_nhat' => $cards, 'ma_san_pham_quan_tam' => $interest,
        ] + ($saved ? ['nhom_tam_luu' => ShoppingFilters::group($saved)] : [])];
    }

    private function expire(PhienChat $chat): bool
    {
        if ($chat->bo_loc === null && $chat->ngu_canh === null && $chat->ngu_canh_het_han === null) {
            return false;
        }
        // Hạn của nhóm cũ độc lập, kể cả khi khách tiếp tục xem nhóm mới.
        $pointer = $chat->ngu_canh;
        $discarded = false;
        if (is_array($pointer) && array_key_exists('tam_luu', $pointer)) {
            $saved = $pointer['tam_luu'];
            unset($pointer['tam_luu']);
            if ($pointer === ['chu_de' => 'nhu_cau']) {
                $pointer = null;
            }
            if (! is_array($saved) || count($saved) !== 2 || ! is_int($saved['het_han'] ?? null)
                || $saved['het_han'] <= now()->timestamp || $saved['het_han'] > $chat->ngu_canh_het_han?->timestamp
                || empty($saved['bo_loc']) || ! ShoppingFilters::valid($saved['bo_loc'])
                || ! $chat->bo_loc || ! is_array($chat->bo_loc) || ShoppingFilters::group($saved['bo_loc']) === ShoppingFilters::group($chat->bo_loc)) {
                $chat->ngu_canh = $pointer;
                $discarded = true;
            }
        }
        if ($chat->readOnly() || ! $chat->ngu_canh_het_han?->isFuture()
            || ! ShoppingFilters::valid($chat->bo_loc ?? []) || ! $this->validPointer($pointer, $chat->phien_ban_ngu_canh)) {
            $this->forget($chat);

            return true;
        }

        return $discarded;
    }

    private function validPointer(mixed $pointer, int $version): bool
    {
        if ($pointer === null) {
            return true;
        }
        if (! is_array($pointer) || ! is_string($pointer['ma_tin'] ?? null)
            || ! preg_match('/^[1-9][0-9]{0,19}$/D', $pointer['ma_tin'])) {
            return false;
        }
        if (array_key_exists('phien_ban_neo', $pointer)) {
            if (! is_int($pointer['phien_ban_neo']) || $pointer['phien_ban_neo'] < 1 || $pointer['phien_ban_neo'] >= $version) {
                return false;
            }
            unset($pointer['phien_ban_neo']);
        }
        if (($pointer['chu_de'] ?? null) === 'tham_chieu') {
            if (array_key_exists('tiep_noi', $pointer)) {
                if (! KnowledgeIntent::valid($pointer['tiep_noi']) || isset($pointer['cho_hoi'])) {
                    return false;
                }
                unset($pointer['tiep_noi']);
            }

            return count($pointer) === 4 && array_key_exists('vi_tri', $pointer) && array_key_exists('cho_hoi', $pointer)
                && in_array($pointer['vi_tri'], [null, 1, 2, 3], true)
                && ($pointer['cho_hoi'] === null || (is_string($pointer['cho_hoi']) && ProductReference::canWait($pointer['cho_hoi'])));
        }

        if (($pointer['chu_de'] ?? null) === 'kien_thuc' && ($pointer['cho_hoi'] ?? null) === 'vua') {
            return count($pointer) === 3;
        }

        return count($pointer) === 2 && in_array($pointer['chu_de'] ?? null, ['tu_van', 'so_sanh', 'sku', 'kien_thuc', 'cho_moc_gia', 'thu_xe'], true);
    }

    public function checkVersions(PhienChat $chat, ?int $filterVersion, ?int $contextVersion): void
    {
        $this->expire($chat);
        if ($contextVersion !== null && $contextVersion !== $chat->phien_ban_ngu_canh) {
            throw new ChatConflict('PHIEN_BAN_NGU_CANH_CU', 'Ngữ cảnh đã thay đổi hoặc hết hạn. Hãy tải lại phiên.');
        }
        if ($filterVersion !== null && $filterVersion !== $chat->phien_ban_bo_loc) {
            throw new ChatConflict('PHIEN_BAN_BO_LOC_CU', 'Bộ lọc đã thay đổi. Vui lòng tải lại phiên.');
        }
    }

    public function forget(PhienChat $chat): void
    {
        if ($chat->bo_loc !== null) {
            $chat->phien_ban_bo_loc++;
        }
        $chat->bo_loc = null;
        $chat->ngu_canh = null;
        $chat->ngu_canh_het_han = null;
        $chat->phien_ban_ngu_canh++;
    }

    /** Tin lưu thường không là lời đồng ý tư vấn, cũng không thể nối tiếp mốc giá cũ. */
    public function interrupt(PhienChat $chat): void
    {
        if ($chat->ngu_canh !== null) {
            $chat->ngu_canh = $this->withSaved(null, $chat->ngu_canh['tam_luu'] ?? null);
            if (! $chat->bo_loc) {
                $chat->ngu_canh_het_han = null;
            }
            $chat->phien_ban_ngu_canh++;
        }
    }

    private function withSaved(?array $anchor, ?array $saved): ?array
    {
        return $saved ? ($anchor ?? ['chu_de' => 'nhu_cau']) + ['tam_luu' => $saved] : $anchor;
    }

    /** Trả về nhóm cần giữ khi ghi con trỏ mới trong cùng giao dịch. */
    public function applyFilters(PhienChat $chat, array $answer): ?array
    {
        $next = $answer['bo_loc'];
        $restart = $answer['dat_lai'] ?? false;
        if ($restart && isset($next['ma_sku'])) {
            $next = [];
        }
        $saved = $chat->ngu_canh['tam_luu'] ?? null;
        if ($restart || ! $next) {
            $saved = null;
        } elseif (! isset($next['ma_sku']) && $chat->bo_loc && ShoppingFilters::group($chat->bo_loc) !== ShoppingFilters::group($next)) {
            // Một bộ lọc cho nhóm vừa rời, không lưu SKU, vị trí, nguồn, giá bán hoặc văn bản.
            $saved = ['bo_loc' => $chat->bo_loc, 'het_han' => $chat->ngu_canh_het_han->timestamp];
        }
        if ($saved && ($answer['quen_chieu_cao'] ?? false)) {
            unset($saved['bo_loc']['chieu_cao_cm']);
            if (! $saved['bo_loc']) {
                $saved = null;
            }
        }
        if (! isset($next['ma_sku']) && ($chat->bo_loc ?? []) != $next) {
            if (! ShoppingFilters::valid($next)) {
                throw new LogicException('Bộ lọc do máy chủ tạo không đúng hợp đồng.');
            }
            $chat->bo_loc = $next ?: null;
            $chat->phien_ban_bo_loc++;
        }
        // SKU và kết quả RAG có thể làm thay đổi đối tượng đang xem dù bộ lọc giữ nguyên.
        $chat->phien_ban_ngu_canh++;

        return $saved;
    }

    public function remember(PhienChat $chat, TinNhanChat $bot, array $answer, ?array $saved): void
    {
        $mode = $answer['che_do'];
        if ($mode === 'xa_giao' || ($answer['giu_ngu_canh'] ?? false)) {
            // Tăng phiên bản để phát hiện gửi đồng thời, nhưng không thay mốc tư vấn và hạn nhớ.
            if (isset($chat->ngu_canh['ma_tin'])) {
                $chat->ngu_canh = $chat->ngu_canh + ['phien_ban_neo' => $chat->phien_ban_ngu_canh - 1];
            }

            return;
        }
        $anchor = null;
        if (isset($answer['tham_chieu'], $chat->ngu_canh['ma_tin'])) {
            // Luôn neo vào danh sách gốc. Câu trả lời về một xe không đánh số lại các thẻ.
            $anchor = ['chu_de' => 'tham_chieu', 'ma_tin' => $chat->ngu_canh['ma_tin']] + $answer['tham_chieu'];
        } elseif (($answer['cho_chieu_cao'] ?? false) && ($chat->ngu_canh['chu_de'] ?? null) === 'kien_thuc'
            && ! isset($chat->ngu_canh['cho_hoi'])) {
            $anchor = ['chu_de' => 'kien_thuc', 'ma_tin' => $chat->ngu_canh['ma_tin'], 'cho_hoi' => 'vua'];
            if (isset($chat->ngu_canh['phien_ban_neo'])) {
                $anchor['phien_ban_neo'] = $chat->ngu_canh['phien_ban_neo'] + 1;
            }
        } elseif (($answer['cho_moc_gia'] ?? false) && isset($chat->ngu_canh['ma_tin'])) {
            $anchor = ['chu_de' => 'cho_moc_gia', 'ma_tin' => $chat->ngu_canh['ma_tin']];
        } elseif (($answer['rag'] ?? $answer['tham_chieu_nguon'] ?? false) && $mode === 'tu_van' && $answer['nguon']) {
            $anchor = ['chu_de' => 'kien_thuc', 'ma_tin' => (string) $bot->getKey()];
        } elseif ($mode === 'thieu_nguon' && ! empty($answer['mau_tham_khao'])) {
            $anchor = ['chu_de' => 'thu_xe', 'ma_tin' => (string) $bot->getKey()];
        } elseif (in_array($mode, ['tu_van', 'so_sanh', 'sku'], true) && $answer['san_pham']) {
            $anchor = ['chu_de' => $mode, 'ma_tin' => (string) $bot->getKey()];
        }
        $chat->ngu_canh = $this->withSaved($anchor, $saved);
        if (! $chat->bo_loc && ! $anchor) {
            $chat->ngu_canh_het_han = null;

            return;
        }
        // Các tin riêng, thao tác tài khoản và câu không rõ không giữ số đo lâu hơn.
        $quickLookup = $chat->bo_loc && (isset($answer['tham_chieu_nguon']) || in_array($anchor['chu_de'] ?? null, ['kien_thuc', 'sku'], true));
        if (($anchor && ! $quickLookup && $mode !== 'hoi_lai') || $chat->isDirty('bo_loc') || in_array($mode, ['khong_khop', 'thieu_nguon'], true) && empty($answer['rag'])) {
            $until = now()->addMinutes(max(1, min(1440, (int) config('chat.memory_minutes'))))->startOfSecond();
            $chat->ngu_canh_het_han = $chat->het_han?->lt($until) ? $chat->het_han : $until;
        }
    }

    public function comparisonCards(PhienChat $chat, string $input): array
    {
        $topic = $chat->ngu_canh['chu_de'] ?? null;
        if (! in_array($topic, ['tu_van', 'so_sanh', 'cho_moc_gia', 'tham_chieu', 'thu_xe'], true)) {
            return [];
        }
        $text = CatalogVocabulary::fold($input);
        if (! PriceReference::requested($text) && ($topic !== 'cho_moc_gia' || ! PriceReference::positionOnly($text))) {
            return [];
        }
        $last = $this->anchor($chat);
        if (! $last || $last->tuVan['che_do'] === 'sku') {
            return [];
        }

        $cards = $this->ordered($last);
        if (isset($chat->ngu_canh['vi_tri']) && preg_match('/\b(?:(?:chiec|xe|con|model) (?:nay|ay|do|vua roi)|no)\b/', $text)
            && ! preg_match('/\b(?:thu|so|dau|cuoi)\b/', $text)) {
            return [$cards[$chat->ngu_canh['vi_tri'] - 1] ?? null];
        }

        return $cards;
    }

    /** Một trích dẫn đã duyệt có thể xác định mẫu, nhưng chưa chỉ định SKU. */
    public function referencedProduct(PhienChat $chat): ?string
    {
        if (($chat->ngu_canh['chu_de'] ?? null) !== 'kien_thuc') {
            return null;
        }

        return $this->anchor($chat)?->tuVan['nguon'][0]['ma_san_pham'] ?? null;
    }

    public function referenceCards(PhienChat $chat, bool $shoppingOnly = false): array
    {
        $message = $this->anchor($chat);
        if ($shoppingOnly && $message?->tuVan['che_do'] === 'sku') {
            return [];
        }

        return $message ? $this->ordered($message) : [];
    }

    private function anchor(PhienChat $chat): ?TinNhanChat
    {
        $id = $chat->ngu_canh['ma_tin'] ?? null;
        if (! $id) {
            return null;
        }
        $bot = $chat->messages()->whereKey($id)->where('nguoi_gui', 'bot')->first();
        $meta = $bot?->thong_tin_tu_van;
        $topic = $chat->ngu_canh['chu_de'];
        if (! $bot || (string) $bot->getKey() !== $id
            || ($meta['phien_ban_bo_loc'] ?? null) !== $chat->phien_ban_bo_loc
            || ! is_array($meta['ma_bien_the'] ?? null) || ! array_is_list($meta['ma_bien_the'])
            || count($meta['ma_bien_the']) > 3
            || ! array_all($meta['ma_bien_the'], fn ($sku) => is_string($sku) && ctype_digit($sku))) {
            return null;
        }
        $mode = ($meta['rag'] ?? $meta['tham_chieu_nguon'] ?? false) ? 'kien_thuc' : ($meta['che_do'] ?? null);
        if (isset($meta['ma_tham_khao'])) {
            $ids = $meta['ma_tham_khao'];
            if ($mode !== 'thieu_nguon' || $meta['ma_bien_the'] || ! is_array($ids) || ! array_is_list($ids)
                || ! $ids || count($ids) > 3 || ! array_all($ids, fn ($id) => is_string($id) && ctype_digit($id))) {
                return null;
            }
            $mode = 'thu_xe';
        }
        $version = $chat->ngu_canh['phien_ban_neo'] ?? $chat->phien_ban_ngu_canh;
        if ($topic === 'tham_chieu') {
            if (! in_array($mode, ['tu_van', 'so_sanh', 'sku', 'thu_xe'], true) || isset($meta['vi_tri_tham_chieu'])
                || ! is_int($meta['phien_ban_ngu_canh'] ?? null) || $meta['phien_ban_ngu_canh'] >= $chat->phien_ban_ngu_canh) {
                return null;
            }
        } elseif ($topic === 'cho_moc_gia') {
            if (! in_array($mode, ['tu_van', 'so_sanh', 'thu_xe'], true)) {
                return null;
            }
        } elseif ($topic === 'kien_thuc' && ($chat->ngu_canh['cho_hoi'] ?? null) === 'vua') {
            if ($mode !== 'kien_thuc' || ($meta['phien_ban_ngu_canh'] ?? null) !== $version - 1) {
                return null;
            }
        } elseif ($topic !== $mode || ($meta['phien_ban_ngu_canh'] ?? null) !== $version) {
            return null;
        }
        $this->reader->refreshCards(collect([$bot]));
        if ($mode === 'thu_xe' && empty($bot->tuVan['mau_tham_khao'])) {
            return null;
        }

        return $topic === 'kien_thuc' && empty($bot->tuVan['nguon']) ? null : $bot;
    }

    private function ordered(TinNhanChat $bot): array
    {
        $live = array_column($bot->tuVan['mau_tham_khao'] ?? $bot->tuVan['san_pham'], null, 'ma_bien_the');

        // Duy trì vị trí gốc kể cả khi một thẻ ở giữa không còn hiển thị.
        return array_map(fn ($id) => $live[$id] ?? null, $bot->thong_tin_tu_van['ma_tham_khao'] ?? $bot->thong_tin_tu_van['ma_bien_the']);
    }

    /** Lấy khóa và kiểm tra lại hạn trước khi xóa, không đụng tới lịch sử hoặc thứ tự danh sách. */
    public function prune(): int
    {
        $count = 0;
        $stale = PhienChat::query()->whereNotNull('ngu_canh_het_han')->where(fn ($q) => $q
            ->where('ngu_canh_het_han', '<=', now())->orWhere('che_do', 'da_dong')->orWhere('het_han', '<=', now())
            ->orWhere('ngu_canh->tam_luu->het_han', '<=', now()->timestamp));
        foreach ($stale->select('ma_phien_chat')->lazyById(100, 'ma_phien_chat') as $item) {
            $count += DB::transaction(function () use ($item) {
                $chat = PhienChat::lockForUpdate()->find($item->getKey());
                if (! $chat || ! $this->expire($chat)) {
                    return 0;
                }
                DB::table('phien_chat')->where('ma_phien_chat', $chat->getKey())->update(
                    $chat->getDirty() + ['ngay_cap_nhat' => DB::raw('ngay_cap_nhat')]
                );

                return 1;
            }, 3);
        }

        return $count;
    }
}
