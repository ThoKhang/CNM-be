<?php

namespace App\Services\ThanhToan;

use App\Models\DonHang;
use App\Models\ProductVariant;
use App\Models\ThanhToan;
use App\Models\User;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * POST /orders/{ma}/checkout-session (BE-DQ-2).
 *
 * 1. Trong transaction: khóa đơn, kiểm chủ đơn, trạng thái, hạn; tìm lần thử theo khóa của FE;
 *    tái sử dụng lần đang mở hoặc đặt chỗ một lần mới (chưa có mã phiên). Commit.
 * 2. Ngoài transaction: gọi Stripe với khóa chống lặp ổn định theo ma_thanh_toan và tham số
 *    đã lưu, nên gửi lại sau mất mạng nhận đúng phiên cũ thay vì tạo phiên thứ hai.
 */
class PhienThanhToanService
{
    /** Stripe giữ khóa chống lặp ít nhất 24 giờ. Trừ một giờ dự phòng. */
    private const GIO_GIU_KHOA_CHONG_LAP = 23;

    public function __construct(
        private readonly CongStripe $stripe,
        private readonly XuLyKetQuaThanhToan $ketQua,
    ) {}

    /** @return array{0: int, 1: ThanhToan} mã HTTP và lần thanh toán */
    public function taoHoacDungLai(int $maNguoiDung, string $maHienThi, string $khoa, bool $daDoiSoat = false): array
    {
        [$tt, $tinhHuong] = $this->datCho($maNguoiDung, $maHienThi, $khoa);

        if ($tinhHuong === 'can_doi_soat' && ! $daDoiSoat) {
            // Phiên cũ đã quá hạn theo đồng hồ của BE: hỏi Stripe trước khi mở lần mới.
            try {
                $this->ketQua->apDungPhien($this->stripe->layPhien($tt->ma_phien_stripe));
            } catch (LoiKetNoiStripe|LoiYeuCauStripe) {
                // Bị từ chối tra cứu cũng chưa cho biết phiên cũ đã thu tiền hay chưa: không mở lần mới.
                return [202, $tt->refresh()];
            }

            return $this->taoHoacDungLai($maNguoiDung, $maHienThi, $khoa, true);
        }

        if ($tinhHuong === 'can_doi_soat') {
            return [202, $tt];
        }

        if ($tt->ma_phien_stripe === null && $tt->trang_thai_thanh_toan === ThanhToan::CHUA_THANH_TOAN) {
            return $this->goiStripe($tt, $tinhHuong === 'moi' ? 201 : 200);
        }

        return [$tt->trang_thai_thanh_toan === ThanhToan::DANG_XU_LY ? 202 : 200, $tt];
    }

    /** @return array{0: ThanhToan, 1: string} */
    private function datCho(int $maNguoiDung, string $maHienThi, string $khoa): array
    {
        try {
            return DB::transaction(fn () => $this->datChoTrongGiaoDich($maNguoiDung, $maHienThi, $khoa), attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Hai yêu cầu cùng lúc: yêu cầu kia đã đặt chỗ trước. Đọc lại theo đúng quy tắc.
            return DB::transaction(fn () => $this->datChoTrongGiaoDich($maNguoiDung, $maHienThi, $khoa), attempts: 3);
        }
    }

    private function datChoTrongGiaoDich(int $maNguoiDung, string $maHienThi, string $khoa): array
    {
        $don = DonHang::query()
            ->where('ma_hien_thi_don_hang', $maHienThi)
            ->where('ma_nguoi_dung', $maNguoiDung)
            ->lockForUpdate()
            ->first();
        if (! $don) {
            throw new LoiThanhToan(404, 'KHONG_TIM_THAY', 'Không tìm thấy đơn hàng.');
        }

        // Khóa dòng đơn ở trên đã tuần tự hóa mọi thay đổi lần thu của đơn. Không FOR UPDATE ở đây: khi chưa có dòng nào,
        // InnoDB khóa cả khoảng trống và hai khách mở phiên cùng lúc sẽ khóa chéo nhau. UNIQUE chặn khóa trùng.
        $theoKhoa = ThanhToan::query()->where('khoa_yeu_cau', $khoa)->first();
        if ($theoKhoa) {
            if ((int) $theoKhoa->ma_don_hang !== (int) $don->ma_don_hang) {
                throw new LoiThanhToan(409, 'KHOA_TRUNG_NOI_DUNG_KHAC', 'Khóa yêu cầu đã dùng cho đơn khác.');
            }

            return [$theoKhoa, $this->tinhHuongCuaLanMo($theoKhoa) ?? 'theo_khoa'];
        }

        if ($don->trang_thai_don_hang !== DonHang::CHO_THANH_TOAN) {
            throw new LoiThanhToan(409, 'SAI_TRANG_THAI', 'Đơn không còn chờ thanh toán.', [
                'trang_thai_don_hang' => $don->trang_thai_don_hang,
            ]);
        }

        $dangMo = ThanhToan::query()
            ->where('ma_don_hang', $don->ma_don_hang)
            ->whereIn('trang_thai_thanh_toan', ThanhToan::DANG_MO)
            ->first();
        if ($dangMo) {
            return [$dangMo, $this->tinhHuongCuaLanMo($dangMo)];
        }

        if ($don->han_thanh_toan->lte(now())) {
            throw new LoiThanhToan(409, 'DON_HET_HAN', 'Đơn đã quá hạn thanh toán.');
        }

        $hetHanPhien = $this->hanPhien($don->han_thanh_toan);
        if ($hetHanPhien === null) {
            throw new LoiThanhToan(409, 'HAN_QUA_GAN', 'Thời gian giữ hàng còn quá ngắn để mở phiên Stripe mới. Hãy hủy đơn và đặt lại.');
        }

        // Chưa gửi yêu cầu nào. Đừng tạo lần thu khiến hủy đơn phải chờ đối soát.
        if (! $this->stripe->daCauHinh()) {
            throw new LoiThanhToan(503, 'STRIPE_CHUA_SAN_SANG', 'Thanh toán qua Stripe tạm thời chưa sẵn sàng. Vui lòng thử lại sau.');
        }

        $tt = ThanhToan::query()->create([
            'ma_don_hang' => $don->ma_don_hang,
            'so_tien' => $don->tong_tien,
            'don_vi_tien_te' => 'VND',
            'trang_thai_thanh_toan' => ThanhToan::CHUA_THANH_TOAN,
            'khoa_yeu_cau' => $khoa,
            'het_han_phien' => $hetHanPhien,
        ]);

        return [$tt->refresh(), 'moi'];
    }

    private function tinhHuongCuaLanMo(ThanhToan $tt): ?string
    {
        if (! $tt->dangMo()) {
            return null;
        }
        if ($tt->trang_thai_thanh_toan === ThanhToan::DANG_XU_LY) {
            return 'dang_xu_ly'; // Thanh toán bất đồng bộ đang chờ: không mở phiên thứ hai.
        }
        if ($tt->ma_phien_stripe === null) {
            return 'tao_lai'; // Lần trước mất phản hồi: gửi lại cùng khóa chống lặp.
        }
        if ($tt->het_han_phien && $tt->het_han_phien->gt(now()->addMinute())) {
            return 'dung_lai';
        }

        return 'can_doi_soat';
    }

    /** expires_at theo hạn đơn trừ lệch đồng hồ, nằm trong khoảng Stripe cho phép. */
    private function hanPhien(Carbon $hanDon): ?Carbon
    {
        $cfg = config('services.stripe');
        $bayGio = now()->startOfSecond();
        $han = $hanDon->copy()->subSeconds($cfg['lech_dong_ho_giay']);
        $toiDa = $bayGio->copy()->addMinutes($cfg['phien_toi_da_phut']);
        if ($han->gt($toiDa)) {
            $han = $toiDa;
        }

        $toiThieu = $bayGio->copy()->addMinutes($cfg['phien_toi_thieu_phut'])->addSeconds($cfg['lech_dong_ho_giay']);

        return $han->lt($toiThieu) ? null : $han;
    }

    /** @return array{0: int, 1: ThanhToan} */
    public function goiStripe(ThanhToan $tt, int $maThanhCong = 201): array
    {
        $don = DonHang::query()->findOrFail($tt->ma_don_hang);

        try {
            $phien = $this->stripe->taoPhien($this->thamSoPhien($tt, $don), 'phien-thanh-toan-'.$tt->ma_thanh_toan);
        } catch (LoiKetNoiStripe $e) {
            return $this->choDoiSoat($tt, 'Chưa nhận phản hồi Stripe, sẽ đối soát lại.');
        } catch (LoiYeuCauStripe $e) {
            // Lần gửi trước có thể đã tạo phiên còn trả tiền được. Lời từ chối này không nói gì về lần đó.
            if ($e->loai === LoiYeuCauStripe::TRUNG_KHOA || ($e->loai === LoiYeuCauStripe::XAC_THUC && $maThanhCong !== 201)) {
                return $this->choDoiSoat($tt, 'Stripe từ chối tra lại phiên đã gửi, cần đối soát.');
            }

            $capNhat = ['trang_thai_thanh_toan' => ThanhToan::THAT_BAI, 'thong_bao_loi' => mb_substr('Stripe từ chối tạo phiên: '.$e->getMessage(), 0, 1000)];
            if ($tt->ngay_tao?->gt(now()->subHours(self::GIO_GIU_KHOA_CHONG_LAP))) {
                // Stripe còn nhớ khóa chống lặp mà vẫn từ chối: chưa từng có phiên, không giữ dấu chua_ro chặn hủy đơn.
                $capNhat['trang_thai_doi_soat'] = DB::raw("CASE WHEN trang_thai_doi_soat = 'chua_ro' THEN 'khop' ELSE trang_thai_doi_soat END");
            }
            ThanhToan::query()->whereKey($tt->ma_thanh_toan)
                ->where('trang_thai_thanh_toan', ThanhToan::CHUA_THANH_TOAN)
                ->whereNull('ma_phien_stripe')
                ->update($capNhat);

            // Yêu cầu song song của cùng lần thu đã lưu được phiên: dùng phiên đó, không đánh hỏng lần thu.
            if ($tt->refresh()->ma_phien_stripe !== null) {
                return [200, $tt];
            }

            throw new LoiThanhToan(502, 'STRIPE_TU_CHOI', 'Stripe không tạo được phiên thanh toán. Vui lòng thử lại sau.');
        }

        DB::transaction(function () use ($tt, $phien) {
            $dong = ThanhToan::query()->whereKey($tt->ma_thanh_toan)->lockForUpdate()->firstOrFail();
            if ($dong->ma_phien_stripe === null) {
                $dong->ma_phien_stripe = $phien['id'];
            }
            $dong->duong_dan_thanh_toan = $phien['url'] ?? $dong->duong_dan_thanh_toan;
            if (is_int($phien['expires_at'] ?? null)) {
                $dong->het_han_phien = Carbon::createFromTimestamp($phien['expires_at']);
            }
            $dong->thong_bao_loi = null;
            $dong->save();
        });

        // Phiên trả về có thể đã đóng (ví dụ gửi lại sau khi khách đã trả): áp trạng thái ngay.
        if (($phien['status'] ?? 'open') !== 'open') {
            $this->ketQua->apDungPhien($phien);
        }

        return [$maThanhCong, $tt->refresh()];
    }

    /**
     * Chưa biết Stripe đã tạo phiên hay chưa: giữ lần thu đang mở để đối soát bằng cùng khóa chống lặp.
     *
     * @return array{0: int, 1: ThanhToan}
     */
    private function choDoiSoat(ThanhToan $tt, string $ghiChu): array
    {
        ThanhToan::query()->whereKey($tt->ma_thanh_toan)->whereNull('ma_phien_stripe')->update(['thong_bao_loi' => $ghiChu]);

        // Yêu cầu song song của cùng lần thu có thể đã lưu được phiên.
        return [$tt->refresh()->ma_phien_stripe !== null && $tt->trang_thai_thanh_toan !== ThanhToan::DANG_XU_LY ? 200 : 202, $tt];
    }

    private function thamSoPhien(ThanhToan $tt, DonHang $don): array
    {
        $frontend = rtrim((string) config('services.stripe.frontend_url'), '/');
        $ma = rawurlencode($don->ma_hien_thi_don_hang);
        $metadata = [
            'ma_don_hang' => (string) $don->ma_don_hang,
            'ma_thanh_toan' => (string) $tt->ma_thanh_toan,
            'ma_hien_thi_don_hang' => $don->ma_hien_thi_don_hang,
        ];

        return [
            'mode' => 'payment',
            'client_reference_id' => (string) $don->ma_don_hang,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'vnd',
                    // VND là tiền tệ không có phần lẻ: gửi đúng số đồng, không nhân 100.
                    'unit_amount' => (int) $tt->so_tien,
                    'product_data' => $this->sanPhamHienThi($don),
                ],
            ]],
            // Trang Stripe bằng tiếng Việt, nút "Thanh toán" và lời nhắc hạn giữ đơn.
            'locale' => 'vi',
            // Điền sẵn email tài khoản để khách không phải gõ lại và nhận biên lai Stripe.
            ...$this->emailKhach($don),
            'submit_type' => 'pay',
            'custom_text' => ['submit' => ['message' => $this->loiNhac($don)]],
            'metadata' => $metadata,
            'payment_intent_data' => ['metadata' => $metadata],
            'expires_at' => $tt->het_han_phien->getTimestamp(),
            'success_url' => $frontend.'/orders/'.$ma.'/payment-result?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $frontend.'/orders/'.$ma.'/payment-result?cancelled=1',
        ];
    }

    /**
     * Thông tin khách thấy trên Stripe Checkout. Vẫn một dòng bằng đúng số tiền của lần thu để tổng
     * trên Stripe luôn khớp so_tien khi đối soát. Chỉ đọc ảnh chụp lúc mua (chi_tiet_don_hang) nên gửi
     * lại cùng khóa chống lặp vẫn ra cùng tham số.
     *
     * @return array{name: string, description?: string, images?: list<string>}
     */
    private function sanPhamHienThi(DonHang $don): array
    {
        $dong = DB::table('chi_tiet_don_hang')->where('ma_don_hang', $don->getKey())->orderBy('ma_chi_tiet_don_hang')
            ->get(['ma_bien_the', 'ten_san_pham_luc_mua', 'thong_tin_bien_the_luc_mua', 'so_luong']);
        if ($dong->isEmpty()) {
            return ['name' => 'Đơn hàng '.$don->ma_hien_thi_don_hang];
        }

        $ten = $dong[0]->ten_san_pham_luc_mua.($dong->count() > 1 ? ' và '.($dong->count() - 1).' sản phẩm khác' : '');
        $moTa = $dong->take(3)->map(fn ($d) => $d->ten_san_pham_luc_mua
            .$this->bienTheHienThi($d->thong_tin_bien_the_luc_mua).' × '.(int) $d->so_luong)->all();
        if ($dong->count() > 3) {
            $moTa[] = 'và '.($dong->count() - 3).' sản phẩm khác';
        }
        $phi = (int) $don->phi_van_chuyen;
        $moTa[] = $phi > 0 ? 'Gồm phí vận chuyển '.$this->tien($phi) : 'Miễn phí vận chuyển';
        $moTa[] = 'Mã đơn '.$don->ma_hien_thi_don_hang;

        $sanPham = ['name' => mb_substr($ten, 0, 250), 'description' => mb_substr(implode(' · ', $moTa), 0, 500)];
        $anh = $this->anhCongKhai($dong->pluck('ma_bien_the')->all());

        return $anh ? $sanPham + ['images' => $anh] : $sanPham;
    }

    /** Phụ kiện lưu 'khong_ap_dung' cho cỡ khung hoặc cỡ bánh: bỏ phần đó, không cho khách thấy mã nội bộ. */
    private function bienTheHienThi(?string $thongTin): string
    {
        $phan = array_filter(explode(' / ', (string) $thongTin), fn ($p) => ! in_array(trim($p), ['', 'khong_ap_dung'], true));

        return $phan === [] ? '' : ' ('.implode(' / ', $phan).')';
    }

    /**
     * Stripe tự tải ảnh nên chỉ gửi URL https công khai (tối đa 8). Ảnh nội bộ hoặc localhost bị bỏ qua.
     *
     * @param  list<int|string>  $maBienThe
     * @return list<string>
     */
    private function anhCongKhai(array $maBienThe): array
    {
        $bienThe = ProductVariant::query()->with(['cover', 'product.cover'])->whereIn('ma_bien_the', $maBienThe)->get()->keyBy('ma_bien_the');

        return collect($maBienThe)
            ->map(fn ($ma) => $bienThe->get($ma))->filter()
            ->map(fn (ProductVariant $v) => $v->cover?->duong_dan_anh ?? $v->product?->cover?->duong_dan_anh)
            ->filter(fn ($url) => is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL)
                && ! in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true))
            ->unique()->take(8)->values()->all();
    }

    private function loiNhac(DonHang $don): string
    {
        $han = $don->han_thanh_toan?->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y');

        return ($han ? 'VELO7 giữ đơn đến '.$han.'. ' : '')
            .'Đơn chỉ được xác nhận khi cửa hàng nhận thông báo đã thu tiền từ Stripe. VELO7 không lưu thông tin thẻ.';
    }

    /** @return array{customer_email?: string} */
    private function emailKhach(DonHang $don): array
    {
        $email = User::query()->whereKey($don->ma_nguoi_dung)->value('email');

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? ['customer_email' => $email] : [];
    }

    private function tien(int $so): string
    {
        return number_format($so, 0, ',', '.').' ₫';
    }
}
