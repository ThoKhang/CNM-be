<?php

namespace App\Services\Rag;

final class EmbeddingVector
{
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
