<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductCatalog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class KnowledgeReview
{
    public function __construct(private readonly SourceLibrary $library) {}

    /** Một sai lệch hủy toàn bộ đợt. Khóa theo cùng thứ tự cho các đợt giao nhau. */
    public function release(User $actor, array $entries): array
    {
        usort($entries, fn ($a, $b) => strcmp($a['ma_nguon'], $b['ma_nguon']));

        return DB::transaction(function () use ($actor, $entries) {
            $published = [];
            foreach ($entries as $entry) {
                $published[] = $this->decide($actor, $entry['id'], $entry['dau_noi_dung'], true, $entry);
            }
            $now = now('UTC');
            foreach ($published as $source) {
                abort_unless($source->withinEvidenceWindow($now), 409, 'Nguồn đã hết hạn trong đợt duyệt.');
            }

            return $published;
        }, 3);
    }

    /** Không dùng lại một ID đã thu hồi, không duyệt nhầm phiên bản đã thay đổi. */
    public function decide(User $actor, string $id, string $digest, bool $publish, ?array $expected = null): NguonTriThuc
    {
        return DB::transaction(function () use ($actor, $id, $digest, $publish, $expected) {
            $admin = User::whereKey($actor->getKey())->where('vai_tro', 'admin')
                ->where('trang_thai_hoat_dong', true)->sharedLock()->first();
            abort_unless($admin, 403);
            $target = NguonTriThuc::whereKey($id)->lockForUpdate()->firstOrFail();
            $code = $target->ma_nguon;
            if ($publish && $target->ma_san_pham !== null) {
                // Hai mã khác nhau sau khi đổi slug vẫn thuộc cùng mẫu. Tuần tự hóa việc duyệt theo mẫu.
                Product::whereKey($target->ma_san_pham)->lockForUpdate()->firstOrFail();
            }
            $versions = NguonTriThuc::where('ma_nguon', $code)->orderByDesc('phien_ban')
                ->lockForUpdate()->get();
            $source = $versions->find($id);
            abort_unless($source && hash_equals($source->dau_noi_dung, $digest), 409, 'Hãy đọc lại phiên bản trước khi xác nhận.');

            if (! $publish) {
                abort_unless($source->dang_dung, 409, 'Bản này chưa được công bố hoặc đã ngừng dùng.');
                $source->forceFill(['dang_dung' => false, 'cong_khai' => false])->save();

                return $source;
            }

            abort_if(! $versions->first()->is($source) || $source->ngay_duyet || $source->nguoi_duyet !== null
                || $source->dang_dung || $source->cong_khai || $source->het_hieu_luc?->lte(now()),
                409, 'Chỉ duyệt bản nháp mới nhất còn hiệu lực.');
            try {
                $document = $this->library->get($code);
                $source->setRelation('chunks', $source->chunks()->sharedLock()->get());
                $matches = $document->matches($source);
            } catch (InvalidArgumentException) {
                $matches = false;
            }
            abort_unless($matches, 409, 'Nguồn đã đổi hoặc chỉ mục thiếu. Kiểm tra và nạp lại.');
            abort_if($source->needsChartReference(), 409, 'Bảng cỡ cần tài liệu hãng đã đối chiếu đúng mẫu.');
            // Chỉ đọc phiếu khi công bố. Tệp bị hỏng không được ngăn quản trị viên thu hồi.
            try {
                $note = app(KnowledgeChecklist::class)->assessCatalog($document, app(ProductCatalog::class));
            } catch (InvalidArgumentException) {
                abort(409, 'Không thể đọc phiếu rà soát.');
            }
            abort_unless($note['ket_luan'] === 'de_nghi_duyet', 409, "$code chưa đủ căn cứ duyệt. Kiểm tra rag:audit --review.");
            if ($expected !== null) {
                abort_unless($code === $expected['ma_nguon'] && $source->phien_ban === $expected['phien_ban']
                    && hash_equals($note['dau_ra_soat'], $expected['dau_ra_soat']),
                    409, 'Mã, phiên bản hoặc dấu rà soát không khớp với danh sách đã xem.');
            }

            NguonTriThuc::where('dang_dung', true)->where(function ($query) use ($code, $source) {
                $query->where('ma_nguon', $code);
                if ($source->ma_san_pham !== null) {
                    $query->orWhere(fn ($same) => $same->where('ma_san_pham', $source->ma_san_pham)
                        ->where('loai', $source->loai));
                }
            })->update(['dang_dung' => false, 'cong_khai' => false]);
            // Khóa hoặc kiểm tra các đoạn có thể kéo dài qua thời điểm hết hạn.
            // Ném lỗi ngay trong giao dịch để hoàn tác cả việc tắt phiên bản trước.
            $approvedAt = now('UTC');
            abort_unless($source->withinEvidenceWindow($approvedAt), 409, 'Nguồn đã hết hạn trong lúc duyệt.');
            $source->forceFill([
                'ngay_duyet' => $approvedAt, 'nguoi_duyet' => $admin->getKey(),
                'cong_khai' => true, 'dang_dung' => true,
            ])->save();

            return $source;
        }, 3);
    }
}
