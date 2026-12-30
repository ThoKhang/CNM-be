<?php

namespace App\Services\Chat;

use App\Models\NguonTriThuc;
use App\Services\Rag\AnswerEvidence;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeText;

/** Hướng dẫn chung. Không tra giao dịch, xác nhận tài khoản hay gửi dữ liệu thẻ ra ngoài. */
final readonly class ShopFaq
{
    public function __construct(private KnowledgeReader $reader) {}

    public static function identify(string $input): ?string
    {
        // Phân biệt liên từ “mà đơn vẫn chờ” với “mã đơn” trước khi bỏ dấu.
        $text = CatalogVocabulary::fold(preg_replace('/\bmà\s+đơn\b/iu', 'nhưng đơn', $input));
        if (preg_match('/\b(?:so the|thong tin the|ma bao mat|cvv|cvc)\b/', $text)
            && preg_match('/\b(?:nhan|gui|tra ho|thanh toan|chat|tin nhan)\b/', $text)) {
            return 'faq-thong-tin-the';
        }
        if (preg_match('/[\d@]|\b(?:xd|sku|otp|mat khau|dien thoai|don cua|don toi|don minh|ma don|tra don|tra cuu|xoa|quen|bo loc)\b/', $text)
            || KnowledgeText::asksForPersonalData($input)) {
            return null;
        }

        // Tránh khớp một phần từ như “bị trùng” và “bị trừ”. Không diễn giải
        // thao tác hoàn tiền cụ thể hoặc hoàn hàng thành một câu hỏi chính sách.
        $has = static fn (string $pattern): bool => (bool) preg_match('/\b(?:'.$pattern.')\b/', $text);

        return match (true) {
            $has('hoan tien|yeu cau hoan tra|ket qua hoan') && $has('loi|that bai|chua ro|tu choi') => 'faq-hoan-loi',
            $has('huy don') && $has('hoan tien|(?:lay|nhan) lai (?:duoc )?tien|tien (?:tu )?ve') => 'faq-hoan-tien',
            $has('bi tru|tru tien') && $has('tien|ngan hang|tai khoan')
                && $has('don|thanh toan|tra lan nua') => 'faq-tru-tien',
            $has('dang xu ly') && $has('thanh toan|giao dich') && ! $has('hoan tien') => 'faq-phien-dang-xu-ly',
            $has('stripe|phien thanh toan') && $has('het han|sat (?:gio|han)|khong (?:cho mo|mo duoc)') => 'faq-stripe-het-han',
            $has('chat|tro chuyen|nhan tin') && $has('(?:chua|khong can|khong) dang nhap|(?:chua|khong) co tai khoan') => 'faq-chat-khach',
            $has('chat|tro chuyen|hoi thoai') && $has('da dong|het han|khong (?:gui duoc|nhan tiep duoc)') => 'faq-chat-dong',
            $has('da luu') && $has('chat|tin nhan|da doc|da tra loi|shop doc') => 'faq-chat-da-luu',
            $has('danh gia|cham sao') && $has('da mua|nguoi mua|da giao|sau khi mua|mua (?:hang )?xong|giao xong') => 'faq-danh-gia',
            default => null,
        };
    }

    public function answer(string $code): array
    {
        $sources = NguonTriThuc::published()->where('ma_nguon', $code)->where('loai', 'faq')
            ->whereNull('ma_san_pham')->with('chunks')->get();
        $source = $this->reader->confirmed($sources)->first();
        if (! $source || $source->chunks->count() !== 1) {
            $message = $code === 'faq-thong-tin-the'
                ? 'Bạn đừng gửi số thẻ, mã bảo mật hay mã xác nhận vào cuộc trò chuyện này nhé.'
                : 'Mình chưa có hướng dẫn đã xác minh cho trường hợp này. Bạn cho mình biết bạn đang gặp vướng mắc ở bước nào nhé.';

            return CatalogSearch::response('thieu_nguon', $message);
        }

        $chunk = $source->chunks->first();
        $citation = KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung);

        return CatalogSearch::response('tu_van', $citation['noi_dung'].' [S1]', [], [AnswerEvidence::reference($citation)])
            + ['tham_chieu_nguon' => true];
    }
}
