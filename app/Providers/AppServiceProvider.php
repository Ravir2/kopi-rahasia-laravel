<?php

namespace App\Providers;

use App\Contracts\MidtransGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Setting;
use App\Policies\OrderPolicy;
use App\Policies\PaymentProofPolicy;
use App\Services\CartService;
use App\Services\SdkMidtransGateway;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MidtransGateway::class, SdkMidtransGateway::class);
    }

    public function boot(): void
    {
        $trustedProxies = config('kopi.trusted_proxies', []);
        if (! empty($trustedProxies)) {
            TrustProxies::at(count($trustedProxies) === 1 && $trustedProxies[0] === '*' ? '*' : $trustedProxies);
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(PaymentProof::class, PaymentProofPolicy::class);

        View::composer(['layouts.*'], function ($view): void {
            $cartCount = app(CartService::class)->count();
            $shopName = 'Kopi Rahasia';
            $sharedSettings = [];
            $pendingMidtransBadge = 0;

            try {
                if (Schema::hasTable('settings')) {
                    $sharedSettings = Setting::allCached();
                    $shopName = $sharedSettings['shop_name'] ?? 'Kopi Rahasia';
                }
                if (auth()->check() && auth()->user()->isAdmin() && Schema::hasTable('orders')) {
                    $pendingMidtransBadge = Order::query()
                        ->where('payment_method', PaymentMethod::Midtrans->value)
                        ->where('payment_status', PaymentStatus::Pending->value)
                        ->where('order_status', '!=', OrderStatus::Cancelled->value)
                        ->count();
                }
            } catch (\Throwable) {
                // Keep defaults during early CLI commands before migration.
            }

            $view->with([
                'sharedCartCount' => $cartCount,
                'sharedShopName' => $shopName,
                'sharedSettings' => $sharedSettings,
                'sharedPendingMidtransBadge' => $pendingMidtransBadge,
            ]);
        });
    }
}
