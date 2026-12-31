<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Http\Requests\Admin\UserWriteRequest;
use App\Http\Resources\UserResource;
use App\Models\DonHang;
use App\Models\User;
use App\Services\AdminUserService;
use App\Services\EndSession;
use App\Services\Orders\OrderQueries;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function __construct(private readonly AdminUserService $users) {}

    private function profiles(): Builder
    {
        return User::query()->withCount('orders')
            ->with('socialAccounts:ma_tai_khoan_mxh,ma_nguoi_dung,nha_cung_cap,ngay_lien_ket');
    }

    public function index(UserIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = $this->profiles();
        $keyword = Str::squish($filters['q'] ?? '');
        if ($keyword !== '') {
            $term = '%'.strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw(
                "(ho_ten LIKE ? ESCAPE '!' OR ten_dang_nhap LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')",
                [$term, $term, $term],
            );
        }
        if (isset($filters['vai_tro'])) {
            $query->where('vai_tro', $filters['vai_tro']);
        }
        if (isset($filters['trang_thai_hoat_dong'])) {
            $query->where('trang_thai_hoat_dong', in_array($filters['trang_thai_hoat_dong'], ['1', 'true'], true));
        }

        $page = $query->orderByDesc('ngay_tao')->orderByDesc('ma_nguoi_dung')
            ->paginate($filters['per_page'] ?? 12, page: $filters['page'] ?? 1);

        return response()->json([
            'data' => UserResource::collection($page->getCollection()),
            'meta' => $this->meta($page),
        ]);
    }

    public function show(Request $request, string $id, OrderQueries $orders): JsonResponse
    {
        $user = $this->findUser($id, $this->profiles()->withCount('diaChis as so_dia_chi'));
        $recent = $orders->listing($user, [])->limit(5)->get()
            ->map(fn (DonHang $order) => $orders->summary($order));

        return response()->json(['data' => (new UserResource($user))->resolve($request) + [
            'so_dia_chi' => $user->so_dia_chi,
            'don_hang_gan_day' => $recent,
            'don_hang_url' => route('admin.users.orders', ['id' => $id], absolute: false),
        ]]);
    }

    public function orders(UserIndexRequest $request, string $id, OrderQueries $orders): JsonResponse
    {
        $user = $this->findUser($id, User::select('ma_nguoi_dung'));
        $filters = $request->validated();
        $page = $orders->listing($user, [])
            ->paginate($filters['per_page'] ?? 12, page: $filters['page'] ?? 1);

        return response()->json([
            'data' => $page->getCollection()->map(fn (DonHang $order) => $orders->summary($order)),
            'meta' => $this->meta($page),
        ]);
    }

    private function findUser(string $id, Builder $query): User
    {
        abort_unless(preg_match('/\A[1-9][0-9]{0,19}\z/', $id), 404);

        return $query->findOrFail($id);
    }

    private function meta(LengthAwarePaginator $page): array
    {
        return [
            'page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'last_page' => $page->lastPage(),
        ];
    }

    public function store(UserWriteRequest $request): JsonResponse
    {
        $user = $this->users->create($request->user(), $request->validated());

        return (new UserResource($this->profiles()->findOrFail($user->getKey())))->response()->setStatusCode(201);
    }

    public function update(UserWriteRequest $request, string $id, EndSession $endSession): UserResource
    {
        $user = $this->users->update($request->user(), $id, $request->validated());
        if ($user->is($request->user()) && $user->wasChanged('mat_khau')) {
            $endSession($request);
        }

        return new UserResource($this->profiles()->findOrFail($id));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->users->update($request->user(), $id, ['trang_thai_hoat_dong' => false]);

        return response()->json(['message' => 'Đã vô hiệu hóa tài khoản và giữ nguyên lịch sử giao dịch.']);
    }
}
