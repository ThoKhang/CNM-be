<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class CartService
{
    private const ISSUE_MESSAGES = [
        'SAN_PHAM_NGUNG_BAN' => 'Sản phẩm đã ngừng kinh doanh.',
        'BIEN_THE_NGUNG_BAN' => 'Biến thể đã ngừng kinh doanh.',
        'HET_HANG' => 'SKU đã hết hàng.',
        'VUOT_TON_KHO' => 'Số lượng vượt quá tồn kho hiện tại.',
        'GIA_DA_DOI' => 'Giá bán đã thay đổi. Hãy xác nhận giá hiện tại.',
        'GIA_CHUA_XAC_NHAN' => 'Bạn cần xác nhận giá bán hiện tại.',
    ];

    public function get(User $user): Cart
    {
        return DB::transaction(fn () => $this->snapshot($user->cart()->firstOrNew()));
    }

    public function summary(User $user): array
    {
        return DB::transaction(function () use ($user) {
            $cart = $user->cart()->with('items.variant')->first();

            return CartTotals::summarize($cart?->items ?? []);
        });
    }

    /** @return array{Cart, bool} */
    public function add(User $user, string $variantId, int $quantity): array
    {
        return $this->change($user, function (Cart $cart) use ($variantId, $quantity) {
            $variant = ProductVariant::query()
                ->with(['product' => fn ($query) => $query->sharedLock()])
                ->sharedLock()
                ->find($variantId);

            if ($variant === null) {
                throw new CartException(404, 'BIEN_THE_KHONG_TIM_THAY', 'Không tìm thấy biến thể.');
            }

            $item = $cart->items()->where('ma_bien_the', $variantId)->first() ?? new CartItem;
            $newLine = ! $item->exists;
            $quantity += $item->so_luong ?? 0;
            $this->assertAvailable($variant, $quantity);

            if (! $cart->exists) {
                $cart->save();
            }

            if ($newLine) {
                $item->ma_bien_the = $variant->getKey();
                $item->gia_luc_xac_nhan = $variant->gia_ban;
                $item->da_chon = false;
            }

            $item->so_luong = $quantity;
            $cart->items()->save($item);
            $cart->touch();

            return [$this->snapshot($cart, lockCatalog: true), $newLine];
        });
    }

    public function updateQuantity(User $user, string $id, int $quantity): Cart
    {
        return $this->change($user, function (Cart $cart) use ($id, $quantity) {
            $this->snapshot($cart, lockCatalog: true);
            $item = $this->findItem($cart, $id);
            $this->assertAvailable($item->variant, $quantity);
            $item->so_luong = $quantity;
            $item->save();
            $cart->touch();

            return $cart;
        });
    }

    public function remove(User $user, string $id): Cart
    {
        return $this->change($user, function (Cart $cart) use ($id) {
            $item = $cart->items()->find($id);

            if ($item === null) {
                throw $this->itemNotFound();
            }

            $item->delete();
            $cart->touch();

            return $this->snapshot($cart);
        });
    }

    public function selectItem(User $user, string $id, bool $selected, ?int $priceSeen): Cart
    {
        return $this->change($user, function (Cart $cart) use ($id, $selected, $priceSeen) {
            $this->snapshot($cart, lockCatalog: $selected);
            $item = $this->findItem($cart, $id);

            if ($selected) {
                $issues = $this->itemIssues($item, $priceSeen);

                if ($issues !== []) {
                    throw new CartException(
                        409,
                        $issues[0],
                        self::ISSUE_MESSAGES[$issues[0]],
                        [$id => $issues],
                        ['van_de' => [$this->describeIssues($item, $issues)]],
                    );
                }

                if ($priceSeen !== null) {
                    $item->gia_luc_xac_nhan = $item->variant->gia_ban;
                }
            }

            $item->da_chon = $selected;
            $item->save();
            $cart->touch();

            return $cart;
        });
    }

    /** @return array{Cart, array} */
    public function selectAll(User $user, bool $selected): array
    {
        return $this->change($user, function (Cart $cart) use ($selected) {
            $this->snapshot($cart, lockCatalog: $selected);
            $issues = [];
            $changes = [];

            foreach ($cart->items as $item) {
                $itemIssues = $selected ? $this->itemIssues($item) : [];
                $shouldSelect = $selected && $itemIssues === [];

                if ($item->da_chon !== $shouldSelect) {
                    $item->da_chon = $shouldSelect;
                    $changes[(int) $shouldSelect][] = $item->getKey();
                }

                if ($itemIssues !== []) {
                    $issues[] = $this->describeIssues($item, $itemIssues);
                }
            }

            foreach ($changes as $selection => $ids) {
                $cart->items()->whereKey($ids)->update(['da_chon' => $selection]);
            }

            if ($changes !== []) {
                $cart->touch();
            }

            return [$cart, $issues];
        });
    }

    public function clear(User $user): Cart
    {
        return $this->change($user, function (Cart $cart) {
            if ($cart->exists && $cart->items()->delete() > 0) {
                $cart->touch();
            }

            return $cart->setRelation('items', new CartItem()->newCollection());
        });
    }

    /** @return array{Cart, array, bool} */
    public function validateCheckout(User $user): array
    {
        $cart = $this->get($user);
        $issues = [];
        $blocked = false;

        foreach ($cart->items as $item) {
            $itemIssues = $this->itemIssues($item);

            if ($itemIssues !== []) {
                $issues[] = $this->describeIssues($item, $itemIssues);
                $blocked = $blocked || $item->da_chon;
            }
        }

        return [$cart, $issues, ! $blocked && $cart->items->contains('da_chon', true)];
    }

    private function change(User $user, Closure $operation): mixed
    {
        return DB::transaction(function () use ($user, $operation) {
            // Khóa cả khi chưa có giỏ để hai lần thêm đầu tiên được xử lý tuần tự.
            $owner = User::query()->lockForUpdate()->findOrFail($user->getKey());

            return $operation($owner->cart()->firstOrNew());
        }, attempts: 3);
    }

    private function snapshot(Cart $cart, bool $lockCatalog = false): Cart
    {
        if (! $cart->exists) {
            return $cart->setRelation('items', new CartItem()->newCollection());
        }

        $relations = ['items.variant.cover', 'items.variant.product.cover'];

        if ($lockCatalog) {
            $relations['items.variant'] = fn ($query) => $query->sharedLock();
            $relations['items.variant.product'] = fn ($query) => $query->sharedLock();
        }

        return $cart->load($relations);
    }

    private function findItem(Cart $cart, string $id): CartItem
    {
        return $cart->items->first(fn (CartItem $item) => $item->getKey() === $id)
            ?? throw $this->itemNotFound();
    }

    private function itemNotFound(): CartException
    {
        return new CartException(404, 'DONG_GIO_KHONG_TIM_THAY', 'Không tìm thấy dòng giỏ hàng.');
    }

    private function assertAvailable(ProductVariant $variant, int $quantity): void
    {
        $issues = $this->availabilityIssues($variant, $quantity);

        if ($issues !== []) {
            throw new CartException(409, $issues[0], self::ISSUE_MESSAGES[$issues[0]], [
                'ma_loi' => $issues,
            ], ['so_luong_ton' => $variant->so_luong_ton]);
        }
    }

    /** @return list<string> */
    private function availabilityIssues(ProductVariant $variant, int $quantity): array
    {
        $issues = [];

        if (! $variant->product->trang_thai_ban) {
            $issues[] = 'SAN_PHAM_NGUNG_BAN';
        }

        if (! $variant->trang_thai_ban) {
            $issues[] = 'BIEN_THE_NGUNG_BAN';
        }

        if ($variant->so_luong_ton === 0) {
            $issues[] = 'HET_HANG';
        } elseif ($quantity > $variant->so_luong_ton) {
            $issues[] = 'VUOT_TON_KHO';
        }

        return $issues;
    }

    /** @return list<string> */
    private function itemIssues(CartItem $item, ?int $priceSeen = null): array
    {
        $issues = $this->availabilityIssues($item->variant, $item->so_luong);
        $confirmedPrice = $priceSeen ?? $item->gia_luc_xac_nhan;

        if ($confirmedPrice === null) {
            $issues[] = 'GIA_CHUA_XAC_NHAN';
        } elseif ($confirmedPrice !== $item->variant->gia_ban) {
            $issues[] = 'GIA_DA_DOI';
        }

        return $issues;
    }

    /** @param list<string> $issues */
    private function describeIssues(CartItem $item, array $issues): array
    {
        return [
            'ma_chi_tiet_gio_hang' => $item->getKey(),
            'ma_bien_the' => $item->variant->getKey(),
            'da_chon' => $item->da_chon,
            'ma_loi' => $issues,
            'gia_luc_xac_nhan' => $item->gia_luc_xac_nhan,
            'gia_ban' => $item->variant->gia_ban,
            'so_luong_ton' => $item->variant->so_luong_ton,
        ];
    }
}
