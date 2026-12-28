<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart
    ) {}

    public function index(): View
    {
        $summary = $this->cart->summary();

        if (! empty($summary['removed_names'])) {
            session()->flash(
                'warning',
                'Produk berikut sudah tidak aktif dan dihapus dari keranjang: '.implode(', ', $summary['removed_names'])
            );
        }

        return view('customer.cart', [
            'summary' => $summary,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        if (! $product->is_active) {
            return back()->with('error', 'Produk ini sedang tidak tersedia.');
        }

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $qty = (int) ($validated['quantity'] ?? 1);
        $this->cart->add($product, $qty);

        return back()->with('success', "{$product->name} (x{$qty}) ditambahkan ke keranjang.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $qty = (int) $validated['quantity'];
        if ($qty > 0 && ! $product->is_active) {
            $this->cart->remove($product->id);

            return back()->with('error', 'Produk sudah tidak aktif dan dihapus dari keranjang.');
        }

        $this->cart->updateQuantity($product->id, $qty);

        return back()->with('success', $qty > 0 ? 'Jumlah produk diperbarui.' : 'Produk dihapus dari keranjang.');
    }

    public function destroy(int $productId): RedirectResponse
    {
        $this->cart->remove($productId);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return back()->with('success', 'Keranjang berhasil dikosongkan.');
    }
}
