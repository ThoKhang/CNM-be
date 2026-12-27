<?php

namespace App\Services\Orders;

use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\User;
use App\Services\ThanhToan\DoiSoatService;
use App\Services\ThanhToan\HoanTienService;
use App\Services\ThanhToan\LoiThanhToan;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Support\Facades\DB;

class OrderLifecycle
{
    private const NEXT = [
        DonHang::CHO_XAC_NHAN => DonHang::DA_XAC_NHAN,
        DonHang::DA_XAC_NHAN => DonHang::DANG_GIAO,
        DonHang::DANG_GIAO => DonHang::DA_GIAO,
    ];

    public function __construct(
        private readonly OrderInventory $inventory,
        private readonly OrderHistory $history,
        private readonly DoiSoatService $reconciliation,
        private readonly HoanTienService $refunds,
    ) {}

    public function transition(DonHang $order, User $actor, string $to): DonHang
    {
        return DB::transaction(function () use ($order, $actor, $to) {
            $locked = $this->lock($order);
            $from = $locked->trang_thai_don_hang;
            if ($from === $to) {
                return $locked;
            }
            if ((self::NEXT[$from] ?? null) !== $to) {
                throw $this->invalidState();
            }

            $locked->trang_thai_don_hang = $to;
            if ($to === DonHang::DA_XAC_NHAN) {
                $locked->ngay_xac_nhan = now();
            }
            if ($to === DonHang::DANG_GIAO) {
                $locked->ngay_giao_hang = now();
            }
            $locked->save();
            $this->history->record($locked, $from, (int) $actor->getKey());

            return $locked;
        }, attempts: 3);
    }

    public function cancel(DonHang $order, ?User $actor, string $reason, bool $goodsReturned = false): DonHang
    {
        if ($order->trang_thai_don_hang === DonHang::DA_HUY) {
            return $order;
        }
        $this->assertCanCancel($order, $actor, $goodsReturned);

        // Stripe may make a network call. The order and payment rows are checked again under lock below.
        if ($order->thanhToan()->whereIn('trang_thai_thanh_toan', ThanhToan::DANG_MO)->exists()) {
            try {
                $this->reconciliation->doiSoatTruocHuy((int) $order->getKey());
            } catch (LoiThanhToan|LoiKetNoiStripe|LoiYeuCauStripe) {
                throw new OrderException('THANH_TOAN_CHUA_RO', 'Chưa đối soát xong thanh toán. Vui lòng thử lại.');
            }
        }

        return DB::transaction(function () use ($order, $actor, $reason, $goodsReturned) {
            $locked = $this->lock($order);
            $from = $locked->trang_thai_don_hang;
            if ($from === DonHang::DA_HUY) {
                return $locked;
            }
            $this->assertCanCancel($locked, $actor, $goodsReturned);

            $payments = $locked->thanhToan()->lockForUpdate()->get();
            if ($payments->contains(fn (ThanhToan $payment) => $payment->dangMo()
                || in_array($payment->trang_thai_doi_soat, ['chua_ro', 'lech'], true))) {
                throw new OrderException('THANH_TOAN_CHUA_RO', 'Chưa đối soát xong thanh toán. Vui lòng thử lại.');
            }
            $paid = $payments->first(fn (ThanhToan $payment) => $payment->la_giao_dich_chot
                && $payment->trang_thai_thanh_toan === ThanhToan::DA_THANH_TOAN);
            if ($paid) {
                $this->requestRefund($locked, $paid, $actor, $reason);
            } elseif ($payments->contains('trang_thai_thanh_toan', ThanhToan::DA_THANH_TOAN)) {
                throw new OrderException('THANH_TOAN_CHUA_RO', 'Có khoản thu chưa chốt cần đối soát trước khi hủy.');
            }

            $actorId = $actor ? (int) $actor->getKey() : null;
            $this->inventory->release($locked, $actorId);
            $locked->trang_thai_don_hang = DonHang::DA_HUY;
            $locked->ngay_huy = now();
            $locked->ly_do_huy = $reason;
            $locked->save();
            $this->history->record($locked, $from, $actorId, $reason);

            return $locked;
        }, attempts: 3);
    }

    private function requestRefund(DonHang $order, ThanhToan $payment, ?User $actor, string $reason): void
    {
        try {
            $this->refunds->deNghiHoan(
                (int) $payment->getKey(),
                'huy-don-'.$order->getKey(),
                $reason,
                'huy_don',
                $actor ? (int) $actor->getKey() : null,
                guiNgay: false,
            );
        } catch (LoiThanhToan $exception) {
            if ($exception->ma !== 'DA_CO_YEU_CAU_HOAN') {
                throw new OrderException('THANH_TOAN_CHUA_RO', 'Chưa ghi được yêu cầu hoàn tiền cho đơn.');
            }
        }
    }

    private function lock(DonHang $order): DonHang
    {
        return DonHang::query()->lockForUpdate()->findOrFail($order->getKey());
    }

    private function assertCanCancel(DonHang $order, ?User $actor, bool $goodsReturned): void
    {
        $status = $order->trang_thai_don_hang;
        $allowed = $actor === null
            ? $status === DonHang::CHO_THANH_TOAN && $order->han_thanh_toan->lte(now())
            : in_array($status, [DonHang::CHO_THANH_TOAN, DonHang::CHO_XAC_NHAN], true)
                || ($actor->vai_tro === 'admin' && ($status === DonHang::DA_XAC_NHAN
                    || ($status === DonHang::DANG_GIAO && $goodsReturned)));
        if (! $allowed) {
            throw $this->invalidState();
        }
    }

    private function invalidState(): OrderException
    {
        return new OrderException('SAI_TRANG_THAI', 'Không thể thực hiện thao tác ở trạng thái hiện tại.');
    }
}
