<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\DanhGia;
use App\Models\DonHang;
use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function productReviews(Request $request, string $slug): JsonResponse
    {
        $product = Product::where('duong_dan_tinh', $slug)
            ->where('trang_thai_ban', true)
            ->firstOrFail();

        $filters = $request->validate([
            'so_sao' => ['nullable', 'integer', 'between:1,5'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $base = $this->baseQuery()
            ->where('b.ma_san_pham', $product->getKey());

        $summaryRow = (clone $base)
            ->selectRaw('COUNT(*) as tong_danh_gia, AVG(dg.so_sao) as so_sao_trung_binh')
            ->first();

        $starCountsRaw = (clone $base)
            ->selectRaw('dg.so_sao, COUNT(*) as total')
            ->groupBy('dg.so_sao')
            ->pluck('total', 'so_sao');

        $starBreakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $starBreakdown[(string) $star] = (int) ($starCountsRaw[$star] ?? 0);
        }

        if (isset($filters['so_sao'])) {
            $base->where('dg.so_sao', (int) $filters['so_sao']);
        }

        $paginator = $base
            ->select($this->selectColumns())
            ->orderByDesc('dg.ngay_tao')
            ->orderByDesc('dg.ma_danh_gia')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        $totalReviews = (int) ($summaryRow->tong_danh_gia ?? 0);
        $avgRating = $totalReviews > 0 ? round((float) $summaryRow->so_sao_trung_binh, 1) : 0.0;

        return response()->json([
            'data' => collect($paginator->items())->map(fn (object $row) => $this->formatPublicRow($row))->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
            'summary' => [
                'tong_danh_gia' => $totalReviews,
                'so_sao_trung_binh' => $avgRating,
                'thong_ke_sao' => $starBreakdown,
            ],
        ]);
    }

    public function store(StoreReviewRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $itemId = (int) $validated['ma_chi_tiet_don_hang'];
        $userId = (int) $request->user()->getKey();

        $outcome = DB::transaction(function () use ($itemId, $userId, $validated): array {
            $item = DB::table('chi_tiet_don_hang as ct')
                ->join('don_hang as dh', 'dh.ma_don_hang', '=', 'ct.ma_don_hang')
                ->where('ct.ma_chi_tiet_don_hang', $itemId)
                ->select([
                    'ct.ma_chi_tiet_don_hang',
                    'dh.ma_nguoi_dung',
                    'dh.trang_thai_don_hang',
                ])
                ->lockForUpdate()
                ->first();

            if (! $item) {
                return ['status' => 404, 'code' => 'KHONG_TIM_THAY', 'message' => 'Không tìm thấy dòng đơn hàng.'];
            }

            if ((int) $item->ma_nguoi_dung !== $userId) {
                return ['status' => 403, 'code' => 'KHONG_CO_QUYEN', 'message' => 'Bạn không có quyền đánh giá dòng đơn hàng này.'];
            }

            if ($item->trang_thai_don_hang !== DonHang::DA_GIAO) {
                return ['status' => 422, 'code' => 'CHUA_GIAO_HANG', 'message' => 'Chỉ có thể đánh giá sản phẩm sau khi đơn hàng đã giao.'];
            }

            try {
                $review = DanhGia::create([
                    'ma_chi_tiet_don_hang' => $itemId,
                    'so_sao' => (int) $validated['so_sao'],
                    'noi_dung_danh_gia' => $validated['noi_dung_danh_gia'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                return ['status' => 422, 'code' => 'DA_DANH_GIA', 'message' => 'Bạn đã đánh giá sản phẩm này trong đơn hàng rồi.'];
            }

            return ['status' => 201, 'id' => $review->getKey()];
        });

        if ($outcome['status'] !== 201) {
            return response()->json([
                'message' => $outcome['message'],
                'code' => $outcome['code'],
            ], $outcome['status']);
        }

        $row = $this->baseQuery()
            ->where('dg.ma_danh_gia', $outcome['id'])
            ->select($this->selectColumns())
            ->first();

        return response()->json([
            'data' => $this->formatOwnerRow($row),
        ], 201);
    }

    public function myReviews(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $paginator = $this->baseQuery()
            ->where('dh.ma_nguoi_dung', $request->user()->getKey())
            ->select($this->selectColumns())
            ->orderByDesc('dg.ngay_tao')
            ->orderByDesc('dg.ma_danh_gia')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'data' => collect($paginator->items())->map(fn (object $row) => $this->formatOwnerRow($row))->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'so_sao' => ['nullable', 'integer', 'between:1,5'],
            'ma_san_pham' => ['nullable', 'integer', 'min:1'],
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $this->baseQuery();

        if (isset($filters['so_sao'])) {
            $query->where('dg.so_sao', (int) $filters['so_sao']);
        }
        if (isset($filters['ma_san_pham'])) {
            $query->where('b.ma_san_pham', (int) $filters['ma_san_pham']);
        }
        if (isset($filters['tu_ngay'])) {
            $query->whereDate('dg.ngay_tao', '>=', $filters['tu_ngay']);
        }
        if (isset($filters['den_ngay'])) {
            $query->whereDate('dg.ngay_tao', '<=', $filters['den_ngay']);
        }
        if (isset($filters['q']) && trim($filters['q']) !== '') {
            $term = '%'.strtr(trim($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw(
                "(dg.noi_dung_danh_gia LIKE ? ESCAPE '!' OR sp.ten_san_pham LIKE ? ESCAPE '!' OR nd.ho_ten LIKE ? ESCAPE '!')",
                [$term, $term, $term],
            );
        }

        $paginator = $query
            ->select($this->selectColumns())
            ->orderByDesc('dg.ngay_tao')
            ->orderByDesc('dg.ma_danh_gia')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return response()->json([
            'data' => collect($paginator->items())->map(fn (object $row) => $this->formatAdminRow($row))->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function adminShow(string $id): JsonResponse
    {
        $row = $this->baseQuery()
            ->where('dg.ma_danh_gia', (int) $id)
            ->select($this->selectColumns())
            ->first();

        if (! $row) {
            abort(404, 'Không tìm thấy đánh giá.');
        }

        return response()->json([
            'data' => $this->formatAdminRow($row),
        ]);
    }

    private function baseQuery(): Builder
    {
        return DB::table('danh_gia as dg')
            ->join('chi_tiet_don_hang as ct', 'ct.ma_chi_tiet_don_hang', '=', 'dg.ma_chi_tiet_don_hang')
            ->join('don_hang as dh', 'dh.ma_don_hang', '=', 'ct.ma_don_hang')
            ->join('nguoi_dung as nd', 'nd.ma_nguoi_dung', '=', 'dh.ma_nguoi_dung')
            ->join('bien_the_san_pham as b', 'b.ma_bien_the', '=', 'ct.ma_bien_the')
            ->join('san_pham as sp', 'sp.ma_san_pham', '=', 'b.ma_san_pham');
    }

    private function selectColumns(): array
    {
        return [
            'dg.ma_danh_gia',
            'dg.ma_chi_tiet_don_hang',
            'dg.so_sao',
            'dg.noi_dung_danh_gia',
            'dg.ngay_tao',
            'dh.ma_don_hang',
            'dh.ma_hien_thi_don_hang',
            'nd.ma_nguoi_dung',
            'nd.ho_ten as ten_nguoi_danh_gia',
            'sp.ma_san_pham',
            'sp.ten_san_pham',
            'sp.duong_dan_tinh',
            'ct.ma_sku_luc_mua',
            'ct.thong_tin_bien_the_luc_mua',
        ];
    }

    private function formatPublicRow(object $row): array
    {
        return [
            'ma_danh_gia' => (string) $row->ma_danh_gia,
            'ten_nguoi_danh_gia' => $this->maskDisplayName((string) $row->ten_nguoi_danh_gia),
            'thong_tin_bien_the' => $row->thong_tin_bien_the_luc_mua,
            'so_sao' => (int) $row->so_sao,
            'noi_dung_danh_gia' => $row->noi_dung_danh_gia,
            'ngay_tao' => $row->ngay_tao,
        ];
    }

    private function formatOwnerRow(object $row): array
    {
        return [
            'ma_danh_gia' => (string) $row->ma_danh_gia,
            'ma_chi_tiet_don_hang' => (string) $row->ma_chi_tiet_don_hang,
            'ma_don_hang' => (string) $row->ma_don_hang,
            'ma_hien_thi_don_hang' => $row->ma_hien_thi_don_hang,
            'ma_san_pham' => (string) $row->ma_san_pham,
            'ten_san_pham' => $row->ten_san_pham,
            'duong_dan_tinh' => $row->duong_dan_tinh,
            'ma_sku' => $row->ma_sku_luc_mua,
            'thong_tin_bien_the' => $row->thong_tin_bien_the_luc_mua,
            'so_sao' => (int) $row->so_sao,
            'noi_dung_danh_gia' => $row->noi_dung_danh_gia,
            'ngay_tao' => $row->ngay_tao,
        ];
    }

    private function formatAdminRow(object $row): array
    {
        return [
            'ma_danh_gia' => (string) $row->ma_danh_gia,
            'ma_chi_tiet_don_hang' => (string) $row->ma_chi_tiet_don_hang,
            'ma_don_hang' => (string) $row->ma_don_hang,
            'ma_hien_thi_don_hang' => $row->ma_hien_thi_don_hang,
            'ma_nguoi_dung' => (string) $row->ma_nguoi_dung,
            'ten_nguoi_danh_gia' => $row->ten_nguoi_danh_gia,
            'ma_san_pham' => (string) $row->ma_san_pham,
            'ten_san_pham' => $row->ten_san_pham,
            'duong_dan_tinh' => $row->duong_dan_tinh,
            'ma_sku' => $row->ma_sku_luc_mua,
            'thong_tin_bien_the' => $row->thong_tin_bien_the_luc_mua,
            'so_sao' => (int) $row->so_sao,
            'noi_dung_danh_gia' => $row->noi_dung_danh_gia,
            'ngay_tao' => $row->ngay_tao,
        ];
    }

    private function maskDisplayName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $masked = array_map(function (string $part): string {
            if ($part === '') {
                return '';
            }

            return mb_substr($part, 0, 1).'***';
        }, $parts);

        return implode(' ', array_filter($masked, fn (string $p) => $p !== '')) ?: 'Khách hàng';
    }
}
