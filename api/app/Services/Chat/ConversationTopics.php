<?php

namespace App\Services\Chat;

use App\Models\PhienChat;
use App\Models\User;
use App\Services\Rag\ContextualKnowledge;

/** Một lượt chỉ có một nhóm đang lọc. Việc quay lại luôn chạy lại truy vấn bán hàng. */
final readonly class ConversationTopics
{
    private const PREFIX = '(?:(?:cho|giup) )?(?:(?:minh|toi) )?(?:(?:muon|can|hay) )?';

    private const RETURN_TO = '(?:quay lai|tro lai|tiep tuc|xem lai)';

    private const ALTERNATIVE = '(?:(?:cho |doi sang |doi |tim |goi y |xem |xem them |co |con )*(?:model(?: xe)?|xe|chiec)(?: nao)? khac|doi model(?: xe)?(?=$|,))(?: khong)?\b';

    private const PAUSE = '(?:doi chu de|chuyen chu de|(?:tam dung|tam ngung|tam thoi dung|dung)(?: (?:viec )?(?:tu van|tim|xem|mua))?(?: xe(?: dap)?| phu kien)?)';

    public function __construct(
        private CatalogAdvisor $advisor,
        private BudgetAlternative $budget,
        private ConversationMemoryService $memory,
        private ProductFollowup $followup,
        private BikeShortlist $shortlist,
        private ContextualKnowledge $knowledge,
        private ShopFaq $faq,
    ) {}

    public static function isLocal(string $input): bool
    {
        $text = self::command($input);

        return SmallTalk::intents($input) !== [] || ShoppingNeeds::mentionsSku($input)
            || ShoppingSummary::requested($text) || BikeShortlist::detail($text) !== null
            || ShopFaq::identify($input) !== null
            || ShoppingLanguage::negatedChange($text) || KnowledgeIntent::asksAboutCategory($text)
            || BudgetAlternative::request($text) !== null || BikeShortlist::requested($text)
            || (bool) preg_match('~^(?:'.self::RETURN_TO.'\b|'.self::ALTERNATIVE.'|'.self::PAUSE.'$|(?:doi|chuyen)(?: model| xe)? (?:sang|qua)\b)~', $text)
            || (bool) preg_match('~^(?:(?:xem|mua|tim|chon|goi y|can|them) )?(?:phu kien|mu bao hiem|non bao hiem|binh nuoc|bom (?:tay|san|xe)|lamp(?: xe)?(?: truoc| sau)?|xe dap)$~', $text);
    }

    private static function command(string $input): string
    {
        $text = trim(VietnameseInput::fold($input), ' !?.');

        return trim(preg_replace('~^'.self::PREFIX.'| (?:giup (?:toi|minh)|nhe|nha|di|voi)$~', '', $text));
    }

    public function answer(PhienChat $chat, string $input, ?User $user): array
    {
        $text = VietnameseInput::fold($input);
        $current = $chat->bo_loc ?? [];
        if (($reply = SmallTalk::reply($input, $user !== null, (bool) ($current || $chat->ngu_canh), $current)) !== null) {
            return CatalogSearch::response('xa_giao', $reply) + ['bo_loc' => $current];
        }
        // “Stripe không cho mở phiên” là câu về thanh toán. Tách trước khi
        // nhận “không cho” là phủ định đổi người đi xe, vẫn ưu tiên lệnh xóa.
        $reset = ShoppingLanguage::reset($text);
        if (! $reset && ($code = ShopFaq::identify($input)) !== null) {
            return $this->faq->answer($code) + ['bo_loc' => $current];
        }
        if ($reset || ShoppingLanguage::negatedChange($text)) {
            return $this->advisor->advise($input, $current, $user);
        }
        if ($lookup = ShoppingNeeds::skuPurpose($input)) {
            [$sku, $intent] = $lookup;
            $match = $this->advisor->results(['ma_sku' => $sku]);
            $card = $match['san_pham'][0] ?? null;
            if (count($match['san_pham']) !== 1 || $card['ma_sku'] !== $sku) {
                return CatalogSearch::response('hoi_lai', 'Bạn gửi mã SKU đầy đủ của một sản phẩm đang bán để mình kiểm tra công dụng nhé.')
                    + ['bo_loc' => $current];
            }
            $fact = $this->knowledge->product($card['ma_san_pham'], $intent);
            if (! $fact) {
                return CatalogSearch::response('thieu_nguon', 'Mình chưa có tài liệu đã duyệt về công dụng của đúng mẫu này.')
                    + ['bo_loc' => $current];
            }
            [$description, $source] = $fact;

            return CatalogSearch::response('sku', $description.' [S1]', [$card], [$source])
                + ['bo_loc' => ['ma_sku' => $sku]];
        }

        $command = self::command($input);
        if (ShoppingSummary::requested($command)) {
            return CatalogSearch::response('xa_giao', ShoppingSummary::describe($current)) + ['bo_loc' => $current];
        }
        if (($style = BikeShortlist::detail($command)) !== null) {
            return $this->shortlist->choose($chat, $style);
        }
        if (BikeShortlist::requested($command)) {
            return $this->shortlist->choose($chat);
        }
        $choice = BudgetAlternative::request($command);
        if ($choice === 'ngoai') {
            return $this->budget->show($current);
        }
        if ($choice === 'giu') {
            if (! isset($current['gia_den'])) {
                return CatalogSearch::response('hoi_lai', 'Bạn muốn giữ mức tối đa bao nhiêu?') + ['bo_loc' => $current];
            }
            $answer = $this->advisor->results($current);
            unset($answer['cho_xem_them']);
            if ($answer['che_do'] === 'khong_khop' && isset($current['mau_sac'])) {
                $answer['noi_dung'] = 'Mình giữ ngân sách ban đầu. Bạn có muốn bỏ lọc màu '.$current['mau_sac'].' để xem thêm xe cùng mức giá?';
            } else {
                $answer['noi_dung'] = 'Mình giữ ngân sách ban đầu. '.$answer['noi_dung'];
            }

            return $answer;
        }
        if (preg_match('/^(?:thu )?bo loc (mau|hang|3d|chat lieu)$/D', $command, $remove) && $current) {
            $key = match ($remove[1]) {
                'mau' => 'mau_sac', 'hang' => 'thuong_hieu', '3d' => 'co_3d', 'chat lieu' => 'chat_lieu',
            };
            // Khi nới một yêu cầu bắt buộc, các màu/hãng bị loại vẫn bị loại.
            if (isset($current[$key])) {
                unset($current[$key]);
                if (! array_diff_key($current, ['nhom' => true])) {
                    return CatalogSearch::response('hoi_lai', BikeAdvice::question([])) + ['bo_loc' => []];
                }

                return $this->advisor->results($current);
            }
        }
        if (KnowledgeIntent::asksAboutCategory($command)) {
            return $this->guide($chat) + ['bo_loc' => $current];
        }
        if ($current && ! in_array($chat->ngu_canh['chu_de'] ?? null, ['sku', 'kien_thuc'], true)
            && self::wrongGroup($command, ShoppingFilters::group($current))) {
            return CatalogSearch::response('hoi_lai', 'Danh sách vừa xem thuộc nhóm sản phẩm khác. Bạn nói “quay lại xe” hoặc “quay lại phụ kiện” rồi chọn vị trí trên danh sách mới nhé.') + ['bo_loc' => $current];
        }
        if (preg_match('~^'.self::PAUSE.'$~', $command)) {
            $message = $current ? 'Mình tạm dừng gợi ý. Bạn có thể nói “xem lại danh sách” để tìm tiếp.' : 'Bạn muốn hỏi về chủ đề nào?';

            return CatalogSearch::response('hoi_lai', $message) + ['bo_loc' => $current];
        }
        if (preg_match('~^'.self::ALTERNATIVE.'(.*)$~', $command, $parts)) {
            return $this->alternatives($chat, $current, trim($parts[1], ' ,:;'), $user);
        }
        if (preg_match('~^('.self::RETURN_TO.')\b(.*)$~', $command, $parts)) {
            return $this->resume($chat, $current, $parts[1], trim($parts[2], ' ,:;'), $user);
        }

        $answer = $this->followup->answer($chat, $input)
            ?? $this->advisor->advise($input, $current, $user, lastCards: $this->memory->comparisonCards($chat, $input));
        if (preg_match('/\b(?:bo|xoa|quen|khong can nho) (?:bo loc )?chieu cao\b/', $text) && ! isset($answer['bo_loc']['chieu_cao_cm'])) {
            $answer['quen_chieu_cao'] = true;
        }

        if (preg_match('/^(?:(?:xin )?chao|hi|hello)\b/', $text) && in_array($answer['che_do'], ['tu_van', 'sku', 'so_sanh', 'thieu_nguon', 'khong_khop'], true)) {
            $answer['noi_dung'] = 'Chào bạn! '.$answer['noi_dung'];
        }

        return $answer;
    }

    private function guide(PhienChat $chat): array
    {
        $topic = $chat->ngu_canh['chu_de'] ?? null;
        $position = $chat->ngu_canh['vi_tri'] ?? null;
        $keep = [];
        if ($topic === 'kien_thuc') {
            $product = $this->memory->referencedProduct($chat);
            $category = $product ? $this->knowledge->category([$product]) : null;
        } elseif (in_array($topic, ['tu_van', 'so_sanh', 'tham_chieu', 'sku', 'thu_xe'], true)) {
            $cards = $this->memory->referenceCards($chat);
            $selection = $position ? [$cards[$position - 1] ?? null] : $cards;
            $category = $selection && ! in_array(null, $selection, true)
                ? $this->knowledge->category(array_column($selection, 'ma_san_pham')) : null;
            if ($category) {
                $keep['tham_chieu'] = ['vi_tri' => $position, 'cho_hoi' => null];
            }
        } else {
            $category = $chat->bo_loc['danh_muc'] ?? null;
        }

        return $this->knowledge->guide($category ?? '') + $keep;
    }

    private static function wrongGroup(string $command, string $group): bool
    {
        $other = $group === 'phu-kien' ? 'xe(?: dap)?' : 'phu kien';

        return (bool) preg_match('~\b'.$other.' (?:thu|so|nay|ay|kia|vua roi|dau|cuoi|khac|[1-3])\b(?!\s*(?:trieu|tr|k|cu|nghin))~', $command);
    }

    private function resume(PhienChat $chat, array $current, string $verb, string $target, ?User $user): array
    {
        $saved = $chat->ngu_canh['tam_luu']['bo_loc'] ?? [];
        $missing = CatalogSearch::response('hoi_lai', 'Mình chưa có nhu cầu còn hiệu lực cho nhóm đó. Bạn cho biết loại sản phẩm và ngân sách nhé.') + ['bo_loc' => $current];
        $previous = in_array($target, ['chu de truoc', 'nhom truoc', 'group truoc', 'nhu cau truoc'], true);
        if ($previous || $target === '') {
            $base = $previous || ($verb === 'quay lai' && $saved) ? $saved : $current;
            $extra = '';
        } elseif (preg_match('~^(?:(?:viec|phan|chuyen|tim|chon|tu van|mua|xem|loc|goi y|danh sach) )*(xe dap|xe|phu kien|danh sach|nhu cau|tu van|tim kiem)\b(?: (?:cu|ban dau|luc nay|vua roi|truoc do|truoc|vua xem))?(.*)$~', $target, $parts)) {
            $group = match ($parts[1]) {
                'xe', 'xe dap' => 'xe-dap', 'phu kien' => 'phu-kien', default => null,
            };
            $base = ! $group || ShoppingFilters::group($current) === $group ? $current : $saved;
            $extra = trim($parts[2], ' ,:;');
        } else {
            // Không biến câu "quay lại đơn hàng" thành yêu cầu xem xe.
            return $this->advisor->advise($target, $current, $user);
        }
        if (! $base) {
            return $missing;
        }

        return $this->rerun($base, $extra, $current, $user);
    }

    /** Một truy vấn mới cho cả việc đổi mẫu lẫn khôi phục nhóm có sửa điều kiện. */
    private function rerun(array $base, string $extra, array $current, ?User $user, array $exclude = []): array
    {
        if ($extra === '' || preg_match('/^giu (?:nguyen )?(?:dieu kien|tieu chi|ngan sach|bo loc)(?: cu)?$/', $extra)) {
            return $this->advisor->results($base, excludeProducts: $exclude);
        }

        $answer = $this->advisor->advise($extra, $base, $user, excludeProducts: $exclude);
        if (in_array($answer['che_do'], ['tu_van', 'so_sanh', 'khong_khop', 'thieu_nguon'], true)
            && ! isset($answer['bo_loc']['ma_sku']) && ShoppingFilters::group($answer['bo_loc']) === ShoppingFilters::group($base)) {
            return $answer;
        }
        // Không chuyển nhóm nếu phần sửa điều kiện mơ hồ hoặc mâu thuẫn.
        $why = $answer['che_do'] === 'hoi_lai' ? $answer['noi_dung'] : 'Bạn muốn tìm xe hay phụ kiện?';

        return CatalogSearch::response('hoi_lai', $why) + ['bo_loc' => $current];
    }

    private function alternatives(PhienChat $chat, array $current, string $extra, ?User $user): array
    {
        $topic = $chat->ngu_canh['chu_de'] ?? null;
        $cards = $this->memory->referenceCards($chat, shoppingOnly: true);
        $position = $chat->ngu_canh['vi_tri'] ?? null;
        $exclude = array_column(array_filter($position ? [$cards[$position - 1] ?? null] : $cards), 'ma_san_pham');
        if (! $current || ! $exclude || ! in_array($topic, ['tu_van', 'so_sanh', 'tham_chieu', 'thu_xe'], true)) {
            return CatalogSearch::response('hoi_lai', 'Bạn muốn đổi mẫu nào? Hãy xem lại danh sách hoặc nêu nhu cầu tìm xe nhé.') + ['bo_loc' => $current];
        }

        $filters = $current;
        unset($filters['mau_xe']);
        $answer = $this->rerun($filters, $extra, $current, $user, $exclude);
        if ($answer['che_do'] !== 'hoi_lai') {
            $answer['noi_dung'] = 'Mình tìm mẫu khác theo các điều kiện đang chọn. '.$answer['noi_dung'];
        }

        return $answer;
    }
}
