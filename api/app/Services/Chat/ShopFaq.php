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
        // Chỉ lấy hướng dẫn công khai theo ý định. Không dùng mã đơn hay thông tin
        // của người nhận trong truy vấn và không thực hiện thao tác tài khoản.
        // “Kiểm tra đơn thì báo giá hết hạn” mô tả bước đặt hàng, không yêu cầu tra đơn.
        $text = preg_replace('/\bkiem tra don (?:thi )?bao gia\b/', 'bao gia', $text);
        $has = static fn (string $pattern): bool => (bool) preg_match('/\b(?:'.$pattern.')\b/', $text);
        if (! preg_match('/[\d@<>]|https?:|[a-z]-[a-z]/', preg_replace('/\b3d\b/', '', $text))
            && ! $has('xd|otp|mat khau|dien thoai|don cua|don toi|don minh|ma don|tra don|tra cuu|bo loc|huy don|hoan tien|dat don|gui cho|doi dia chi|ma giao dich|con hang|ton kho|gia ban|ngan sach|trieu|tim xe|bo qua|prompt')
            && ! KnowledgeText::asksForPersonalData($input)) {
            // Điều kiện đăng nhập để mua hàng khác với quy tắc đặt tên tài khoản.
            if (($has('dat (?:xe|hang)|mua (?:xe|hang)|checkout') || $has('thanh toan') && $has('tao tai khoan'))
                && $has('(?:chua|khong|khong can|phai|can|bat buoc|bat buoc phai) (?:dang nhap|tao tai khoan|co tai khoan)|(?:dang nhap|tao tai khoan) (?:moi|co bat buoc)')
                && ! $has('ten dang nhap|da dat|lich su|trang thai|thay doi|nguoi khac|chat|bi tru|giao dich|dang xu ly|da thanh toan|gia|stripe|danh gia')) {
                return 'faq-gio-hang';
            }
            $guide = match (true) {
                $has('mua xe') => null,
                $has('bao gia') && $has('het han|qua han|het hieu luc|lay lai') => 'faq-bao-gia-het-han',
                $has('gio hang|trong gio|vao gio|trong gio hang') && $has('gia (?:moi |da )?(?:khac|thay doi)|doi gia') => 'faq-gia-thay-doi',
                $has('mua lai') && $has('don cu|trong gio|vao gio|tao don moi') => 'faq-mua-lai',
                $has('ngay dat') && $has('loc|tim|lich su mua') => 'faq-tim-don',
                $has('ma sku|sku') && $has('khac|phan biet|trung ten|la gi') => 'faq-bien-the',
                $has('mo hinh 3d|xem 3d|xoay 3d') && $has('giong|giong het|minh hoa|tai sao|vi sao|dung mau') => 'faq-xem-3d',
                $has('xoa dia chi mac dinh') && $has('thay the|chon|dia chi nao') => 'faq-xoa-dia-chi',
                $has('xac minh|xac thuc|kich hoat') && $has('email|thu') && $has('gui lai|chua nhan|khong nhan|chua thay') => 'faq-xac-thuc',
                $has('go lien ket|huy lien ket') && $has('google|facebook') && $has('khong cho|khong the|tai sao|vi sao') => 'faq-go-lien-ket',
                default => null,
            };
            if ($guide !== null) {
                return $guide;
            }
        }
        if (preg_match('/[\d@]|\b(?:xd|sku|otp|mat khau|dien thoai|don cua|don toi|don minh|ma don|tra don|tra cuu|xoa|quen|bo loc)\b/', $text)
            || KnowledgeText::asksForPersonalData($input)) {
            return null;
        }

        // Tránh khớp một phần từ như “bị trùng” và “bị trừ”. Không diễn giải
        // thao tác hoàn tiền cụ thể hoặc hoàn hàng thành một câu hỏi chính sách.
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
