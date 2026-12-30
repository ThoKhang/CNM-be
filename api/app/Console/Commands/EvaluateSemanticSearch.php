<?php

namespace App\Console\Commands;

final class EvaluateSemanticSearch extends EvaluateSearch
{
    protected const DATASET = '4d';

    public const FINGERPRINT = '4dbda37c619e75537bebcaf3d14d0b210d9d1258a384337a9d4947cf627e673e';

    protected $signature = 'rag:semantic-evaluate {--live : Gửi tối đa 28 câu công khai qua API}';

    protected $description = '4D · Đo truy hồi trên 32 câu. Mặc định chỉ kiểm tra điều kiện.';
}
