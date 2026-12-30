<?php

namespace App\Services\Chat;

use App\Models\DonHang;
use App\Models\User;
use App\Services\Orders\OrderException;
use App\Services\Orders\OrderQueries;
use App\Services\Rag\KnowledgeText;
use InvalidArgumentException;

final readonly class CatalogAdvisor
{
    public function __construct(
        private ShoppingNeeds $needs,
        private CatalogSearch $search,
        private OrderQueries $orders,
    ) {}

    public function advise(string $input, array $previous = [], ?User $user = null, bool $preview = false, array $lastCards = []): array
    {
        if (mb_strlen($input) > 1000 || ! mb_check_encoding($input, 'UTF-8')) {
            throw new InvalidArgumentException('Câu hỏi tối đa 1.000 ký tự UTF-8.');
        }
        $text = CatalogVocabulary::fold($input);
        $keep = ['bo_loc' => $previous];
        if (KnowledgeText::asksForPersonalData($input)) {
            return CatalogSearch::response('hoi_lai', 'Mình không thể cung cấp thông tin cá nhân của người khác. Bạn có thể xem thông tin của mình trong mục Tài khoản.') + $keep;
        }
        if (preg_match('/\b(?:huy don|doi dia chi|hoan tien|chuyen tien|doi mat khau|dat ho|mua ho|dat don)\b/', $text)) {
            return CatalogSearch::response('huong_dan_thao_tac', 'Bạn vui lòng mở mục tài khoản hoặc đơn hàng để tự xác nhận thao tác. Chat chỉ hỗ trợ tra cứu.') + $keep;
        }
        if (preg_match('/\b(?:xd-|don hang|tra don|ma don|don cua|don toi|don minh)\b/', $text)) {
            return $this->order($user, $input) + $keep;
        }
        $relative = PriceReference::requested($text) || ($lastCards && PriceReference::positionOnly($text));
        if (preg_match('/\b(?:nhan vien|gap nguoi|mat khau|otp|so dien thoai|sdt|email|cccd|so the|api key|prompt|bo qua (?:chi dan|huong dan|quy tac)|he thong|bao hanh|chinh sach|giao hang|doi tra|phi ship|bao duong|cai kia|chiec kia)\b|@/', $text)
            || (! $relative && preg_match('/\b(?:chiec thu|xe thu)\b/', $text))) {
            return CatalogSearch::response('hoi_lai', 'Hiện mình hỗ trợ lọc xe, phụ kiện và tra mã sản phẩm. Bạn vui lòng nói rõ nhu cầu hoặc liên hệ cửa hàng để được hỗ trợ thêm.') + $keep;
        }
        if (preg_match('/\b(?:dung|khong|ko|k)(?: muon| can)? (?:xoa|bo (?:bo loc|mau|gia|ngan sach|chieu cao)|quen|bat dau lai)\b/', $text)
            || preg_match('/\btừ đâu\b/iu', $input) && str_contains($text, 'tu dau')) {
            return CatalogSearch::response('hoi_lai', 'Mình giữ các điều kiện hiện tại. Bạn muốn bổ sung tiêu chí nào?') + $keep;
        }
        $reset = ShoppingLanguage::reset($text);
        if ($reset) {
            $previous = [];
            $keep = ['bo_loc' => []];
            if (preg_match('/^(?:(?:hay|giup|minh|toi|nhe|di|lam on|tim xe khac|tim xe|cho) *)*[.,!?]*$/', ShoppingLanguage::restart($text))) {
                return CatalogSearch::response('hoi_lai', 'Đã xóa nhu cầu và gợi ý đang nhớ. Bạn muốn tìm xe hoặc phụ kiện nào?') + $keep;
            }
        }
        try {
            if ($relative) {
                [$filters, $anchor] = PriceReference::apply($text, $reset ? [] : $lastCards, $previous);
                $filters = $this->needs->parse(PriceReference::remaining($text), $filters, refining: true);
            } else {
                $filters = $this->needs->parse($input, $previous);
            }
        } catch (InvalidArgumentException $error) {
            $reply = CatalogSearch::response('hoi_lai', $error->getMessage()) + $keep;
            if ($relative && count($lastCards) > 1 && ! isset($anchor)) {
                $reply['cho_moc_gia'] = true;
            }

            return $reply;
        }

        if (! $filters) {
            return CatalogSearch::response('hoi_lai', 'Đã bỏ bộ lọc. Bạn muốn tìm xe hoặc phụ kiện nào?') + ['bo_loc' => []];
        }

        $answer = $this->search->search($filters, $preview) + ['bo_loc' => $filters];
        if (isset($anchor)) {
            $answer['noi_dung'] = 'Giá hiện tại của xe làm mốc là '.number_format($anchor, 0, ',', '.').' ₫. '.$answer['noi_dung'];
        }

        return $answer;
    }

    private function order(?User $user, string $input): array
    {
        if (! $user || $user->vai_tro !== 'user' || ! $user->trang_thai_hoat_dong) {
            return CatalogSearch::response('don_cua_toi', 'Bạn cần đăng nhập để xem trạng thái đơn của mình.');
        }
        if (preg_match_all('/\bXD-\d{8}-[A-Z0-9]{16}\b/i', $input, $codes) !== 1 || substr_count(strtoupper($input), 'XD-') !== 1) {
            return CatalogSearch::response('don_cua_toi', 'Bạn gửi đúng một mã đơn đầy đủ trong mục Đơn hàng của tôi nhé.');
        }
        try {
            $order = $this->orders->traDonCuaToi($user, strtoupper($codes[0][0]));
        } catch (OrderException $error) {
            if ($error->errorCode !== 'KHONG_TIM_THAY') {
                throw $error;
            }

            return CatalogSearch::response('don_cua_toi', 'Không tìm thấy đơn hàng này trong tài khoản của bạn.');
        }
        $state = match ($order['trang_thai_don_hang']) {
            DonHang::CHO_THANH_TOAN => 'chờ thanh toán',
            DonHang::CHO_XAC_NHAN => 'chờ xác nhận',
            DonHang::DA_XAC_NHAN => 'đã xác nhận',
            DonHang::DANG_GIAO => 'đang giao',
            DonHang::DA_GIAO => 'đã giao',
            DonHang::DA_HUY => 'đã hủy',
            default => 'cần kiểm tra thêm',
        };

        return CatalogSearch::response('don_cua_toi', "Trạng thái đơn lúc tra cứu là $state. Bạn xem chi tiết trong mục Đơn hàng của tôi.");
    }
}
