<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/** Đọc giá bằng số nguyên VND, giữ biên mở để dùng trực tiếp với điều kiện SQL. */
final class ShoppingBudget
{
    private const NUMBER = '(?:\d{1,3}(?:[., ]\d{3}){2,3}|\d{1,3}[.,]\d{3}|\d+(?:[.,]\d+)?)';

    private const UNIT = '(?:trieu|tr|cu|nghin|ngan(?! sach)|k|vnd|dong|d|₫)';

    private const UNCLEAR = 'Bạn cho biết mức tiền và đơn vị nhé, ví dụ từ 6 đến 8 triệu đồng.';

    /** Khi khách sửa đích danh một đầu khoảng giá, giữ nguyên đầu kia và biên đóng/mở. */
    public static function revise(string &$text, array &$previous): array
    {
        // Chỉ đọc phần còn lại sau khi tách số đo. “Nặng 58 kg” cũng có dạng bỏ dấu là “nang”.
        if (preg_match('/\b(?:tang|nang|giam|ha|cong|tru)(?: (?:ngan sach|gia|tran|san))? (?:them |bot |di )?(?=\d)/', $text)
            || preg_match('/\b(?:them|bot) \d+[.,]?\d*\s*(?:trieu|tr|cu|k|nghin|ngan|dong)\b/', $text)) {
            throw new InvalidArgumentException('Bạn ghi tổng ngân sách mới thay vì mức tăng hoặc giảm nhé.');
        }
        // “Tăng lên 10 triệu” sửa trần. “Tăng thêm 10 triệu” vẫn cần hỏi lại.
        $text = preg_replace('/\b(?:tang|nang|giam|ha)(?: (?:gia|tran|ngan sach))? (?:len|xuong|con) (?=\d)/', 'toi da ', $text);
        $lower = preg_match('/\b(?:gia san|muc san|toi thieu|san (?:len|xuong))\b/', $text);
        $upper = preg_match('/\b(?:gia tran|muc tran|toi da|tran (?:len|xuong))\b/', $text);
        $text = preg_replace('/\b(?:gia san|muc san|toi thieu|san) (?:len |xuong |la |thanh |con )?(?=\d)/', 'toi thieu ', $text);
        $text = preg_replace('/\b(?:gia tran|muc tran|toi da|tran) (?:len |xuong |la |thanh |con )?(?=\d)/', 'toi da ', $text);
        $budget = self::extract($text);
        if (! $budget) {
            if ($lower || $upper) {
                throw new InvalidArgumentException(self::UNCLEAR);
            }

            return [];
        }
        unset($previous['gia_re_nhat']);
        if (! ($upper && ! $lower && ! isset($budget['gia_tu']))) {
            unset($previous['gia_tu'], $previous['gom_gia_tu']);
        }
        if (! ($lower && ! $upper && ! isset($budget['gia_den']))) {
            unset($previous['gia_den'], $previous['gom_gia_den'], $previous['gia_mong_muon']);
        }
        if (isset($budget['gia_tu'], $previous['gia_den']) || isset($budget['gia_den'], $previous['gia_tu'])) {
            if (! ShoppingFilters::valid($budget + $previous)) {
                throw new InvalidArgumentException('Mức giá mới xung đột với đầu còn lại. Bạn ghi lại cả khoảng giá giúp mình nhé.');
            }
        }

        return $budget;
    }

    /** Tách cụm giá khỏi câu để cỡ bánh, mã xe và chiều cao được kiểm độc lập. */
    public static function extract(string &$text): array
    {
        // Chỉ gộp phần nghìn có đơn vị, không đoán "7 triệu 500".
        $text = preg_replace_callback('/(?<![\d.,])(\d{1,5})\s*(?:trieu|tr|cu)\s+(\d{1,3})\s*(?:k|nghin|ngan)\b/',
            fn ($m) => $m[1].'tr'.str_pad($m[2], 3, '0', STR_PAD_LEFT), $text);
        $text = preg_replace('/\b(?:do lai|tro lai|do xuong|quay dau)\b/', 'tro xuong', $text);
        $text = preg_replace('/\b(?:do len|tro len)\b/', 'tro len', $text);
        $text = preg_replace('/\b(?:gia thap hon|gia mem hon|re hon) (?=\d)/', 'duoi ', $text);
        $text = preg_replace('/\b(?:khoang|tam|du kien|xap xi) (?:gia )?(?=\d)/', 'tam ', $text);
        $text = preg_replace('/\b(?:khong qua|toi da|duoi|tren|tu|toi thieu)\s+\K(?:tam|khoang)\s+/', '', $text);
        $text = str_replace(['khong duoi', 'khong thap hon', 'khong tren', 'khong hon', 'khong cao hon', 'den duoi '],
            ['toi thieu', 'toi thieu', 'toi da', 'toi da', 'toi da', 'duoi '], $text);
        $text = preg_replace('/(?<![.,\d])(\d+)\s*(?:trieu|tr|cu) ruoi\b/', '$1tr5', $text);
        $number = self::NUMBER;
        $unit = self::UNIT;
        $expression = '~(?<![a-z0-9.,])(?:(?<prefix>khong qua|khong vuot qua|toi da|toi thieu|duoi|tren|lon hon|it hon|den|tu|tam|khoang|exact|bang|<=|>=|<|>)\s*)?'
            ."(?<amount>$number)\\s*(?<unit>$unit)?(?<tail>\\d+)?(?![a-z0-9]|[.,]\\d)~";
        preg_match_all($expression, $text, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
        if (! $all) {
            return [];
        }
        // Không suy đơn vị cho số đơn lẻ. Ngoại lệ duy nhất là khoảng chung đơn vị.
        if (count($all) > 2 || preg_match('/(?:[+−]|\bam)\s*\d|\bruoi\b|(?:^|\s)0\d{8,}\b/u', $text)
            || preg_match('/[-–]\s*$/u', substr($text, 0, $all[0][0][1]))
            || count($all) === 1 && preg_match('/[-–]\s*\d/u', $text)) {
            throw new InvalidArgumentException(self::UNCLEAR);
        }
        $first = $all[0];
        $prefix = $first['prefix'][0] ?? '';
        $start = $first[0][1];
        if (count($all) === 2) {
            $second = $all[1];
            $end = $start + strlen($first[0][0]);
            $between = trim(substr($text, $end, $second[0][1] - $end));
            $next = $second['prefix'][0] ?? '';
            // “Tầm 7 triệu, nhưng tối đa 8 triệu” có một mức ưu tiên và một trần.
            // Không biến 7 triệu thành mức sàn hoặc tự suy đơn vị từ số còn lại.
            if ($prefix === 'tam' && in_array($next, ['toi da', 'khong qua', 'duoi', '<', '<='], true)
                && in_array(trim($between, ', '), ['', 'nhung', 'va'], true)) {
                if (preg_match('/^\s*tro (?:len|xuong)\b/', substr($text, $second[0][1] + strlen($second[0][0])))) {
                    throw new InvalidArgumentException(self::UNCLEAR);
                }
                $target = self::amount($first);
                $ceiling = self::amount($second);
                $inclusive = ! in_array($next, ['duoi', '<'], true);
                if ($target > $ceiling || ($target === $ceiling && ! $inclusive)) {
                    throw new InvalidArgumentException('Giá bạn mong muốn vượt mức cho phép. Bạn muốn chi tối đa bao nhiêu?');
                }
                $end = $second[0][1] + strlen($second[0][0]);
                $text = substr_replace($text, ' ', $start, $end - $start);

                return ['gia_mong_muon' => $target, 'gia_den' => $ceiling, 'gom_gia_den' => $inclusive];
            }
            if (! in_array($prefix, ['', 'tu', 'tam', 'khoang', 'toi thieu', 'tren', '>', '>='], true)
                || ! (($between === '' && in_array($next, ['den', 'duoi', 'toi da', '<', '<='], true))
                    || ($next === '' && in_array($between, ['-', '–', 'toi'], true))
                    || (in_array($between, ['va', ','], true) && in_array($next, ['duoi', 'toi da', '<', '<='], true)))) {
                throw new InvalidArgumentException(self::UNCLEAR);
            }
            $min = self::amount($first, $second['unit'][0]);
            $max = self::amount($second, $first['unit'][0]);
            $lower = ! in_array($prefix, ['tren', '>'], true);
            $upper = ! in_array($next, ['duoi', '<'], true);
            if ($min + (int) ! $lower > $max - (int) ! $upper) {
                throw new InvalidArgumentException('Khoảng giá đang mâu thuẫn. Bạn muốn tìm từ bao nhiêu đến bao nhiêu đồng?');
            }
            $end = $second[0][1] + strlen($second[0][0]);
            $result = ['gia_tu' => $min, 'gom_gia_tu' => $lower, 'gia_den' => $max, 'gom_gia_den' => $upper];
        } else {
            $value = self::amount($first);
            $end = $start + strlen($first[0][0]);
            $suffix = substr($text, $end);
            $from = in_array($prefix, ['tu', 'toi thieu', 'tren', 'lon hon', '>', '>='], true);
            $approximate = $prefix === 'tam';
            if (preg_match('/^\s*(?:dong\s+)?tro (len|xuong)\b/', $suffix, $direction)) {
                $allowed = $direction[1] === 'len' ? ['', 'tam', 'tu', 'toi thieu', '>='] : ['', 'tam', 'toi da', 'khong qua', '<='];
                if (! in_array($prefix, $allowed, true)) {
                    throw new InvalidArgumentException(self::UNCLEAR);
                }
                $from = $direction[1] === 'len';
                $approximate = false;
                $end += strlen($direction[0]);
            }
            $result = $from
                ? ['gia_tu' => $value, 'gom_gia_tu' => ! in_array($prefix, ['tren', 'lon hon', '>'], true)]
                : ['gia_den' => $value, 'gom_gia_den' => ! in_array($prefix, ['duoi', 'it hon', '<'], true)];
            if (in_array($prefix, ['exact', 'bang'], true)) {
                $result += ['gia_tu' => $value, 'gom_gia_tu' => true];
            }
            if ($approximate) {
                $result['gia_mong_muon'] = $value;
            }
        }
        $text = substr_replace($text, ' ', $start, $end - $start);

        return $result;
    }

    private static function amount(array $match, ?string $shared = null): int
    {
        $number = $match['amount'][0];
        $unit = $match['unit'][0] ?? $shared;
        $tail = $match['tail'][0] ?? '';
        $scale = match ($unit) {
            'trieu', 'tr', 'cu' => 6,
            'ngan', 'nghin', 'k' => 3,
            default => 0,
        };
        if ($tail !== '' && ($unit !== 'tr' || strlen($tail) > 3 || ! ctype_digit($number))) {
            throw new InvalidArgumentException(self::UNCLEAR);
        }
        if ($scale > 0) {
            [$whole, $fraction] = array_pad(preg_split('/[.,]/', $number), 2, $tail);
            if (! ctype_digit($whole) || strlen($fraction) > min(2, $scale) && $tail === '') {
                throw new InvalidArgumentException(self::UNCLEAR);
            }
            $digits = $whole.str_pad($fraction, $scale, '0');
        } else {
            if (! preg_match('/^(?:\d+|\d{1,3}([., ])\d{3}(?:\1\d{3})*)$/D', $number)) {
                throw new InvalidArgumentException(self::UNCLEAR);
            }
            $digits = str_replace(['.', ',', ' '], '', $number);
            if ($unit === null && strlen($digits) < 6) {
                throw new InvalidArgumentException(self::UNCLEAR);
            }
        }
        if (strlen($digits) > 12 || (int) $digits <= 0) {
            throw new InvalidArgumentException(self::UNCLEAR);
        }

        return (int) $digits;
    }
}
