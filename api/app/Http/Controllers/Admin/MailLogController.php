<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MailLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'ma_su_kien' => ['nullable', 'string', 'max:191'],
            'loai_mau_mail' => ['nullable', 'string', 'max:50'],
            'trang_thai_gui' => ['nullable', 'in:thanh_cong,that_bai'],
            'trang_thai_su_kien' => ['nullable', 'in:cho_xu_ly,dang_gui,thanh_cong,cho_thu_lai,can_kiem_tra,that_bai_vinh_vien'],
            'ma_don_hang' => ['nullable', 'integer', 'min:1'],
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $this->baseQuery();

        if (isset($filters['ma_su_kien']) && trim($filters['ma_su_kien']) !== '') {
            $query->where('ls.ma_su_kien', trim($filters['ma_su_kien']));
        }
        if (isset($filters['loai_mau_mail']) && trim($filters['loai_mau_mail']) !== '') {
            $query->where('ls.loai_mau_mail', trim($filters['loai_mau_mail']));
        }
        if (isset($filters['trang_thai_gui'])) {
            $query->where('ls.trang_thai_gui', $filters['trang_thai_gui']);
        }
        if (isset($filters['trang_thai_su_kien'])) {
            $query->where('sk.trang_thai', $filters['trang_thai_su_kien']);
        }
        if (isset($filters['ma_don_hang'])) {
            $query->where('ls.ma_don_hang', (int) $filters['ma_don_hang']);
        }
        if (isset($filters['tu_ngay'])) {
            $query->whereDate('ls.thoi_gian_gui', '>=', $filters['tu_ngay']);
        }
        if (isset($filters['den_ngay'])) {
            $query->whereDate('ls.thoi_gian_gui', '<=', $filters['den_ngay']);
        }

        $paginator = $query
            ->select($this->selectColumns())
            ->orderByDesc('ls.thoi_gian_gui')
            ->orderByDesc('ls.ma_lich_su_mail')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return response()->json([
            'data' => collect($paginator->items())->map(fn (object $row) => $this->formatRow($row))->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $row = $this->baseQuery()
            ->where('ls.ma_lich_su_mail', (int) $id)
            ->select($this->selectColumns())
            ->first();

        if (! $row) {
            abort(404, 'Không tìm thấy bản ghi nhật ký email.');
        }

        $attempts = [];
        if ($row->ma_su_kien !== null) {
            $attempts = $this->baseQuery()
                ->where('ls.ma_su_kien', $row->ma_su_kien)
                ->select($this->selectColumns())
                ->orderBy('ls.lan_thu')
                ->orderBy('ls.ma_lich_su_mail')
                ->get()
                ->map(fn (object $item) => $this->formatRow($item))
                ->values()
                ->all();
        }

        $data = $this->formatRow($row);
        $data['cac_lan_thu'] = $attempts;

        return response()->json(['data' => $data]);
    }

    private function baseQuery(): Builder
    {
        return DB::table('lich_su_gui_mail as ls')
            ->leftJoin('su_kien_gui_mail as sk', 'sk.ma_su_kien', '=', 'ls.ma_su_kien');
    }

    private function selectColumns(): array
    {
        return [
            'ls.ma_lich_su_mail',
            'ls.ma_su_kien',
            'ls.lan_thu',
            'ls.ma_nguoi_dung',
            'ls.ma_don_hang',
            'ls.email_nguoi_nhan',
            'ls.tieu_de',
            'ls.loai_mau_mail',
            'ls.trang_thai_gui',
            'ls.thong_bao_loi',
            'ls.thoi_gian_gui',
            'sk.trang_thai as trang_thai_su_kien',
            'sk.so_lan_thu as tong_so_lan_thu',
        ];
    }

    private function formatRow(object $row): array
    {
        return [
            'ma_lich_su_mail' => (string) $row->ma_lich_su_mail,
            'ma_su_kien' => $row->ma_su_kien,
            'lan_thu' => $row->lan_thu !== null ? (int) $row->lan_thu : null,
            'ma_nguoi_dung' => $row->ma_nguoi_dung !== null ? (string) $row->ma_nguoi_dung : null,
            'ma_don_hang' => $row->ma_don_hang !== null ? (string) $row->ma_don_hang : null,
            'email_nguoi_nhan' => $this->maskEmail((string) $row->email_nguoi_nhan),
            'tieu_de' => $row->tieu_de,
            'loai_mau_mail' => $row->loai_mau_mail,
            'trang_thai_gui' => $row->trang_thai_gui,
            'trang_thai_su_kien' => $row->trang_thai_su_kien,
            'tong_so_lan_thu' => $row->tong_so_lan_thu !== null ? (int) $row->tong_so_lan_thu : null,
            'thong_bao_loi' => $this->sanitizeMessage($row->thong_bao_loi),
            'thoi_gian_gui' => $row->thoi_gian_gui,
        ];
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }

    private function sanitizeMessage(?string $message): ?string
    {
        if ($message === null || $message === '') {
            return null;
        }

        return preg_replace([
            '/([?&](?:token|key|secret|password|mat_khau|smtp_password)=)[^&\s]+/i',
            '/(Bearer\s+)[A-Za-z0-9\-._~+\/]+=*/i',
            '/https?:\/\/\S*(?:xac-minh-email|dat-lai-mat-khau|reset-password)\S*/i',
        ], ['$1[REDACTED]', '$1[REDACTED]', '[REDACTED_LINK]'], $message);
    }
}
