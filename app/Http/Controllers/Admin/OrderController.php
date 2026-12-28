<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly MidtransService $midtrans
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $orderStatus = (string) $request->query('order_status', '');
        $paymentStatus = (string) $request->query('payment_status', '');
        $paymentMethod = (string) $request->query('payment_method', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $query = Order::query()
            ->with(['user', 'items', 'latestPaymentProof'])
            ->latest();

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('order_number', 'like', "%{$escaped}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$escaped}%")->orWhere('email', 'like', "%{$escaped}%"));
            });
        }

        if ($orderStatus !== '' && OrderStatus::tryFrom($orderStatus)) {
            $query->where('order_status', $orderStatus);
        }

        if ($paymentStatus !== '' && PaymentStatus::tryFrom($paymentStatus)) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod !== '' && PaymentMethod::tryFrom($paymentMethod)) {
            $query->where('payment_method', $paymentMethod);
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $orders = $query->paginate(12)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => [
                'q' => $search,
                'order_status' => $orderStatus,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items', 'paymentProofs.verifier']);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'string', Rule::enum(OrderStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $next = OrderStatus::from($validated['order_status']);

        $this->orderService->updateOrderStatus(
            order: $order,
            nextStatus: $next,
            actor: $request->user(),
            note: $validated['admin_notes'] ?? null
        );

        return back()->with('success', "Status pesanan {$order->order_number} berhasil diperbarui ke \"{$next->label()}\".");
    }

    public function markPaid(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->orderService->markCashierOrderPaid(
            order: $order,
            admin: $request->user(),
            note: $validated['admin_notes'] ?? null
        );

        return back()->with('success', "Pembayaran pesanan {$order->order_number} berhasil ditandai Lunas.");
    }

    public function refreshMidtransStatus(Request $request, Order $order): RedirectResponse
    {
        if (! $order->isMidtrans()) {
            return back()->with('info', 'Pesanan ini tidak menggunakan pembayaran Midtrans.');
        }

        try {
            $result = $this->midtrans->syncOrderStatus($order, $request->user());
            $updated = $result['order'];

            return back()->with(
                'success',
                'Status Midtrans disinkronkan: '.strtoupper((string) ($updated->midtrans_transaction_status ?? 'pending'))
                .' (Status Bayar: '.$updated->payment_status->label().').'
            );
        } catch (\Throwable $e) {
            Log::warning('Admin failed syncing Midtrans status.', [
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);

            return back()->with('warning', 'Gagal mengambil status transaksi dari Midtrans API.');
        }
    }
}
