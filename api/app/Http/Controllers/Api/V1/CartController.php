<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Requests\Cart\UpdateCartSelectionRequest;
use App\Http\Requests\Cart\UpdateItemSelectionRequest;
use App\Http\Resources\CartResource;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(Request $request): CartResource
    {
        return new CartResource($this->cart->get($request->user()));
    }

    public function store(AddCartItemRequest $request): JsonResponse
    {
        [$cart, $created] = $this->cart->add(
            $request->user(),
            (string) $request->validated('ma_bien_the'),
            $request->validated('so_luong'),
        );

        return (new CartResource($cart))->response()->setStatusCode($created ? 201 : 200);
    }

    public function update(UpdateCartItemRequest $request, string $id): CartResource
    {
        return new CartResource($this->cart->updateQuantity($request->user(), $id, $request->validated('so_luong')));
    }

    public function destroy(Request $request, string $id): CartResource
    {
        return new CartResource($this->cart->remove($request->user(), $id));
    }

    public function updateItemSelection(UpdateItemSelectionRequest $request, string $id): CartResource
    {
        return new CartResource($this->cart->selectItem(
            $request->user(),
            $id,
            $request->validated('da_chon'),
            $request->validated('gia_da_xem'),
        ));
    }

    public function updateSelection(UpdateCartSelectionRequest $request): CartResource
    {
        [$cart, $issues] = $this->cart->selectAll($request->user(), $request->validated('da_chon'));

        return (new CartResource($cart))->additional(['van_de' => $issues]);
    }

    public function clear(Request $request): CartResource
    {
        return new CartResource($this->cart->clear($request->user()));
    }

    public function summary(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->cart->summary($request->user())]);
    }

    public function validateCheckout(Request $request): CartResource
    {
        [$cart, $issues, $canCheckout] = $this->cart->validateCheckout($request->user());
        $resource = new CartResource($cart);
        $assessment = ['co_the_thanh_toan' => $canCheckout, 'van_de' => $issues];

        if (! $canCheckout) {
            $hasSelection = $cart->items->contains('da_chon', true);
            $selectedIssues = array_filter($issues, fn (array $issue) => $issue['da_chon']);

            throw new CartException(
                $hasSelection ? 409 : 400,
                $hasSelection ? 'GIO_HANG_KHONG_HOP_LE' : 'CHUA_CHON_SAN_PHAM',
                $hasSelection ? 'Giỏ hàng có sản phẩm đã chọn không đủ điều kiện.' : 'Hãy chọn ít nhất một sản phẩm.',
                array_column($selectedIssues, 'ma_loi', 'ma_chi_tiet_gio_hang'),
                $assessment + ['gio_hang' => $resource->resolve($request)],
            );
        }

        return $resource->additional($assessment);
    }
}
