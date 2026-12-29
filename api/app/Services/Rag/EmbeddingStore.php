<?php

namespace App\Services\Rag;

use App\Contracts\EmbeddingProvider;
use App\Models\DoanTriThuc;
use App\Models\EmbeddingTriThuc;
use App\Models\NguonTriThuc;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Chỉ mục phụ của các đoạn đã công bố. Không lưu câu hỏi, khóa, phản hồi thô hoặc nội dung chat. */
final class EmbeddingStore
{
    private const LEASE_SECONDS = 120;

    public function __construct(
        private readonly KnowledgeReader $reader,
        private readonly EmbeddingProvider $provider,
    ) {}

    /**
     * Chỉ gọi từ tiến trình lập chỉ mục khi chủ động bật dịch vụ.
     * Trả false nếu đoạn không còn công khai, đã có vector hoặc do lượt khác xử lý.
     */
    public function index(int $chunkId): bool
    {
        if (! config('rag.enabled')) {
            throw new EmbeddingException('RAG đang tắt.');
        }
        $profile = $this->provider->profile();
        $token = (string) Str::uuid();
        $claim = DB::transaction(function () use ($chunkId, $profile, $token) {
            $current = $this->document($chunkId, lock: true);
            if ($current === null) {
                return null;
            }
            [$source, $chunk] = $current;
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

            return DB::transaction(function () use ($chunkId, $owner, $digest, $vector, $profile) {
                $current = $this->document($chunkId, lock: true);
                $row = EmbeddingTriThuc::where($owner)->lockForUpdate()->first();
                if (! $row) {
                    return false;
                }
                // Một lượt chậm không được ghi đè kết quả mới hoặc làm sống lại tài liệu đã thu hồi.
                if (! $current || ! hash_equals($digest, self::digest(...$current))
                    || ! hash_equals($digest, $row->dau_noi_dung) || $profile != $this->provider->profile()
                    || ! $current[0]->withinEvidenceWindow(now('UTC'))) {
                    $row->delete();

                    return false;
                }

                return $row->forceFill(['trang_thai' => 'san_sang', 'ma_luot' => null, 'vec' => $vector])->save();
            }, 3);
        } catch (Throwable $exception) {
            EmbeddingTriThuc::where($owner)->update(['trang_thai' => 'loi', 'ma_luot' => null, 'vec' => null]);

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

    /** Kiểm kê chỉ đọc theo cấu hình hiện tại. Không gọi API kể cả khi RAG_ENABLED=true. */
    public function status(): array
    {
        $profile = $this->provider->profile()->attributes();
        $counts = array_fill_keys(['chua_tao', 'dang_xu_ly', 'san_sang', 'loi', 'can_tao_lai'], 0);
        $sources = 0;
        NguonTriThuc::published()->with('chunks')->chunkById(25, function ($batch) use ($profile, &$counts, &$sources) {
            $valid = $this->reader->confirmed($batch);
            $sources += $valid->count();
            $ids = $valid->flatMap(fn ($source) => $source->chunks->modelKeys());
            $records = EmbeddingTriThuc::where($profile)->whereIn('doan_tri_thuc_id', $ids)->get()->keyBy('doan_tri_thuc_id');
            foreach ($valid as $source) {
                foreach ($source->chunks as $chunk) {
                    $state = self::state($records->get($chunk->id), self::digest($source, $chunk));
                    $counts[$state]++;
                }
            }
        });

        return $profile + ['nguon_hop_le' => $sources, 'doan_hop_le' => array_sum($counts)] + $counts;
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
