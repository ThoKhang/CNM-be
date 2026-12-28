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

    public function stage(string $code, bool $redraft = false): NguonTriThuc
    {
        // Tại lần nhập đầu có thể chưa có dòng để khóa. Đọc lại sau khi bên kia thắng khóa UNIQUE.
        try {
            return $this->write($code, $redraft);
        } catch (UniqueConstraintViolationException) {
            return $this->write($code, $redraft);
        }
    }

    private function write(string $code, bool $redraft): NguonTriThuc
    {
        return DB::transaction(function () use ($code, $redraft) {
            $latest = NguonTriThuc::where('ma_nguon', $code)->orderByDesc('phien_ban')->lockForUpdate()->first();
            if ($redraft && (! $latest?->ngay_duyet || $latest->dang_dung || $latest->cong_khai)) {
                throw new InvalidArgumentException('Chỉ tạo lại bản nháp nếu bản mới nhất đã được duyệt rồi thu hồi.');
            }
            $document = $this->library->get($code);
            if ($document->expires !== null && $document->expires <= now('UTC')->toDateTimeString()) {
                throw new InvalidArgumentException('Nguồn đã hết hiệu lực.');
            }
            if (! $redraft && $latest && $document->matches($latest)) {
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
