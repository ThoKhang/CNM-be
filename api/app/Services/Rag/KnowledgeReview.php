<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class KnowledgeReview
{
    public function __construct(private readonly SourceLibrary $library) {}

    /** Không dùng lại một ID đã thu hồi, không duyệt nhầm phiên bản đã thay đổi. */
    public function decide(User $actor, string $id, string $digest, bool $publish): NguonTriThuc
    {
        return DB::transaction(function () use ($actor, $id, $digest, $publish) {
            $admin = User::whereKey($actor->getKey())->where('vai_tro', 'admin')
                ->where('trang_thai_hoat_dong', true)->sharedLock()->first();
            abort_unless($admin, 403);
            $code = NguonTriThuc::findOrFail($id)->ma_nguon;
            $versions = NguonTriThuc::where('ma_nguon', $code)->orderByDesc('phien_ban')
                ->lockForUpdate()->get();
            $source = $versions->find($id);
            abort_unless($source && hash_equals($source->dau_noi_dung, $digest), 409, 'Hãy đọc lại phiên bản trước khi xác nhận.');

            if (! $publish) {
                abort_unless($source->dang_dung, 409, 'Bản này chưa được công bố hoặc đã ngừng dùng.');
                $source->forceFill(['dang_dung' => false, 'cong_khai' => false])->save();

                return $source;
            }

            abort_if(! $versions->first()->is($source) || $source->ngay_duyet || $source->het_hieu_luc?->lte(now()),
                409, 'Chỉ duyệt bản nháp mới nhất còn hiệu lực.');
            try {
                $matches = $this->library->get($code)->matches($source);
            } catch (InvalidArgumentException) {
                $matches = false;
            }
            abort_unless($matches, 409, 'Nguồn đã đổi hoặc chỉ mục thiếu. Kiểm tra và nạp lại.');
            abort_if($source->needsChartReference(), 409, 'Bảng cỡ cần tài liệu hãng đã đối chiếu đúng mẫu.');

            NguonTriThuc::where('ma_nguon', $code)->where('dang_dung', true)
                ->update(['dang_dung' => false, 'cong_khai' => false]);
            $source->forceFill([
                'ngay_duyet' => now('UTC'), 'nguoi_duyet' => $admin->getKey(),
                'cong_khai' => true, 'dang_dung' => true,
            ])->save();

            return $source;
        }, 3);
    }
}
