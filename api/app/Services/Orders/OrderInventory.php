<?php

namespace App\Services\Orders;

use App\Models\DonHang;
use App\Models\ProductVariant;
use App\Services\Inventory\InventoryMovementService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderInventory
{
    public function __construct(private readonly InventoryMovementService $movements) {}

    /** @return Collection<int|string, ProductVariant> */
    public function variants(array $ids): Collection
    {
        return ProductVariant::query()
            ->whereIn('ma_bien_the', $ids)
            ->orderBy('ma_bien_the')
            ->with(['product' => fn ($query) => $query->sharedLock()])
            ->lockForUpdate()
            ->get()
            ->keyBy('ma_bien_the');
    }

    public function release(DonHang $order, ?int $actor): void
    {
        $holds = DB::table('lich_su_ton_kho')
            ->where('ma_don_hang', $order->getKey())
            ->where('loai_bien_dong', InventoryMovementService::GIU)
            ->orderBy('ma_bien_the')
            ->get();

        $variants = $this->variants($holds->pluck('ma_bien_the')->all());
        foreach ($holds as $hold) {
            $this->change($order, $variants[$hold->ma_bien_the], -$hold->so_luong_thay_doi, $actor);
        }
    }

    public function change(DonHang $order, ProductVariant $variant, int $delta, ?int $actor): void
    {
        $before = $variant->so_luong_ton;
        $after = $before + $delta;
        if ($after < 0 || $after > 2_147_483_647) {
            throw new OrderException('TON_KHO_KHONG_HOP_LE', 'Tồn kho không thể cập nhật cho đơn này.');
        }

        $variant->so_luong_ton = $after;
        $variant->save();
        $this->movements->ghiBienDong(
            $variant->getKey(),
            $delta < 0 ? InventoryMovementService::GIU : InventoryMovementService::TRA,
            $before,
            $delta,
            $after,
            $order->getKey(),
            $actor,
        );
    }
}
