<?php

namespace App\Services\Rag;

final class KnowledgeCode
{
    /** Mã nguồn tối đa 100 ký tự, trong khi slug của sản phẩm có thể dài 280. */
    public const MAX_INLINE_SLUG = 97;

    public static function product(string $slug): string
    {
        // Slug hợp lệ không bắt đầu bằng dấu gạch. Dành riêng "sp--" cho dạng rút gọn.
        return strlen($slug) <= self::MAX_INLINE_SLUG ? 'sp-'.$slug : 'sp--'.hash('sha256', $slug);
    }

    public static function chart(string $slug): string
    {
        return 'co-'.substr(self::product($slug), 3);
    }

    public static function valid(string $code): bool
    {
        return strlen($code) <= 100 && (bool) preg_match(
            '/\A(?:(?:sp|co|faq|hd)-[a-z0-9]+(?:-[a-z0-9]+)*|(?:sp|co)--[0-9a-f]{64})\z/', $code
        );
    }
}
