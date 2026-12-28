<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reports
    ) {}

    public function index(): View
    {
        $totalProducts = Product::query()->count();
        $activeProducts = Product::query()->active()->count();
        $totalOrders = Order::query()->count();
        $totalCustomers = User::query()->where('role', UserRole::Customer->value)->count();
        $verifiedRevenue = (float) Order::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->sum('total_price');
        $pendingMidtransCount = Order::query()
            ->where('payment_method', PaymentMethod::Midtrans->value)
            ->where('payment_status', PaymentStatus::Pending->value)
            ->where('order_status', '!=', OrderStatus::Cancelled->value)
            ->count();

        $recentOrders = Order::query()
            ->with(['user', 'items'])
            ->latest()
            ->take(7)
            ->get();

        $pendingMidtransOrders = Order::query()
            ->with(['user'])
            ->where('payment_method', PaymentMethod::Midtrans->value)
            ->where('payment_status', PaymentStatus::Pending->value)
            ->where('order_status', '!=', OrderStatus::Cancelled->value)
            ->latest()
            ->take(5)
            ->get();

        $charts = $this->reports->dashboardCharts();

        return view('admin.dashboard', [
            'stats' => [
                'total_products' => $totalProducts,
                'active_products' => $activeProducts,
                'total_orders' => $totalOrders,
                'total_customers' => $totalCustomers,
                'verified_revenue' => $verifiedRevenue,
                'pending_midtrans' => $pendingMidtransCount,
            ],
            'recentOrders' => $recentOrders,
            'pendingMidtransOrders' => $pendingMidtransOrders,
            'charts' => $charts,
        ]);
    }
}
