<?php

namespace App\Http\Controllers\ThanhToan;

use App\Models\CanhBaoDoiSoat;
use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Models\YeuCauHoanTien;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Định dạng theo hợp đồng API: ID dạng chuỗi, tiền số nguyên VND, thời gian ISO 8601. */
final class TrinhBay
{
    public static function thanhToan(ThanhToan $tt, bool $quanTri = false): array
    {
        $dl = [
            'ma_thanh_toan' => (string) $tt->ma_thanh_toan,
            'ma_don_hang' => (string) $tt->ma_don_hang,
            'so_tien' => (int) $tt->so_tien,
            'don_vi_tien_te' => $tt->don_vi_tien_te,
            'trang_thai_thanh_toan' => $tt->trang_thai_thanh_toan,
            'la_giao_dich_chot' => (bool) $tt->la_giao_dich_chot,
            'url' => $tt->dangMo() && $tt->het_han_phien?->isFuture() ? $tt->duong_dan_thanh_toan : null,
            'het_han_phien' => $tt->het_han_phien?->toIso8601String(),
            'thoi_gian_thanh_toan' => $tt->thoi_gian_thanh_toan?->toIso8601String(),
            'ngay_tao' => $tt->ngay_tao?->toIso8601String(),
            'hoan_tien' => $tt->relationLoaded('yeuCauHoan')
                ? $tt->yeuCauHoan->map(fn (YeuCauHoanTien $y) => self::yeuCauHoan($y, $quanTri))->all()
                : null,
        ];

        if ($quanTri) {
            $dl += [
                'ma_hien_thi_don_hang' => $tt->relationLoaded('donHang') ? $tt->donHang?->ma_hien_thi_don_hang : null,
                'trang_thai_don_hang' => $tt->relationLoaded('donHang') ? $tt->donHang?->trang_thai_don_hang : null,
                'ma_phien_stripe' => $tt->ma_phien_stripe,
                'ma_payment_intent_stripe' => $tt->ma_payment_intent_stripe,
                'ma_charge_stripe' => $tt->ma_charge_stripe,
                'khoa_yeu_cau' => $tt->khoa_yeu_cau,
                'trang_thai_doi_soat' => $tt->trang_thai_doi_soat,
                'ngay_doi_soat' => $tt->ngay_doi_soat?->toIso8601String(),
                'thong_bao_loi' => $tt->thong_bao_loi,
                'so_canh_bao_mo' => isset($tt->so_canh_bao_mo) ? (int) $tt->so_canh_bao_mo : null,
                'ngay_cap_nhat' => $tt->ngay_cap_nhat?->toIso8601String(),
            ];
        }

        return $dl;
    }

    public static function yeuCauHoan(YeuCauHoanTien $y, bool $quanTri = false): array
    {
        $dl = [
            'ma_yeu_cau_hoan' => (string) $y->ma_yeu_cau_hoan,
            'ma_thanh_toan' => (string) $y->ma_thanh_toan,
            'so_tien' => (int) $y->so_tien,
            'don_vi_tien_te' => $y->don_vi_tien_te,
            'trang_thai_hoan' => $y->trang_thai_hoan,
            'ngay_tao' => $y->ngay_tao?->toIso8601String(),
            'ngay_hoan_tat' => $y->ngay_hoan_tat?->toIso8601String(),
        ];

        if ($quanTri) {
            $dl += [
                'ma_hoan_stripe' => $y->ma_hoan_stripe,
                'ly_do' => $y->ly_do,
                'nguon_yeu_cau' => $y->nguon_yeu_cau,
                'ma_nguoi_yeu_cau' => $y->ma_nguoi_yeu_cau !== null ? (string) $y->ma_nguoi_yeu_cau : null,
                'so_lan_gui' => (int) $y->so_lan_gui,
                'thong_bao_loi' => $y->thong_bao_loi,
            ];
        }

        return $dl;
    }

    public static function suKien(SuKienWebhookStripe $s, bool $kemDuLieu = false): array
    {
        $dl = [
            'ma_su_kien' => (string) $s->ma_su_kien,
            'ma_su_kien_stripe' => $s->ma_su_kien_stripe,
            'loai_su_kien' => $s->loai_su_kien,
            'ma_doi_tuong_stripe' => $s->ma_doi_tuong_stripe,
            'ma_thanh_toan' => $s->ma_thanh_toan !== null ? (string) $s->ma_thanh_toan : null,
            'trang_thai_xu_ly' => $s->trang_thai_xu_ly,
            'ket_qua_xu_ly' => $s->ket_qua_xu_ly,
            'so_lan_xu_ly' => (int) $s->so_lan_xu_ly,
            'so_lan_yeu_cau_xu_ly_lai' => (int) $s->so_lan_yeu_cau_xu_ly_lai,
            'ma_nguoi_yeu_cau_xu_ly_lai' => $s->ma_nguoi_yeu_cau_xu_ly_lai !== null ? (string) $s->ma_nguoi_yeu_cau_xu_ly_lai : null,
            'thong_bao_loi' => $s->thong_bao_loi,
            'thoi_gian_tao_stripe' => $s->thoi_gian_tao_stripe?->toIso8601String(),
            'ngay_nhan' => $s->ngay_nhan?->toIso8601String(),
            'ngay_xu_ly' => $s->ngay_xu_ly?->toIso8601String(),
        ];

        if ($kemDuLieu) {
            // Chỉ trả phần cần đối chiếu, không trả email hay địa chỉ khách trong payload Stripe.
            $o = $s->du_lieu_su_kien['data']['object'] ?? [];
            $dl['tom_tat_doi_tuong'] = array_intersect_key($o, array_flip([
                'id', 'object', 'status', 'payment_status', 'amount_total', 'amount', 'currency',
                'payment_intent', 'client_reference_id', 'metadata', 'failure_reason',
            ]));
        }

        return $dl;
    }

    public static function canhBao(CanhBaoDoiSoat $c): array
    {
        return [
            'ma_canh_bao' => (string) $c->ma_canh_bao,
            'loai_canh_bao' => $c->loai_canh_bao,
            'noi_dung' => $c->noi_dung,
            'du_lieu' => $c->du_lieu,
            'da_xu_ly' => (bool) $c->da_xu_ly,
            'ngay_tao' => $c->ngay_tao?->toIso8601String(),
        ];
    }

    public static function meta(LengthAwarePaginator $p): array
    {
        return [
            'page' => $p->currentPage(),
            'per_page' => $p->perPage(),
            'total' => $p->total(),
            'last_page' => $p->lastPage(),
        ];
    }
}
