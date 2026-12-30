<?php

namespace App\Services\Rag;

final class EmbeddingVector
{
    /** Chỉ so sánh hai vector thuộc cùng cấu hình, không giả định độ dài bằng 1. */
    public static function cosine(#[\SensitiveParameter] array $left, #[\SensitiveParameter] array $right): float
    {
        $left = self::validate($left);
        $right = self::validate($right);
        $dot = $leftSquared = $rightSquared = 0.0;
        foreach ($left as $i => $x) {
            $y = $right[$i];
            $dot += $x * $y;
            $leftSquared += $x * $x;
            $rightSquared += $y * $y;
        }
        $score = $dot / sqrt($leftSquared) / sqrt($rightSquared);
        if (! is_finite($score)) {
            throw new EmbeddingException('Điểm cosine không hợp lệ.');
        }

        return max(-1.0, min(1.0, $score));
    }

    /** @return list<float> */
    public static function validate(#[\SensitiveParameter] mixed $vector): array
    {
        if (! is_array($vector) || ! array_is_list($vector) || count($vector) !== EmbeddingProfile::DIMENSIONS) {
            throw new EmbeddingException('Vector embedding phải có đúng 1536 phần tử.');
        }

        $normSquared = 0.0;
        foreach ($vector as $index => $value) {
            if ((! is_float($value) && ! is_int($value)) || ! is_finite($value)) {
                throw new EmbeddingException('Vector embedding chứa phần tử không hợp lệ.');
            }
            $vector[$index] = (float) $value;
            $normSquared += $value * $value;
        }
        if (! is_finite($normSquared) || $normSquared <= 0) {
            throw new EmbeddingException('Vector embedding không thể dùng để tính cosine.');
        }

        return $vector;
    }
}
