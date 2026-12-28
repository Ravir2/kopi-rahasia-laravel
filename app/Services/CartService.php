<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'kopi_cart';

    /**
     * Returns raw cart map: [product_id => quantity].
     *
     * @return array<int, int>
     */
    public function raw(): array
    {
        $cart = session()->get(self::SESSION_KEY, []);

        return is_array($cart) ? $cart : [];
    }

    /**
     * Hydrates cart items straight from MySQL so prices and product statuses
     * can NEVER be tampered with from browser requests.
     *
     * @return array{items: Collection<int, array{product: Product, quantity: int, subtotal: float}>, subtotal: float, total: float, item_count: int, removed_names: list<string>}
     */
    public function summary(): array
    {
        $raw = $this->raw();
        if (empty($raw)) {
            return [
                'items' => collect(),
                'subtotal' => 0.0,
                'total' => 0.0,
                'item_count' => 0,
                'removed_names' => [],
            ];
        }

        $productIds = array_keys($raw);
        $products = Product::withTrashed()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $items = collect();
        $removedNames = [];
        $updatedRaw = [];
        $total = 0.0;
        $itemCount = 0;

        foreach ($raw as $productId => $qty) {
            $productId = (int) $productId;
            $qty = max(0, min(99, (int) $qty));
            if ($qty === 0) {
                continue;
            }

            /** @var Product|null $product */
            $product = $products->get($productId);

            if (! $product || $product->trashed() || ! $product->is_active) {
                $removedNames[] = $product ? $product->name : "Produk #{$productId}";

                continue;
            }

            $price = (float) $product->price;
            $subtotal = $price * $qty;

            $items->push([
                'product' => $product,
                'quantity' => $qty,
                'subtotal' => $subtotal,
            ]);

            $updatedRaw[$productId] = $qty;
            $total += $subtotal;
            $itemCount += $qty;
        }

        if ($updatedRaw !== $raw) {
            session()->put(self::SESSION_KEY, $updatedRaw);
        }

        return [
            'items' => $items,
            'subtotal' => $total,
            'total' => $total,
            'item_count' => $itemCount,
            'removed_names' => $removedNames,
        ];
    }

    public function add(Product $product, int $quantity = 1): void
    {
        $raw = $this->raw();
        $current = (int) ($raw[$product->id] ?? 0);
        $raw[$product->id] = max(1, min(99, $current + $quantity));
        session()->put(self::SESSION_KEY, $raw);
    }

    public function updateQuantity(int $productId, int $quantity): void
    {
        $raw = $this->raw();

        if ($quantity <= 0) {
            unset($raw[$productId]);
        } else {
            $raw[$productId] = min(99, $quantity);
        }

        session()->put(self::SESSION_KEY, $raw);
    }

    public function remove(int $productId): void
    {
        $raw = $this->raw();
        unset($raw[$productId]);
        session()->put(self::SESSION_KEY, $raw);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum(array_map('intval', $this->raw()));
    }
}
