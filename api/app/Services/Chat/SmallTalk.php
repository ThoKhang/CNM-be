<?php

namespace App\Services\Chat;

/** Chỉ nhận câu xã giao trọn vẹn. Không chuyển lời chào thành bộ lọc hay gửi danh tính ra ngoài. */
final class SmallTalk
{
    private const PHRASES = [
        'hello' => '(?:(?:xin )?chao(?: buoi (?:sang|chieu|toi))?|hello|hi+|hey|alo|helo)(?: (?:ban(?! (?:la|ten|co|biet|nho|doan|giup|lam|tu van))|shop|(?:chat ?)?bot|ad|velo ?7))?(?: oi)?|(?:ban|shop|bot|ad|velo ?7) oi',
        'bot' => '(?:(?:cho (?:toi|minh) (?:hoi|biet)|(?:toi|minh) muon biet) )?(?:ban|bot|shop|em|may) (?:la ai(?: hay nguoi(?: that)?)?|la gi|ten (?:la )?gi|co phai (?:la )?(?:ai|bot|chatbot|nguoi that) khong)|(?:(?:hay |tu )?gioi thieu|ban (?:hay )?(?:tu )?gioi thieu) (?:ve )?(?:ban than|ban|minh)|ten (?:cua )?ban (?:la )?gi|who are you',
        'visitor' => '(?:ban (?:co )?(?:biet|nho|doan) )?(?:toi|minh|em|tui|tao) (?:la ai|ten (?:la )?gi)(?: khong)?|ten (?:cua )?(?:toi|minh) (?:la )?gi|who am i',
        'help' => '(?:(?:ban|bot|shop) )?(?:co the )?(?:lam (?:duoc )?gi|giup (?:toi|minh|em) (?:duoc )?gi|tu van (?:duoc )?(?:nhung )?gi)|(?:giup (?:toi|minh)|tu van (?:cho )?(?:toi|minh)|huong dan su dung|help)',
        'thanks' => '(?:(?:minh|toi|em|xin) )?(?:cam on|cam on rat nhieu|cam on nhieu|tks|thx|thanks?|thank you)(?: (?:ban|shop|bot|ad|velo ?7))?(?: (?:rat )?nhieu)?',
        'bye' => '(?:tam biet|bye(?: bye)?|hen gap lai)(?: (?:ban|shop|bot))?',
    ];

    public static function intents(string $input): array
    {
        $text = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', VietnameseInput::fold($input)));
        $text = preg_replace('/ (?:ko|k|khum|hong)$/', ' khong', $text);
        $parts = [];
        while ($text !== '') {
            foreach (self::PHRASES as $key => $phrase) {
                if (preg_match('~^(?:'.$phrase.')(?: (?:a|nha|nhe|vay|the|voi|ha|nao|di))?(?: |$)~D', $text, $match)) {
                    $parts[$key] = true;
                    $text = substr($text, strlen($match[0]));
                    if (preg_match('/^(?:va|con) (.+)$/D', $text, $tail)) {
                        $text = $tail[1];
                    }

                    continue 2;
                }
            }

            // Ví dụ “Chào bạn, mình cần xe đi học” vẫn phải được tư vấn.
            return [];
        }

        return $parts;
    }

    public static function reply(string $input, bool $signedIn, bool $hasContext, array $filters = []): ?string
    {
        $parts = self::intents($input);
        if (! $parts) {
            return null;
        }

        $lines = [];
        if (isset($parts['hello'])) {
            $lines[] = 'Chào bạn!';
        }
        if (isset($parts['bot']) || isset($parts['visitor']) || isset($parts['hello']) || isset($parts['help'])) {
            $lines[] = 'Mình là trợ lý AI của VELO7, chuyên tư vấn xe đạp.';
            if (isset($parts['visitor'])) {
                $lines[] = $signedIn
                    ? 'Bạn đã đăng nhập rồi. Để xem tên và thông tin cá nhân, bạn mở mục Tài khoản nhé.'
                    : 'Bạn đang ở chế độ khách nên mình chưa biết tên bạn.';
            } elseif (isset($parts['help']) || isset($parts['bot'])) {
                $lines[] = 'Mình có thể giúp bạn chọn xe vừa túi tiền, so sánh hai mẫu hoặc tra cỡ khung theo chiều cao.';
            }
        }
        if (isset($parts['thanks'])) {
            $lines[] = 'Rất vui được giúp bạn!';
        }
        if (isset($parts['bye'])) {
            $lines[] = 'Hẹn gặp lại bạn ở VELO7. Chúc bạn có những chuyến đi thật vui!';
        } elseif (! isset($parts['thanks'])) {
            $lines[] = match (true) {
                $hasContext && ! isset($parts['visitor']) && ShoppingFilters::group($filters) === 'phu-kien' => 'Bạn muốn xem tiếp phụ kiện hay quay lại chọn xe?',
                $hasContext && ! isset($parts['visitor']) && isset($filters['muc_dich']) => 'Bạn muốn tìm tiếp xe'.ShoppingFilters::purposeLabel($filters['muc_dich']).' hay đổi nhu cầu?',
                isset($parts['bot']) && ! isset($parts['visitor']) => 'Bạn đã để ý mẫu xe nào chưa?',
                $hasContext => 'Bạn muốn tiếp tục với lựa chọn vừa rồi hay tìm một mẫu khác?',
                isset($parts['visitor']) && ! isset($parts['hello']) => 'Bạn muốn mình giúp gì khi chọn xe?',
                default => 'Bạn định dùng xe để đi học, đi làm hay đạp thể thao?',
            };
        }

        return implode(' ', $lines);
    }
}
