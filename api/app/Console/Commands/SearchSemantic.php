<?php

namespace App\Console\Commands;

final class SearchSemantic extends SearchEmbedding
{
    protected $signature = 'rag:semantic '.self::OPTIONS;

    protected $description = '4D · Tìm kiếm ngữ nghĩa. Mặc định xem trước, không gọi API.';

    protected const HYBRID = false;
}
