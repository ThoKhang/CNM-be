<?php

namespace App\Services\Rag;

use InvalidArgumentException;
use JsonException;

/** Tệp nội bộ. Đọc lại từng lần, chỉ tái sử dụng kết quả phân tích khi toàn bộ byte còn khớp. */
final class KnowledgeFile
{
    public const MAX_BYTES = 1024 * 1024;

    private ?string $previous = null;

    private array $data;

    public function __construct(private readonly string $path, private readonly bool $list = true) {}

    public function read(): array
    {
        $name = basename($this->path);
        $bytes = is_file($this->path) ? @file_get_contents($this->path, length: self::MAX_BYTES + 1) : false;
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException("Không đọc được $name hoặc tệp vượt 1 MiB.");
        }
        if ($bytes === $this->previous) {
            return $this->data;
        }

        $this->data = self::decode($bytes, $name, $this->list);
        $this->previous = $bytes;

        return $this->data;
    }

    public static function decode(string $bytes, string $name, bool $list): array
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException("$name vượt 1 MiB.");
        }
        try {
            $data = json_decode($bytes, true, 12, JSON_THROW_ON_ERROR);
            if (! is_array($data) || ! str_starts_with(ltrim($bytes), $list ? '[' : '{')
                || array_is_list($data) !== $list) {
                throw new InvalidArgumentException("Cấu trúc gốc của $name không hợp lệ.");
            }
            self::checkKeys($bytes, $name);
        } catch (JsonException) {
            throw new InvalidArgumentException("JSON trong $name không hợp lệ.");
        }

        return $data;
    }

    /**
     * json_decode chỉ giữ giá trị cuối khi một trường xuất hiện hai lần.
     * Sau khi PHP đã kiểm cú pháp, duyệt các khóa theo từng đối tượng, bỏ qua chuỗi giá trị.
     * Giải mã cả khóa viết bằng escape Unicode để nhận ra hai cách viết của cùng một khóa.
     */
    private static function checkKeys(string $json, string $name): void
    {
        $stack = [];
        $length = strlen($json);
        for ($i = 0; $i < $length; $i++) {
            if ($json[$i] === '{') {
                $stack[] = [];
            } elseif ($json[$i] === '}') {
                array_pop($stack);
            } elseif ($json[$i] === '"') {
                $start = $i++;
                while ($json[$i] !== '"') {
                    $i += $json[$i] === '\\' ? 2 : 1;
                }
                $next = $i + 1 + strspn($json, " \r\n\t", $i + 1);
                if (($json[$next] ?? '') !== ':') {
                    continue;
                }
                $key = json_decode(substr($json, $start, $i - $start + 1), true, 2, JSON_THROW_ON_ERROR);
                $level = count($stack) - 1;
                if (isset($stack[$level][$key])) {
                    throw new InvalidArgumentException("Trùng tên trường trong $name tại byte $start.");
                }
                $stack[$level][$key] = true;
            }
        }
    }
}
