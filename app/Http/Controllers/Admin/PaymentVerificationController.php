<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentProof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PaymentVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $method = (string) $request->query('payment_method', '');
        $search = trim((string) $request->query('q', ''));

        $query = Order::query()
            ->with(['user'])
            ->latest();

        if ($status !== 'all' && PaymentStatus::tryFrom($status)) {
            $query->where('payment_status', $status);
        }

        if ($method !== '' && PaymentMethod::tryFrom($method)) {
            $query->where('payment_method', $method);
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('order_number', 'like', "%{$escaped}%")
                    ->orWhere('midtrans_order_id', 'like', "%{$escaped}%")
                    ->orWhere('midtrans_transaction_id', 'like', "%{$escaped}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$escaped}%")->orWhere('email', 'like', "%{$escaped}%"));
            });
        }

        $orders = $query->paginate(12)->withQueryString();

        $counts = [
            'all' => Order::query()->count(),
            'paid' => Order::query()->where('payment_status', PaymentStatus::Paid->value)->count(),
            'pending' => Order::query()->where('payment_status', PaymentStatus::Pending->value)->count(),
            'failed' => Order::query()->where('payment_status', PaymentStatus::Failed->value)->count(),
            'midtrans' => Order::query()->where('payment_method', PaymentMethod::Midtrans->value)->count(),
        ];

        $legacyProofs = Schema::hasTable('payment_proofs')
            ? PaymentProof::query()->with(['order.user', 'verifier'])->latest()->take(20)->get()
            : collect();

        return view('admin.payments.index', [
            'orders' => $orders,
            'selectedStatus' => $status,
            'selectedMethod' => $method,
            'search' => $search,
            'counts' => $counts,
            'legacyProofs' => $legacyProofs,
        ]);
    }
}
