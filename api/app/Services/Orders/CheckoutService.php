<?php

namespace App\Services\Orders;

use App\Models\CartItem;
use App\Models\DonHang;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    private const MAX_VND = 99_999_999_999_999;

    public function __construct(
        private readonly OrderInventory $inventory,
        private readonly OrderHistory $history,
    ) {}

    public function quote(User $user, array $input): array
    {
        $request = $this->normalize($input);

        return DB::transaction(function () use ($user, $request) {
            $owner = $this->lockCustomer($user);
            [$snapshot] = $this->readCheckout($owner, $request);
            $id = (string) Str::uuid();
            $expires = now()->addMinutes(config('orders.quote_minutes'));

            DB::table('bao_gia_dat_hang')->insert([
                'ma_bao_gia' => $id,
                'ma_nguoi_dung' => $owner->getKey(),
                'du_lieu' => json_encode(['request' => $request, 'snapshot' => $snapshot], JSON_THROW_ON_ERROR),
                'het_han' => $expires,
            ]);

            return [
                'ma_bao_gia' => $id,
                'het_han' => $expires->toISOString(),
                'nguon' => $request['nguon'],
                'ma_dia_chi' => $request['ma_dia_chi'],
                'dong' => $snapshot['dong'],
                'tam_tinh' => $snapshot['tam_tinh'],
                'phi_van_chuyen' => $snapshot['phi_van_chuyen'],
                'tong_tien' => $snapshot['tong_tien'],
                'don_vi_tien_te' => 'VND',
            ];
        }, attempts: 3);
    }

    /** @return array{DonHang, bool} */
    public function place(User $user, array $input): array
    {
        $request = $this->normalize($input);
        $quoteId = strtolower($input['ma_bao_gia']);
        $key = $input['khoa_yeu_cau_dat_hang'];
        $note = $input['ghi_chu'] ?? null;
        $fingerprint = hash('sha256', json_encode([$request, $quoteId, $note], JSON_THROW_ON_ERROR));

        $place = function () use ($user, $request, $quoteId, $key, $note, $fingerprint) {
            // Cart writes use this same owner lock, including when the cart has not been created.
            $owner = $this->lockCustomer($user);
            if ($existing = $this->replay($owner, $key, $fingerprint)) {
                return [$existing, false];
            }

            $quote = DB::table('bao_gia_dat_hang')->where('ma_nguoi_dung', $owner->getKey())
                ->where('ma_bao_gia', $quoteId)->lockForUpdate()->first();
            if (! $quote || $quote->da_su_dung || Carbon::parse($quote->het_han)->lte(now())) {
                throw new OrderException('BAO_GIA_HET_HAN', 'Vui lòng lấy báo giá mới trước khi đặt hàng.');
            }

            $quoted = json_decode($quote->du_lieu, true, flags: JSON_THROW_ON_ERROR);
            if ($quoted['request'] !== $request) {
                throw new OrderException('BAO_GIA_KHONG_KHOP', 'Thông tin đặt hàng khác với báo giá.');
            }

            [$snapshot, $variants, $cart] = $this->readCheckout($owner, $request);
            if (Carbon::parse($quote->het_han)->lte(now())) {
                throw new OrderException('BAO_GIA_HET_HAN', 'Vui lòng lấy báo giá mới trước khi đặt hàng.');
            }
            if (array_column($snapshot['dong'], 'don_gia_luc_mua') !== array_column($quoted['snapshot']['dong'], 'don_gia_luc_mua')) {
                throw new OrderException('GIA_DA_DOI', 'Giá sản phẩm đã thay đổi. Vui lòng xác nhận báo giá mới.');
            }
            if ($snapshot !== $quoted['snapshot']) {
                throw new OrderException('BAO_GIA_DA_DOI', 'Thông tin giao hàng hoặc giá đã thay đổi. Vui lòng xác nhận báo giá mới.');
            }

            $time = now();
            $order = DonHang::query()->create($snapshot['dia_chi'] + [
                'ma_hien_thi_don_hang' => 'XD-'.$time->format('Ymd').'-'.Str::upper(Str::random(16)),
                'ma_nguoi_dung' => $owner->getKey(),
                'khoa_yeu_cau_dat_hang' => $key,
                'dau_noi_dung_dat_hang' => $fingerprint,
                'tam_tinh' => $snapshot['tam_tinh'],
                'phi_van_chuyen' => $snapshot['phi_van_chuyen'],
                'tong_tien' => $snapshot['tong_tien'],
                'don_vi_tien_te' => 'VND',
                'trang_thai_don_hang' => DonHang::CHO_THANH_TOAN,
                'ghi_chu' => $note,
                'ngay_dat' => $time,
                'han_thanh_toan' => $time->copy()->addMinutes(config('orders.hold_minutes')),
            ]);

            foreach ($snapshot['dong'] as $line) {
                unset($line['ma_chi_tiet_gio_hang']);
                DB::table('chi_tiet_don_hang')->insert(['ma_don_hang' => $order->getKey()] + $line);
                $this->inventory->change($order, $variants[$line['ma_bien_the']], -$line['so_luong'], (int) $owner->getKey());
            }
            $this->history->record($order, null, (int) $owner->getKey());
            if ($cart) {
                $cart->items()->whereIn('ma_chi_tiet_gio_hang', array_column($request['dong'], 'id'))->delete();
                $cart->touch();
            }
            DB::table('bao_gia_dat_hang')->where('ma_bao_gia', $quoteId)->update(['da_su_dung' => $time]);

            return [$order, true];
        };

        try {
            return DB::transaction($place, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->replay($user, $key, $fingerprint) ?? throw $exception;

            return [$existing, false];
        }
    }

    private function replay(User $owner, string $key, string $fingerprint): ?DonHang
    {
        $order = DonHang::query()->where('ma_nguoi_dung', $owner->getKey())
            ->where('khoa_yeu_cau_dat_hang', $key)->first();
        if ($order && $order->dau_noi_dung_dat_hang !== $fingerprint) {
            throw new OrderException('KHOA_TRUNG_NOI_DUNG_KHAC', 'Khóa đặt hàng đã được dùng với nội dung khác.');
        }

        return $order;
    }

    private function normalize(array $input): array
    {
        $id = $input['nguon'] === 'gio_hang' ? 'ma_chi_tiet_gio_hang' : 'ma_bien_the';
        $lines = array_map(fn (array $line) => ['id' => (string) $line[$id], 'so_luong' => (int) $line['so_luong']], $input['dong']);
        usort($lines, fn (array $a, array $b) => strcmp($a['id'], $b['id']));

        return ['nguon' => $input['nguon'], 'ma_dia_chi' => (string) $input['ma_dia_chi'], 'dong' => $lines];
    }

    private function lockCustomer(User $user): User
    {
        $owner = User::query()->lockForUpdate()->findOrFail($user->getKey());
        abort_unless($owner->trang_thai_hoat_dong && $owner->vai_tro === 'user', 403);

        return $owner;
    }

    private function readCheckout(User $owner, array $request): array
    {
        $address = DB::table('dia_chi_nguoi_dung')->where('ma_nguoi_dung', $owner->getKey())
            ->where('ma_dia_chi', $request['ma_dia_chi'])->sharedLock()->first();
        if (! $address) {
            throw new OrderException('KHONG_TIM_THAY', 'Không tìm thấy địa chỉ giao hàng.', 404);
        }

        $cart = null;
        $lines = $request['dong'];
        if ($request['nguon'] === 'gio_hang') {
            $cart = $owner->cart()->lockForUpdate()->first();
            $items = $cart?->items()->whereIn('ma_chi_tiet_gio_hang', array_column($lines, 'id'))
                ->orderBy('ma_chi_tiet_gio_hang')->lockForUpdate()->get()->keyBy('ma_chi_tiet_gio_hang');
            foreach ($lines as &$line) {
                $item = $items?->get($line['id']);
                if (! $item instanceof CartItem) {
                    throw new OrderException('KHONG_TIM_THAY', 'Không tìm thấy dòng giỏ hàng.', 404);
                }
                if (! $item->da_chon || $item->so_luong !== $line['so_luong']) {
                    throw new OrderException('GIO_HANG_DA_DOI', 'Dòng đã chọn hoặc số lượng trong giỏ đã thay đổi.');
                }
                $line['cart_id'] = $line['id'];
                $line['id'] = (string) $item->ma_bien_the;
            }
            unset($line);
        }

        $variants = $this->inventory->variants(array_column($lines, 'id'));
        $snapshotLines = [];
        foreach ($lines as $line) {
            $variant = $variants->get($line['id']);
            $quantity = $line['so_luong'];
            if (! $variant || ! $variant->trang_thai_ban || ! $variant->product?->trang_thai_ban) {
                throw new OrderException('BIEN_THE_NGUNG_BAN', 'Sản phẩm hoặc biến thể không còn bán.');
            }
            if ($quantity > $variant->so_luong_ton) {
                throw new OrderException('HET_HANG', 'Số lượng còn bán không đủ để đặt hàng.');
            }
            $price = $variant->gia_ban;
            if ($price > intdiv(self::MAX_VND, $quantity)) {
                throw new OrderException('TONG_TIEN_KHONG_HOP_LE', 'Số tiền vượt giới hạn của đơn hàng.');
            }
            $snapshotLines[] = [
                'ma_chi_tiet_gio_hang' => $line['cart_id'] ?? null,
                'ma_bien_the' => (string) $variant->getKey(),
                'ma_sku_luc_mua' => $variant->ma_sku,
                'ten_san_pham_luc_mua' => $variant->product->ten_san_pham,
                'thong_tin_bien_the_luc_mua' => implode(' / ', [$variant->mau_sac, $variant->kich_thuoc_khung, $variant->kich_thuoc_banh]),
                'so_luong' => $quantity,
                'don_gia_luc_mua' => $price,
                'thanh_tien' => $price * $quantity,
            ];
        }

        $subtotal = array_sum(array_column($snapshotLines, 'thanh_tien'));
        $shipping = (int) config('orders.shipping_fee');
        $total = $subtotal + $shipping;
        if ($shipping < 0 || $total <= 0 || $total > self::MAX_VND) {
            throw new OrderException('TONG_TIEN_KHONG_HOP_LE', 'Tổng tiền đơn hàng không hợp lệ.');
        }

        return [[
            'dia_chi' => [
                'ten_nguoi_nhan' => $address->ten_nguoi_nhan,
                'so_dien_thoai_nhan' => $address->so_dien_thoai_nhan,
                'dia_chi_giao_hang' => implode(', ', array_filter([
                    $address->dia_chi_chi_tiet, $address->phuong_xa, $address->quan_huyen, $address->tinh_thanh,
                ], fn ($part) => $part !== null && $part !== '')),
            ],
            'dong' => $snapshotLines,
            'tam_tinh' => $subtotal,
            'phi_van_chuyen' => $shipping,
            'tong_tien' => $total,
        ], $variants, $cart];
    }
}
