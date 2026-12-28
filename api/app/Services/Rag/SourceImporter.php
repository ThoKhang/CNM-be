<?php

namespace App\Services\Rag;

use App\Models\DoanTriThuc;
use App\Models\NguonTriThuc;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SourceImporter
{
    public function __construct(private readonly SourceLibrary $library) {}

    public function stage(string $code): NguonTriThuc
    {
        // Tại lần nhập đầu có thể chưa có dòng để khóa. Đọc lại sau khi bên kia thắng khóa UNIQUE.
        try {
            return $this->write($code);
        } catch (UniqueConstraintViolationException) {
            return $this->write($code);
        }
    }

    private function write(string $code): NguonTriThuc
    {
        return DB::transaction(function () use ($code) {
            $latest = NguonTriThuc::where('ma_nguon', $code)->orderByDesc('phien_ban')->lockForUpdate()->first();
            $document = $this->library->get($code);
            if ($document->expires !== null && $document->expires <= now('UTC')->toDateTimeString()) {
                throw new InvalidArgumentException('Nguồn đã hết hiệu lực.');
            }
            if ($latest && $document->matches($latest)) {
                return $latest;
            }
            if ($latest && $document->canUpgrade($latest)) {
                $latest->forceFill(['metadata' => $document->metadata, 'dau_noi_dung' => $document->digest])->save();

                return $latest;
            }

            $version = ($latest?->phien_ban ?? 0) + 1;
            $draft = NguonTriThuc::forceCreate($document->attributes($version));
            foreach ($document->chunks as $chunk) {
                DoanTriThuc::forceCreate($chunk + [
                    'nguon_id' => $draft->getKey(),
                    'vec' => LocalIndex::vector($chunk['van_ban_tim']),
                ]);
            }

            return $draft;
        }, 3);
    }
}
