<?php

namespace App\Services\Rag;

use App\Contracts\EmbeddingProvider;
use App\Models\DoanTriThuc;
use App\Models\EmbeddingTriThuc;
use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/** Chỉ mục phụ của các đoạn đã công bố. Không lưu câu hỏi, khóa, phản hồi thô hoặc nội dung chat. */
final class EmbeddingStore
{
    private const LEASE_SECONDS = 120;

    public function __construct(
        private readonly KnowledgeReader $reader,
        private readonly EmbeddingProvider $provider,
        private readonly SourceLibrary $library,
        private readonly ProductCatalog $catalog,
    ) {}

    /**
     * Chỉ gọi từ tiến trình lập chỉ mục khi chủ động bật dịch vụ.
     * Trả false nếu đoạn không còn công khai, đã có vector hoặc do lượt khác xử lý.
     */
    public function index(int $chunkId, ?string $expectedSourceDigest = null): bool
    {
        if (! config('rag.enabled')) {
            throw new EmbeddingException('RAG đang tắt.');
        }
        $profile = $this->provider->profile();
        $token = (string) Str::uuid();
        $claim = DB::transaction(function () use ($chunkId, $profile, $token, $expectedSourceDigest) {
            $current = $this->document($chunkId, lock: true);
            if ($current === null) {
                return null;
            }
            [$source, $chunk] = $current;
            if ($expectedSourceDigest !== null && (! hash_equals($expectedSourceDigest, $source->dau_noi_dung)
                || ! $this->reviewed($source, new KnowledgeChecklist))) {
                return null;
            }
            $key = ['doan_tri_thuc_id' => $chunkId] + $profile->attributes();
            $row = EmbeddingTriThuc::where($key)->lockForUpdate()->first();
            $digest = self::digest($source, $chunk);
            if (in_array(self::state($row, $digest), ['san_sang', 'dang_xu_ly'], true)) {
                return null;
            }
            ($row ?? new EmbeddingTriThuc)->forceFill($key + [
                'dau_noi_dung' => $digest, 'trang_thai' => 'dang_xu_ly',
                'ma_luot' => $token, 'vec' => null,
            ])->save();

            return [$source->tieu_de, $chunk->noi_dung, $digest];
        }, 3);
        if ($claim === null) {
            return false;
        }

        [$title, $body, $digest] = $claim;
        $owner = ['doan_tri_thuc_id' => $chunkId, 'ma_luot' => $token, 'trang_thai' => 'dang_xu_ly'] + $profile->attributes();
        try {
            // Không giữ khóa MySQL trong lúc chờ HTTP. Không thử lại HTTP khi DB gặp deadlock.
            $vector = EmbeddingVector::validate($this->provider->embedDocument($title, $body));

            return DB::transaction(function () use ($chunkId, $owner, $digest, $vector, $profile, $expectedSourceDigest) {
                $current = $this->document($chunkId, lock: true);
                $row = EmbeddingTriThuc::where($owner)->lockForUpdate()->first();
                if (! $row) {
                    return false;
                }
                // Một lượt chậm không được ghi đè kết quả mới hoặc làm sống lại tài liệu đã thu hồi.
                if (! $current || ! hash_equals($digest, self::digest(...$current))
                    || ! hash_equals($digest, $row->dau_noi_dung) || $profile != $this->provider->profile()
                    || ($expectedSourceDigest !== null && ! $this->reviewed($current[0], new KnowledgeChecklist))
                    || ! $current[0]->withinEvidenceWindow(now('UTC'))) {
                    $row->delete();

                    return false;
                }

                return $row->forceFill(['trang_thai' => 'san_sang', 'ma_luot' => null, 'vec' => $vector])->save();
            }, 3);
        } catch (Throwable $exception) {
            // Lượt khác có thể dùng hết ngân sách giữa lúc xem trước và lúc gửi.
            // Chỉ nhả phần việc của chính mình, không ghi lỗi dịch vụ khi chưa gọi HTTP.
            if ($exception instanceof EmbeddingException && $exception->blockedBy !== null) {
                EmbeddingTriThuc::where($owner)->delete();
            } else {
                EmbeddingTriThuc::where($owner)->update(['trang_thai' => 'loi', 'ma_luot' => null, 'vec' => null]);
            }

            throw $exception;
        }
    }

    /** @return list<float>|null */
    public function read(int $chunkId): ?array
    {
        $row = EmbeddingTriThuc::where($this->provider->profile()->attributes())
            ->where('doan_tri_thuc_id', $chunkId)->where('trang_thai', 'san_sang')->first();
        if (! $row) {
            return null;
        }
        $document = $this->document($chunkId);
        if (! $document || ! hash_equals($row->dau_noi_dung, self::digest(...$document))) {
            return null;
        }

        return self::vector($row);
    }

    /**
     * Xác nhận lại từ MySQL sau khi xếp hạng. Điểm thuộc đúng đoạn và vector
     * vừa đọc. Không dùng nội dung cũ khi có thay đổi giữa hai lần đọc.
     */
    public function verifiedCandidate(int $id, KnowledgeChecklist $checklist, ?string $vectorHash = null): ?array
    {
        $row = ['part' => $id, 'hash' => $vectorHash, 'index_hash' => null];

        return $this->verifiedBatch([$id => $row], $checklist)[$id] ?? null;
    }

    /** Đọc nguồn, các đoạn và vector theo lô. Xác nhận cuối chạy với khóa chia sẻ. */
    public function verifiedBatch(array $rows, KnowledgeChecklist $checklist, int $deadlineNs = PHP_INT_MAX): array
    {
        $ids = array_keys($rows);
        $sources = NguonTriThuc::published()->useWritePdo()
            ->whereIn('id', DoanTriThuc::select('nguon_id')->whereKey($ids))
            ->when(DB::transactionLevel() > 0, fn ($q) => $q->sharedLock())
            ->with(['chunks' => fn ($q) => $q->useWritePdo()->when(DB::transactionLevel() > 0, fn ($q) => $q->sharedLock())])
            ->get();
        $records = [];
        if (array_filter(array_column($rows, 'hash'))) {
            $records = EmbeddingTriThuc::where($this->provider->profile()->attributes())
                ->whereIn('doan_tri_thuc_id', $ids)->where('trang_thai', 'san_sang')->useWritePdo()
                ->when(DB::transactionLevel() > 0, fn ($q) => $q->sharedLock())->get()->keyBy('doan_tri_thuc_id');
        }
        $checked = [];
        foreach ($sources as $source) {
            if (hrtime(true) >= $deadlineNs) {
                return [];
            }
            if (! $this->reviewed($source, $checklist)) {
                continue;
            }
            foreach ($source->chunks as $chunk) {
                if ($row = $rows[$chunk->id] ?? null) {
                    $checked[$chunk->id] = $this->checkedChunk($source, $chunk, $records[$chunk->id] ?? null, $row['hash'], $row['index_hash']);
                }
            }
        }

        return array_filter($checked);
    }

    private function checkedChunk(NguonTriThuc $source, DoanTriThuc $chunk, ?EmbeddingTriThuc $record, ?string $vectorHash, ?string $indexHash): ?array
    {
        if ($indexHash !== null && ! hash_equals($indexHash, hash('sha256', $source->tieu_de."\0".$chunk->van_ban_tim))) {
            return null;
        }
        if ($vectorHash !== null) {
            if (! $record || ! hash_equals(self::digest($source, $chunk), $record->dau_noi_dung)
                || ! hash_equals($vectorHash, hash('sha256', (string) $record->getRawOriginal('vec')))) {
                return null;
            }
        }
        if (! $source->withinEvidenceWindow(now('UTC'))) {
            return null;
        }

        return [
            'citation' => KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung),
            'keywords' => $source->metadata['tu_khoa'] ?? '',
        ];
    }

    /** Kiểm kê chỉ đọc theo cấu hình hiện tại. Không gọi API kể cả khi RAG_ENABLED=true. */
    public function status(): array
    {
        $profile = $this->provider->profile()->attributes();
        $counts = array_fill_keys(['chua_tao', 'dang_xu_ly', 'san_sang', 'loi', 'can_tao_lai'], 0);
        $sources = $this->scan(function ($source, $chunk, $state) use (&$counts) {
            $counts[$state]++;
        });

        return $profile + ['nguon_hop_le' => $sources, 'doan_hop_le' => array_sum($counts)] + $counts;
    }

    /** Chỉ giữ mã, phiên bản và trạng thái khi quét. Không đưa văn bản hoặc vector vào báo cáo lô. */
    public function inventory(array $types): array
    {
        $checklist = new KnowledgeChecklist;
        $items = [];
        $this->scan(function ($source, $chunk, $state) use (&$items, $checklist) {
            $items[] = [
                'id' => $chunk->id, 'code' => $source->ma_nguon, 'version' => $source->phien_ban,
                'part' => $chunk->thu_tu, 'type' => $source->loai, 'digest' => $source->dau_noi_dung,
                'state' => $this->reviewed($source, $checklist) ? $state : 'khong_khop_phieu',
            ];
        }, $types);

        return $items;
    }

    /** Chỉ dùng trong bộ đánh giá. Nạp theo lô để tránh đọc MySQL riêng cho từng câu hỏi. */
    public function evaluationSnapshot(): array
    {
        $checklist = new KnowledgeChecklist;
        $items = [];
        $this->scan(function ($source, $chunk, $state, $record) use (&$items, $checklist) {
            $ready = $state === 'san_sang' && $this->reviewed($source, $checklist);
            $items[] = [
                'code' => $source->ma_nguon, 'version' => $source->phien_ban, 'type' => $source->loai,
                'digest' => $source->dau_noi_dung, 'text' => $source->tieu_de.' '.$chunk->noi_dung,
                'title' => $source->tieu_de, 'body' => $chunk->noi_dung, 'metadata' => $source->metadata,
                'sizes' => $source->du_lieu_co['khoang'] ?? null,
                'vector' => $ready ? self::vector($record) : null,
            ];
        });

        return $items;
    }

    private function reviewed(NguonTriThuc $source, KnowledgeChecklist $checklist): bool
    {
        try {
            $document = $this->library->get($source->ma_nguon);

            return $document->matches($source)
                && $checklist->assessCatalog($document, $this->catalog)['ket_luan'] === 'de_nghi_duyet';
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    private function scan(callable $visit, ?array $types = null): int
    {
        $profile = $this->provider->profile()->attributes();
        $sources = 0;
        $query = NguonTriThuc::published()->with('chunks');
        if ($types !== null) {
            $query->whereIn('loai', $types);
        }
        $query->chunkById(25, function ($batch) use ($profile, $visit, &$sources) {
            $valid = $this->reader->confirmed($batch);
            $sources += $valid->count();
            $ids = $valid->flatMap(fn ($source) => $source->chunks->modelKeys());
            $records = EmbeddingTriThuc::where($profile)->whereIn('doan_tri_thuc_id', $ids)->get()->keyBy('doan_tri_thuc_id');
            foreach ($valid as $source) {
                foreach ($source->chunks as $chunk) {
                    $record = $records->get($chunk->id);
                    $visit($source, $chunk, self::state($record, self::digest($source, $chunk)), $record);
                }
            }
        });

        return $sources;
    }

    /** @return array{NguonTriThuc, DoanTriThuc}|null */
    private function document(int $chunkId, bool $lock = false): ?array
    {
        $id = DoanTriThuc::whereKey($chunkId)->value('nguon_id');
        if ($id === null) {
            return null;
        }
        $query = NguonTriThuc::published()->whereKey($id);
        if ($lock) {
            $query->lockForUpdate()->with(['chunks' => fn ($chunks) => $chunks->sharedLock()]);
        } else {
            $query->with('chunks');
        }
        $source = $this->reader->confirmed($query->get())->first();
        $chunk = $source?->chunks->find($chunkId);

        return $chunk ? [$source, $chunk] : null;
    }

    private static function digest(NguonTriThuc $source, DoanTriThuc $chunk): string
    {
        return hash('sha256', json_encode([
            $source->ma_nguon, $source->phien_ban, $source->dau_noi_dung,
            $chunk->thu_tu, $source->tieu_de, $chunk->noi_dung,
        ], JSON_THROW_ON_ERROR));
    }

    private static function state(?EmbeddingTriThuc $row, string $digest): string
    {
        return match (true) {
            $row === null => 'chua_tao',
            ! hash_equals($row->dau_noi_dung, $digest) => 'can_tao_lai',
            $row->trang_thai === 'dang_xu_ly' => $row->ngay_cap_nhat->gt(now()->subSeconds(self::LEASE_SECONDS))
                ? 'dang_xu_ly' : 'can_tao_lai',
            $row->trang_thai === 'loi' => 'loi',
            $row->trang_thai === 'san_sang' && self::vector($row) !== null => 'san_sang',
            default => 'can_tao_lai',
        };
    }

    private static function vector(EmbeddingTriThuc $row): ?array
    {
        try {
            return EmbeddingVector::validate($row->vec);
        } catch (EmbeddingException) {
            return null;
        }
    }
}
