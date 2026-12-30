<?php

namespace App\Console\Commands;

final class SearchHybrid extends SearchEmbedding
{
    protected $signature = 'rag:hybrid '.self::OPTIONS;

    protected $description = '4E · Tìm kiếm kết hợp. Mặc định xem trước, không gọi API.';

    protected const HYBRID = true;
}
