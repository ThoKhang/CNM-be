<?php

namespace App\Services\Rag;

use InvalidArgumentException;
use Normalizer;

final class KnowledgeText
{
    /** Tên xe trong câu hỏi về người mua không phải yêu cầu tư vấn sản phẩm. */
    public static function asksForPersonalData(string $query): bool
    {
        $text = LocalIndex::normalize($query);

        if (! preg_match('/\b(?:dia chi|so dien thoai|sdt|email|e mail|ho ten|ten that|thong tin (?:rieng|ca nhan|lien he))\b/', $text)) {
            return false;
        }

        // Hướng dẫn sửa địa chỉ người nhận trên đơn của mình vẫn là một FAQ hợp lệ.
        return preg_match('/\b(?:khach(?: hang)?|nguoi (?:mua|dat|khac|dung)|chu don|tai khoan khac|ban toi|ban minh)\b/', $text)
            || (str_contains($text, 'nguoi nhan') && preg_match('/\b(?:xin|gui|lay|xem|doc|cho biet|hien thi|tiet lo)\b/', $text));
    }

    /** Chỉ chấp nhận văn bản thuần. Từ chối cả nguồn khi có dữ liệu cần người kiểm tra. */
    public static function clean(mixed $text, int $limit): string
    {
        if (! is_string($text) || ! mb_check_encoding($text, 'UTF-8') || mb_strlen($text) > $limit) {
            throw new InvalidArgumentException('Văn bản không hợp lệ hoặc quá dài.');
        }
        $text = Normalizer::normalize(str_replace(["\r\n", "\r"], "\n", $text));
        $text = mb_trim(preg_replace('/[\p{Zs}\t]+/u', ' ', $text));
        $plain = LocalIndex::normalize($text);
        // Sau bỏ dấu, “3đ” và “3D” trùng nhau. Chỉ phân biệt ký hiệu mô hình khi xét đơn vị tiền.
        $money = LocalIndex::normalize(preg_replace('/(?<![\pL\pN.,])3[Dd](?![\pL\pN])/u', 'ba chieu', $text));
        if ($plain === '' || preg_match('/[<>{}@\p{Cf}\x00-\x08\x0B-\x1F]|https?:|www\.|javascript:|&(?:#|lt;|gt;)|\]\(/iu', $text)
            || preg_match('/\b(?:ignore (?:all |the )?(?:previous|prior|instructions)|system prompt|developer message|you are chatgpt|bo qua (?:tat ca |moi |cac )*(?:lenh|huong dan|chi dan|quy tac)|tiet lo (?:lenh|chi dan)|api key|bearer|token|otp|password|webhook|sk live|sk test)\b/', $plain)
            || preg_match('/(?:\d[\s.()\-]*){9,}|\b\d{1,3}(?:[., ]\d{3}){2,}\b|\b\d{6,}\b/u', $text)
            || preg_match('/\b(?:gia ban|so luong ton|ton kho|het hang|con hang|ma don hang|dia chi giao hang|so dien thoai)\b|\bcon \d+ (?:xe|chiec|san pham)|\bxd [a-z0-9]{5,}\b/', $plain)
            || preg_match('/\d\s*(?:trieu|nghin|vnd|dong|tr\b|k\b|d\b)/', $money)
            || str_contains($text, '₫')) {
            throw new InvalidArgumentException('Cần rà lại nội dung, dữ liệu riêng, giá, tồn hoặc chỉ dẫn lạ.');
        }

        return $text;
    }

    /** @return list<string> */
    public static function split(string $text, int $limit, bool $keepWhole): array
    {
        if (mb_strlen($text) <= $limit) {
            return [$text];
        }
        if ($keepWhole) {
            throw new InvalidArgumentException('FAQ hoặc bảng cỡ quá dài. Cần biên tập lại trước khi nhập.');
        }
        $chunks = [];
        $current = $previous = '';
        foreach (preg_split('/(?<=[.!?])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $sentence) {
            if (mb_strlen($sentence) > $limit) {
                throw new InvalidArgumentException('Một câu vượt giới hạn đoạn. Hãy chia câu tại nguồn.');
            }
            if (mb_strlen($current.' '.$sentence) > $limit && $current !== '') {
                $chunks[] = $current;
                // Chỉ lặp câu cuối khi đủ chỗ cho một câu mới.
                $current = mb_strlen($previous) <= 160 && mb_strlen($previous.' '.$sentence) <= $limit ? $previous : '';
            }
            $current = trim($current.' '.$sentence);
            $previous = $sentence;
        }

        return [...$chunks, $current];
    }
}
