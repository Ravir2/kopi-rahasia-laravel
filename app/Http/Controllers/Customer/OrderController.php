<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class OrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly MidtransService $midtrans
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');

        $query = $request->user()
            ->orders()
            ->with(['items'])
            ->latest();

        if ($status !== '' && OrderStatus::tryFrom($status)) {
            $query->where('order_status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('customer.orders.index', [
            'orders' => $orders,
            'selectedStatus' => $status,
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['items', 'paymentProofs.verifier']);

        return view('customer.orders.show', [
            'order' => $order,
        ]);
    }

    public function payment(Order $order): View|RedirectResponse
    {
        $this->authorize('view', $order);

        if ($order->payment_method === PaymentMethod::Midtrans) {
            $order->load(['items']);

            if ($order->canPayWithMidtrans() && blank($order->midtrans_snap_token) && $this->midtrans->isConfigured()) {
                try {
                    $order = $this->midtrans->createSnapTransaction($order);
                } catch (\Throwable $e) {
                    Log::error('Failed creating Midtrans Snap token on payment view.', [
                        'order_number' => $order->order_number,
                        'error' => $e->getMessage(),
                    ]);
                    session()->flash('warning', 'Tidak dapat menghubungi Midtrans Snap saat ini. Silakan coba muat ulang.');
                }
            }

            return view('customer.orders.midtrans', [
                'order' => $order,
                'snapJsUrl' => (string) config('midtrans.snap_js_url'),
                'clientKey' => (string) config('midtrans.client_key'),
                'isProduction' => (bool) config('midtrans.is_production', false),
            ]);
        }

        if ($order->payment_method->isLegacy()) {
            return redirect()->route('orders.show', $order)
                ->with('info', 'Metode QRIS manual sudah tidak tersedia. Riwayat pesanan lama Anda tetap tersimpan dan dapat dilihat pada halaman ini.');
        }

        return redirect()->route('orders.show', $order)
            ->with('info', 'Pesanan ini menggunakan metode Bayar di Kasir.');
    }

    public function regenerateMidtransSnap(Order $order): RedirectResponse
    {
        $this->authorize('view', $order);

        if (! $order->canPayWithMidtrans()) {
            return redirect()->route('orders.show', $order)
                ->with('info', 'Pesanan ini tidak dapat membuat transaksi Midtrans baru.');
        }

        try {
            $forceNew = $order->canRetryMidtrans() || blank($order->midtrans_snap_token);
            $this->midtrans->createSnapTransaction($order, $forceNew);

            return redirect()->route('orders.payment', $order)
                ->with('success', $forceNew
                    ? 'Sesi pembayaran Midtrans baru berhasil dibuat.'
                    : 'Sesi pembayaran Midtrans aktif siap digunakan.');
        } catch (\Throwable $e) {
            Log::error('Failed regenerating Midtrans Snap token.', [
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal membuat sesi pembayaran Midtrans baru. Silakan coba lagi.');
        }
    }

    public function refreshMidtransStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('view', $order);

        if (! $order->isMidtrans()) {
            return back()->with('info', 'Pesanan ini tidak menggunakan Midtrans.');
        }

        try {
            $result = $this->midtrans->syncOrderStatus($order, $request->user());
            $updated = $result['order'];

            return back()->with(
                'info',
                'Status terbaru dari Midtrans: '.strtoupper((string) ($updated->midtrans_transaction_status ?? 'pending'))
                .' (Status Bayar: '.$updated->payment_status->label().').'
            );
        } catch (\Throwable $e) {
            Log::warning('Failed syncing Midtrans status for customer.', [
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);

            return back()->with('warning', 'Belum dapat memverifikasi status ke Midtrans saat ini. Pastikan transaksi sudah dimulai dan coba beberapa saat lagi.');
        }
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('cancel', $order);

        $this->orderService->updateOrderStatus(
            order: $order,
            nextStatus: OrderStatus::Cancelled,
            actor: $request->user(),
            note: 'Dibatalkan oleh pelanggan.'
        );

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
