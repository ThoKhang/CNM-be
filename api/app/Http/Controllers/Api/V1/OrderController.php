<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\CartResource;
use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\User;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Orders\OrderException;
use App\Services\Orders\OrderLifecycle;
use App\Services\Orders\OrderQueries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderQueries $orders) {}

    public function quote(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        return response()->json(['data' => $checkout->quote($request->user(), $request->validated())]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        [$order, $created] = $checkout->place($request->user(), $request->validated());

        return response()->json(['data' => $this->orders->detail($order)], $created ? 201 : 200);
    }

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['khoa_yeu_cau_dat_hang' => ['required', 'string', CheckoutRequest::KEY]]);
        $order = $this->orders->byKey($request->user(), $data['khoa_yeu_cau_dat_hang']);

        return response()->json(['data' => $this->orders->detail($order)]);
    }

    public function index(Request $request): JsonResponse
    {
        $admin = $request->routeIs('admin.orders.index');
        $filters = $request->validate([
            'q' => 'nullable|string|max:40',
            'ma_nguoi_dung' => [$admin ? 'nullable' : 'prohibited', CheckoutRequest::ID],
            'trang_thai_don_hang' => ['nullable', Rule::in(DonHang::TRANG_THAI)],
            'trang_thai_thanh_toan' => ['nullable', Rule::in(ThanhToan::TRANG_THAI)],
            'tu_ngay' => 'nullable|date_format:Y-m-d',
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);
        $orders = $this->orders->listing($admin ? null : $request->user(), $filters)
            ->paginate($filters['per_page'] ?? 20)->withQueryString()->through(fn (DonHang $order) => $this->orders->summary($order)
                + ($admin ? ['ten_nguoi_nhan' => $order->ten_nguoi_nhan] : []));

        return response()->json($orders);
    }

    public function show(Request $request, string $ma): JsonResponse
    {
        $order = $this->orders->find($ma, $request->routeIs('admin.orders.show') ? null : $request->user());

        return response()->json(['data' => $this->orders->detail($order)]);
    }

    public function cancel(Request $request, string $ma, OrderLifecycle $lifecycle): JsonResponse
    {
        $data = $request->validate(['ly_do_huy' => 'required|string|max:255']);
        $order = $lifecycle->cancel($this->orders->find($ma, $request->user()), $request->user(), $data['ly_do_huy']);

        return response()->json(['data' => $this->orders->detail($order)]);
    }

    public function transition(Request $request, string $ma, OrderLifecycle $lifecycle): JsonResponse
    {
        $data = $request->validate([
            'trang_thai_don_hang' => ['required', Rule::in([DonHang::DA_XAC_NHAN, DonHang::DANG_GIAO, DonHang::DA_GIAO, DonHang::DA_HUY])],
            'ly_do_huy' => 'required_if:trang_thai_don_hang,da_huy|nullable|string|max:255',
            'da_nhan_lai_hang' => 'sometimes|boolean',
        ]);
        $order = $this->orders->find($ma);
        $target = $data['trang_thai_don_hang'];
        $order = $target === DonHang::DA_HUY
            ? $lifecycle->cancel($order, $request->user(), $data['ly_do_huy'], (bool) ($data['da_nhan_lai_hang'] ?? false))
            : $lifecycle->transition($order, $request->user(), $target);

        return response()->json(['data' => $this->orders->detail($order)]);
    }

    public function reorder(Request $request, string $ma, CartService $cart): CartResource
    {
        $order = $this->orders->find($ma, $request->user());
        try {
            return DB::transaction(function () use ($request, $order, $cart) {
                $customer = User::query()->lockForUpdate()->findOrFail($request->user()->getKey());
                abort_unless($customer->vai_tro === 'user' && $customer->trang_thai_hoat_dong, 403);
                $lines = DB::table('chi_tiet_don_hang')->where('ma_don_hang', $order->getKey())->orderBy('ma_bien_the')->get();
                if ($lines->isEmpty()) {
                    throw new OrderException('DON_HANG_TRONG', 'Đơn hàng không còn dòng hàng để mua lại.');
                }
                foreach ($lines as $line) {
                    $cart->add($customer, (string) $line->ma_bien_the, (int) $line->so_luong);
                }

                return new CartResource($cart->get($customer));
            }, attempts: 3);
        } catch (CartException $exception) {
            throw new OrderException($exception->errorCode, $exception->getMessage(), $exception->status);
        }
    }
}
