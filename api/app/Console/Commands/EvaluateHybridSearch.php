<?php

namespace App\Console\Commands;

use App\Services\Rag\KnowledgeFile;
use InvalidArgumentException;

final class EvaluateHybridSearch extends EvaluateSearch
{
    protected const DATASET = '4e';

    public const FINGERPRINT = '084e13644b762e6ab5390ee347191fe48a7e344d3ca55142c5307e62e038866b';

    public const AUDIT_FINGERPRINT = '5d5a7bc0a88df9afe2c7dc51278416d22aac0e1c5f190ac067fec62ba4843e9f';

    public const CRITERIA_FINGERPRINT = 'bf163afe702773b7e5c9487a907b437b48930074a6c7d1dbd088cac2aaaab4a2';

    public const HOLDOUT_FINGERPRINT = '5efeeedb6f8ab13aa121ff888828ab3f899c458c8cfc445b385cc006c833b601';

    protected $signature = 'rag:hybrid-evaluate {--live : Gửi tối đa 28 câu công khai qua API}
        {--audit : Đo riêng 12 câu A và kiểm tra các trường bằng chứng}
        {--holdout : Đo riêng 24 câu T của 4E.1}
        {--cases= : Chọn mã H, A hoặc T của bộ đang dùng, cách nhau bằng dấu phẩy}';

    protected $description = '4E.1 · Đo bộ H, A hoặc T. Mặc định chỉ kiểm tra điều kiện.';

    public static function withCriteria(array $cases): array
    {
        $name = '4e-criteria.json';
        $bytes = str_replace("\r\n", "\n", (string) @file_get_contents(resource_path('evaluation/'.$name), length: KnowledgeFile::MAX_BYTES + 1));
        if (! hash_equals(self::CRITERIA_FINGERPRINT, hash('sha256', $bytes))) {
            throw new InvalidArgumentException('Tiêu chí chấm bộ H đã thay đổi.');
        }
        $criteria = KnowledgeFile::decode($bytes, $name, false);
        if (array_keys($criteria) !== array_column($cases, 'id')) {
            throw new InvalidArgumentException('Mã câu và tiêu chí chấm bộ H không khớp.');
        }

        return array_map(static fn ($case) => $case + $criteria[$case['id']], $cases);
    }
}
