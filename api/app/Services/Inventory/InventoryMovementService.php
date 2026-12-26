<?php

namespace App\Services\Inventory;

use App\Models\DonHang;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

final class InventoryMovementService
{
    public const NHAP = 'nhap_hang';

    public const DIEU_CHINH = 'dieu_chinh';

    public const GIU = 'giu_hang';

    public const TRA = 'tra_hang';

    /**
     * Bên gọi khóa và cập nhật tồn trước. Dùng mixed để PHP không ép float/bool thành int.
     *
     * @param  int|string  $maBienThe
     * @param  int  $soLuongTruoc
     * @param  int  $soLuongThayDoi
     * @param  int  $soLuongSau
     * @param  int|string|null  $maDonHang
     * @param  int|string|null  $maNguoiThucHien
     */
    public function ghiBienDong(
        mixed $maBienThe,
        string $loaiBienDong,
        mixed $soLuongTruoc,
        mixed $soLuongThayDoi,
        mixed $soLuongSau,
        mixed $maDonHang = null,
        mixed $maNguoiThucHien = null,
        ?string $ghiChu = null,
    ): InventoryMovement {
        if (DB::transactionLevel() < 1 || ! DB::connection()->getPdo()->inTransaction()) {
            throw new LogicException('Phải gọi ghiBienDong trong transaction của bên cập nhật tồn.');
        }

        $sku = $this->id($maBienThe);
        $order = $maDonHang === null ? null : $this->id($maDonHang);
        $actor = $maNguoiThucHien === null ? null : $this->id($maNguoiThucHien);
        foreach ([$soLuongTruoc, $soLuongThayDoi, $soLuongSau] as $quantity) {
            if (! is_int($quantity) || $quantity < -2147483648 || $quantity > 2147483647) {
                throw new InvalidArgumentException('Số lượng phải là số nguyên trong phạm vi INT MySQL.');
            }
        }
        if ($soLuongTruoc < 0 || $soLuongSau < 0) {
            throw new InvalidArgumentException('Tồn kho không được âm.');
        }
        if ($soLuongThayDoi === 0 || $soLuongTruoc + $soLuongThayDoi !== $soLuongSau) {
            throw new InvalidArgumentException('Thay đổi phải khác 0 và tồn sau phải bằng tồn trước cộng thay đổi.');
        }

        $validSign = match ($loaiBienDong) {
            self::NHAP, self::TRA => $soLuongThayDoi > 0,
            self::GIU => $soLuongThayDoi < 0,
            self::DIEU_CHINH => true,
            default => throw new InvalidArgumentException('Loại biến động không hợp lệ.'),
        };
        if (! $validSign) {
            throw new InvalidArgumentException('Sai dấu số lượng thay đổi.');
        }
        if ($ghiChu !== null && (strlen($ghiChu) > 65535 || ! mb_check_encoding($ghiChu, 'UTF-8'))) {
            throw new InvalidArgumentException('Ghi chú phải là UTF-8 và không quá 65535 byte.');
        }
        if ($loaiBienDong === self::DIEU_CHINH && ! preg_match('/\S/u', $ghiChu ?? '')) {
            throw new InvalidArgumentException('Điều chỉnh tồn cần lý do.');
        }

        $byOrder = in_array($loaiBienDong, [self::GIU, self::TRA], true);
        if ($byOrder !== ($order !== null)) {
            throw new InvalidArgumentException($byOrder ? 'Giữ/trả hàng cần mã đơn.' : 'Nhập/điều chỉnh không được có mã đơn.');
        }
        if ($order !== null && ! DonHang::query()->sharedLock()->find($order)) {
            throw new InvalidArgumentException('Đơn hàng không tồn tại.');
        }
        $user = $actor === null ? null : User::query()->sharedLock()->find($actor);
        if ($actor !== null && ! $user) {
            throw new InvalidArgumentException('Người thực hiện không tồn tại.');
        }
        if (! $byOrder && ($user?->vai_tro !== 'admin' || ! $user->trang_thai_hoat_dong)) {
            throw new InvalidArgumentException('Nhập/điều chỉnh cần quản trị viên đang hoạt động.');
        }

        // Đọc hiện tại dưới khóa, kể cả khi transaction đã có snapshot cũ.
        $variant = ProductVariant::query()->lockForUpdate()->find($sku);
        if (! $variant) {
            throw new InvalidArgumentException('Biến thể không tồn tại.');
        }
        if ($variant->so_luong_ton !== $soLuongSau) {
            throw new DomainException('Tồn sau không khớp tồn thực tế của SKU.');
        }

        $key = ['ma_don_hang' => $order, 'ma_bien_the' => $sku, 'loai_bien_dong' => $loaiBienDong];
        $data = [
            'ma_nguoi_thuc_hien' => $actor,
            'so_luong_truoc' => $soLuongTruoc,
            'so_luong_thay_doi' => $soLuongThayDoi,
            'so_luong_sau' => $soLuongSau,
            'ghi_chu' => $ghiChu,
        ];

        $movement = new InventoryMovement($key + $data);
        try {
            if (! $movement->save()) {
                throw new RuntimeException('Không thể lưu lịch sử tồn kho.');
            }

            return $movement;
        } catch (UniqueConstraintViolationException $e) {
            if (! $byOrder || ($e->errorInfo[1] ?? null) !== 1062
                || ! preg_match("/'(?:lich_su_ton_kho\.)?uq_lich_su_ton_kho_cap_1'$/D", $e->errorInfo[2] ?? '')) {
                throw $e;
            }

            $existing = InventoryMovement::query()->where($key)->lockForUpdate()->first() ?? throw $e;
            foreach ($data as $field => $value) {
                if ($value !== $existing->$field) {
                    throw new DomainException('Biến động của đơn và SKU đã ghi với nội dung khác.');
                }
            }

            return $existing;
        }
    }

    private function id(mixed $value): string
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^[1-9][0-9]{0,19}$/D', (string) $value)
            || (strlen((string) $value) === 20 && strcmp((string) $value, '18446744073709551615') > 0)) {
            throw new InvalidArgumentException('Mã phải là số nguyên dương trong phạm vi BIGINT UNSIGNED.');
        }

        return (string) $value;
    }
}
