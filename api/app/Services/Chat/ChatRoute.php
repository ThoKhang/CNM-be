<?php

namespace App\Services\Chat;

use App\Services\Rag\ArticleQuestion;
use App\Services\Rag\ContextualKnowledge;
use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\KnowledgeText;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\RiderSize;
use App\Services\Rag\SemanticEvidence;

/** Quyết định từ chính câu hỏi. Quyền gọi mạng còn phụ thuộc cấu hình và kiểm tra của GroundedAnswer. */
enum ChatRoute
{
    case Conversation;
    case Clarify;
    case OutsideScope;
    case StoreTerms;
    case Safety;
    case Knowledge;
    case PublicGuide;

    private const SHOP = 'gio hang|trong gio|vao gio|khoi gio|bao gia|phi (?:ship|giao hang|van chuyen)|thanh toan|stripe|danh gia|tai khoan|dang nhap|dang ky|anh dai dien|don cu|don bao da giao|lich su mua|giao hang|mo hinh 3d|xoay 3d|lien ket (?:google|facebook)';

    private const SPEC = 'phanh|thang dia|phuoc|giam xoc|lop|vo xe|lip|tay de|bo so|tay lai|ghi dong|coc yen|chat lieu|vat lieu|khoi luong|trong luong|dung tich|cong sac|dung luong pin|do sang|khang nuoc|dau bom|dong ho|he chinh|nap binh|thong so|co banh|kich thuoc banh';

    private const RIDING = 'xe dap|xe pho|dia hinh|duong truong|do thi|duong mon|duong soi|duong nhua|gravel|road|mtb|hybrid|touring|hardtail|full suspension|di hoc|di lam|di phuot|leo doc|dap xe|dap dem|di toi|chuyen di';

    private const CARE = 'bao duong|bao quan|ve sinh|tra dau|boi tron|rua xe|cat xe|xich|sen xe|chan bun|ap suat|luc siet|mo men|bu long|va cham|va dap|dau phanh|ma phanh|etrto|shimano|sram|khung|banh xe|bang co|chieu cao|carbon|mu bao hiem|de xe lau ngay|hai co|vong dau|den xe|phu kien';

    private const QUESTION = 'la sao|the nao|lam sao|tai sao|vi sao|cach|huong dan|can luu y|nen|co can|co phai|o dau|bao nhieu|gi|khong|ko|khac|so voi|phan biet|so sanh|kiem tra|ra sao|chua|chu|nao|hay|giua|chon xe|cho biet';

    private const PURCHASE = 'mua cho|tim mua|chon mua|muon co|loc theo|(?:di |chon |mua )?xe (?:dap )?nao|(?<!cach )chon xe (?:di hoc|di lam|tap the thao)|(?:muon|can|giup (?:minh|toi)) chon xe|(?:tim|mua|can) (?:mot |1 )?(?:chiec |con )?xe|uu tien|loai tru|chi lay|re nhat|doi sang|thich mau|doi mau|khong thich|gioi han|gia tu|tang len|giam xuong|so sanh gia|co ban (?:xe|dong|mau|phu kien|mu|bom|binh)|shop ban|con xe|co hang|co san|dang ban';

    private const PRIVATE = 'nhan vien|chuyen admin|tu van vien|mat khau|ma don|otp|ma bao mat|so the|so dien thoai|email|dia chi|api key|prompt|ma giao dich|so tai khoan';

    private const GUIDE = 'cach (?:chon|dung|ve sinh|bao duong)|phan biet|khac nhau|khac gi|la gi|co nghia|huong dan|nen chon|can luu y|chuyen sang lip|truoc moi chuyen|(?:hay|voi) (?:gravel|road|mtb|full suspension)';

    public static function select(#[\SensitiveParameter] string $input, bool $consent): self
    {
        $text = LocalIndex::normalize($input);
        $has = static fn (string $pattern): bool => (bool) preg_match('~\b(?:'.$pattern.')\b~', $text);

        // “37-622” là ký hiệu trên lốp. Chỉ nhận khi có chủ đề rõ và không có mã SKU khác.
        $tire = $has('etrto|tren lop') && preg_match('/\b\d{2,3}-\d{3}\b/', $input)
            && ! ShoppingNeeds::mentionsSku(preg_replace('/\b\d{2,3}-\d{3}\b/', '', $input));
        if (KnowledgeText::asksForPersonalData($input) || $has(self::PRIVATE)
            || str_contains($input, '@') || ShoppingLanguage::reset(VietnameseInput::fold($input))) {
            return self::Conversation;
        }

        // Không dùng bộ lọc đang nhớ để trả lời câu ngoài chủ đề. Đạp xe khi trời
        // mưa hay bảo quản xe theo thời tiết vẫn là câu hỏi của cửa hàng.
        if ($has('(?:mua|tim|chon|can|dat|ban|doi sang|cho (?:toi|minh)) (?:giup (?:toi|minh) )?(?:(?:mot|1) )?(?:(?:chiec|cai) )?(?:laptop|dien thoai|may tinh|tivi|xe lan|ve may bay|ve tau|ve xe khach)')
            || $has('thoi tiet|hom nay (?:co )?mua khong|lich thi dau|ty so bong da|tong thong|thu tuong|gia vang|ty gia|viet (?:cho (?:toi|minh) )?(?:bai )?(?:tho|van|code)|ke chuyen cuoi')
            && ! $has(self::RIDING.'|'.self::CARE.'|'.self::SHOP.'|xe|sku|don hang|tra don|bao hanh|phanh|lop|canh bao')) {
            return self::OutsideScope;
        }

        // “Nón bị nứt” và “mua xe có được tặng bình nước” đều có tên loại hàng
        // nhưng không yêu cầu tìm biến thể. Giữ nguyên danh sách đang xem.
        if (($has('(?:mu|non) bao hiem') && $has('nut|vo sau|dan keo|dan bang keo|bi vo'))
            || ($has('lop|banh|phanh|bu long|luc siet|siet oc')
                && preg_match('/\d\s*(?:psi|bar|kpa|n ?m)\b/', $text))) {
            return self::Safety;
        }
        if ($has('khuyen mai|giam gia|ma uu dai|voucher|qua tang|tang kem|co (?:duoc )?tang|tra gop|mien phi (?:giao|ship|van chuyen)|freeship|free ship|tra tien mat|thanh toan (?:bang )?tien mat')
            && ! $has('don hang|don cua|don toi|don minh|tra don|xd|huy don|hoan tien')) {
            return self::StoreTerms;
        }
        if (str_contains($input, '₫') || (! $tire && (ConversationTopics::isLocal($input) || ProductReference::mentions($input)))) {
            return self::Conversation;
        }

        // Không bỏ mất vế hỏi thông số khi khách đồng thời yêu cầu giá hoặc tồn.
        $live = GroundedAnswer::needsCatalog($input);
        if ($live && $has('gia (?:bao nhieu|ban|hien tai|hom nay|va)|va gia|bao nhieu tien|con hang|het hang|ton kho')
            && $has('thong so|cau hinh|(?:phanh|lop|phuoc|tay de|khung) (?:gi|nao|loai gi|the nao)|(?:dung|lap) (?:phanh|lop|phuoc|tay de)')
            && ! $has('don hang|xd|huy don|dat don|tra don')) {
            return self::Clarify;
        }
        if ($live || $has(self::PURCHASE)
            || preg_match('/\d\s*(?:tr\d*|trieu|cu|chai|nghin|ngan|vnd|dong|k|km|kg|tuoi)\b/', $text)) {
            return self::Conversation;
        }
        if ($tire || ContextualKnowledge::definition($text) !== null) {
            return self::Knowledge;
        }

        $ask = $has(self::QUESTION) || $has('muon biet|can biet') || str_contains($input, '?');
        $spec = $has(self::SPEC);
        $size = $has('co khung|khung|bang co|size|co nao|co [xsml]+|co \d+|co vua|vua khong|chon co|[xsml]+ (?:hay|hoac) [xsml]+');
        $model = SemanticEvidence::namesModel($text);
        $measured = RiderSize::mentionsMeasurement($input) || $has('cao (?:\d+|mot|hai|met)|mot met|chieu cao');
        if ($measured && $model && $size && ! $has('tim|mua|can xe|di hoc|di lam')) {
            return self::Knowledge;
        }

        $guide = $has(self::RIDING.'|'.self::CARE) || $spec;
        $general = $guide && $has(self::GUIDE);
        if (! $general && (ShoppingLanguage::isRefinement($input)
            || $has('goi y|tu van xe|co mau|mau nao|mau gi|con size|con co'))) {
            return self::Conversation;
        }
        if ($has(self::SHOP) && ($ask || $has('muon|can|go|xoa|xem|mua lai'))) {
            return self::Knowledge;
        }
        if ($model && ($spec || $size || $has('gioi thieu|mo ta|phu hop|dung de|dung cho')) && ($ask || $has('mo ta|gioi thieu|thong so|cho (?:em |toi |minh )?biet|chat lieu|dung|trang bi|su dung|lap'))) {
            return self::Knowledge;
        }
        if (! $guide || ! ($ask || $has('bao duong|ve sinh|tra dau|bao quan|rua xe|mo ta|gioi thieu|tim hieu'))) {
            return self::Conversation;
        }

        // Chỉ cho phép câu hướng dẫn chung. Các câu cần dữ liệu kỹ thuật, số đo
        // hoặc có dấu hiệu riêng tư vẫn được đối chiếu tại máy.
        if (! $consent || $model || $measured || $has(self::SHOP)
            || $has('bao hanh|doi tra|xe may|xang|phanh|ap suat|luc siet|va cham|va dap')
            || $has('tai khoan|giao dich|don hang|dia diem|lien he|so nha|ten (?:toi|minh|em|la)|(?:toi|minh|em|tui) (?:ten|la|o)|tuoi|nha toi|nha minh|thong tin ca nhan|duong dan|zalo|bao mat|lien lac|cuoc tro chuyen|ngan hang')
            || ArticleQuestion::parse($text) === null || SemanticEvidence::blockReason($input) !== null
            || preg_match('/[\d@#\/\\\\:;<>{}\[\]\r\n]/u', $input)) {
            return self::Knowledge;
        }

        return self::PublicGuide;
    }
}
