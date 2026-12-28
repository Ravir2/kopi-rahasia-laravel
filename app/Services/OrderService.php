<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly ActivityLogger $logger
    ) {}

    /**
     * Creates an order strictly using server-side product prices inside a DB transaction.
     *
     * @param  array<int, int>  $cartQuantities  [product_id => quantity]
     */
    public function createFromCart(User $user, array $cartQuantities, PaymentMethod $paymentMethod, ?string $notes = null): Order
    {
        if (! in_array($paymentMethod, PaymentMethod::availableForCheckout(), true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran yang dipilih sudah tidak tersedia.',
            ]);
        }

        if (empty($cartQuantities)) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang belanja masih kosong.',
            ]);
        }

        return DB::transaction(function () use ($user, $cartQuantities, $paymentMethod, $notes): Order {
            $productIds = array_map('intval', array_keys($cartQuantities));
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderItemsPayload = [];
            $totalPrice = 0.0;

            foreach ($cartQuantities as $productId => $qty) {
                $productId = (int) $productId;
                $qty = (int) $qty;

                if ($qty < 1 || $qty > 99) {
                    throw ValidationException::withMessages([
                        'cart' => 'Jumlah produk tidak valid (1 - 99).',
                    ]);
                }

                /** @var Product|null $product */
                $product = $products->get($productId);
                if (! $product) {
                    throw ValidationException::withMessages([
                        'cart' => 'Terdapat produk di keranjang yang sudah tidak aktif atau tidak tersedia.',
                    ]);
                }

                $unitPrice = (float) $product->price;
                $subtotal = $unitPrice * $qty;
                $totalPrice += $subtotal;

                $orderItemsPayload[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'total_price' => $totalPrice,
                'payment_method' => $paymentMethod,
                'payment_status' => PaymentStatus::Pending,
                'order_status' => OrderStatus::Pending,
                'notes' => $notes ? trim($notes) : null,
            ]);

            $order->items()->createMany($orderItemsPayload);

            $this->logger->log(
                action: 'order.created',
                description: "Pesanan {$order->order_number} dibuat oleh {$user->name} ({$paymentMethod->shortLabel()}).",
                subject: $order,
                properties: [
                    'order_number' => $order->order_number,
                    'total_price' => $totalPrice,
                    'payment_method' => $paymentMethod->value,
                    'items_count' => count($orderItemsPayload),
                ],
                userId: $user->id
            );

            return $order->load('items');
        });
    }

    public function markCashierOrderPaid(Order $order, User $admin, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $admin, $note): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_method !== PaymentMethod::Cashier) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Hanya pesanan Bayar di Kasir yang dapat ditandai lunas secara manual. Pembayaran QRIS Midtrans wajib terverifikasi melalui server Midtrans.',
                ]);
            }

            if ($lockedOrder->order_status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Pesanan yang dibatalkan tidak dapat ditandai lunas.',
                ]);
            }

            if ($lockedOrder->payment_status === PaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Pesanan ini sudah berstatus lunas.',
                ]);
            }

            $lockedOrder->update([
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'admin_notes' => $note ? trim($note) : $lockedOrder->admin_notes,
            ]);

            $this->logger->log(
                action: 'payment.marked_paid',
                description: "Pembayaran {$lockedOrder->payment_method->shortLabel()} pesanan {$lockedOrder->order_number} ditandai lunas oleh {$admin->name}.",
                subject: $lockedOrder,
                properties: ['note' => $note],
                userId: $admin->id
            );

            return $lockedOrder;
        });
    }

    public function updateOrderStatus(Order $order, OrderStatus $nextStatus, User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $nextStatus, $actor, $note): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $current = $lockedOrder->order_status;

            if ($current === $nextStatus) {
                return $lockedOrder;
            }

            if (! $current->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'order_status' => "Perubahan status dari \"{$current->label()}\" ke \"{$nextStatus->label()}\" tidak diizinkan.",
                ]);
            }

            if ($nextStatus === OrderStatus::Completed && $lockedOrder->payment_status !== PaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'order_status' => 'Pesanan belum dapat diselesaikan sebelum pembayaran diverifikasi lunas.',
                ]);
            }

            $payload = [
                'order_status' => $nextStatus,
            ];

            if ($note !== null && trim($note) !== '') {
                $payload['admin_notes'] = trim($note);
            }

            if ($nextStatus === OrderStatus::Completed) {
                $payload['completed_at'] = now();
            }

            if ($nextStatus === OrderStatus::Cancelled) {
                $payload['cancelled_at'] = now();
            }

            $lockedOrder->update($payload);

            $this->logger->log(
                action: 'order.status_updated',
                description: "Status pesanan {$lockedOrder->order_number} diubah dari {$current->label()} ke {$nextStatus->label()} oleh {$actor->name}.",
                subject: $lockedOrder,
                properties: [
                    'from' => $current->value,
                    'to' => $nextStatus->value,
                    'note' => $note,
                ],
                userId: $actor->id
            );

            return $lockedOrder;
        });
    }

    public function generateOrderNumber(): string
    {
        $prefix = 'KR-'.now(config('app.timezone', 'Asia/Jakarta'))->format('Ymd').'-';

        $latest = Order::query()
            ->where('order_number', 'like', $prefix.'%')
            ->orderByDesc('order_number')
            ->lockForUpdate()
            ->value('order_number');

        $seq = 1;
        if ($latest) {
            $suffix = (int) Str::afterLast($latest, '-');
            $seq = $suffix + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
