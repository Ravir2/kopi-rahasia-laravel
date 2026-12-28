<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CheckoutRequest;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly MidtransService $midtrans
    ) {}

    public function index(): View|RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('warning', 'Keranjang Anda masih kosong.');
        }

        $midtransEnabled = $this->midtrans->isConfigured();

        return view('customer.checkout', [
            'summary' => $summary,
            'midtransEnabled' => $midtransEnabled,
            'midtransIsProduction' => (bool) config('midtrans.is_production', false),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('warning', 'Keranjang Anda masih kosong atau produk tidak lagi tersedia.');
        }

        $method = PaymentMethod::from($request->string('payment_method')->toString());

        if ($method === PaymentMethod::Midtrans && ! $this->midtrans->isConfigured()) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran QRIS Midtrans belum dikonfigurasi pada server.',
            ]);
        }

        $quantities = $summary['items']
            ->mapWithKeys(fn (array $row) => [$row['product']->id => $row['quantity']])
            ->all();

        $order = $this->orders->createFromCart(
            user: $request->user(),
            cartQuantities: $quantities,
            paymentMethod: $method,
            notes: $request->input('notes')
        );

        $this->cart->clear();

        if ($method === PaymentMethod::Midtrans) {
            try {
                $this->midtrans->createSnapTransaction($order);
            } catch (\Throwable $e) {
                Log::error('Failed creating Midtrans Snap transaction.', [
                    'order_number' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);

                return redirect()->route('orders.payment', $order)
                    ->with('warning', 'Pesanan berhasil dibuat, namun gagal memuat sesi pembayaran Midtrans saat ini. Silakan klik tombol "Muat Ulang Pembayaran".');
            }

            return redirect()->route('orders.payment', $order)
                ->with('success', 'Pesanan berhasil dibuat! Klik "Lanjutkan Pembayaran" untuk membayar QRIS melalui halaman Midtrans.');
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat! Silakan lakukan pembayaran di kasir.');
    }
}
