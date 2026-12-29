<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class AdminInventoryService
{
    public function __construct(private readonly InventoryMovementService $movements) {}

    public function record(string $id, User $admin, array $data): InventoryMovement
    {
        return DB::transaction(function () use ($id, $admin, $data) {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($id);
            $before = $variant->so_luong_ton;
            $delta = $data['so_luong_thay_doi'];
            $after = $before + $delta;
            if ($after < 0 || $after > 2147483647) {
                abort(409, 'Tồn sau biến động phải từ 0 đến 2147483647. Vui lòng kiểm tra lại tồn hiện tại.');
            }

            // Quyền có thể thay đổi trong thời gian chờ khóa SKU.
            $actor = User::query()->sharedLock()->find($admin->getKey());
            abort_unless($actor?->vai_tro === 'admin' && $actor->trang_thai_hoat_dong, 403);

            $variant->so_luong_ton = $after;
            if (! $variant->save()) {
                throw new RuntimeException('Không thể cập nhật tồn kho.');
            }

            // ghiBienDong kiểm tra tồn sau và ghi sổ trong cùng giao dịch.
            $movement = $this->movements->ghiBienDong(
                $variant->getKey(), $data['loai_bien_dong'], $before, $delta, $after,
                maNguoiThucHien: $actor->getKey(), ghiChu: $data['ghi_chu'],
            );

            return $movement->setRelation('variant', $variant->load('product:ma_san_pham,ten_san_pham'))
                ->setRelation('actor', $actor)->setRelation('order', null);
        }, attempts: 3);
    }
}
