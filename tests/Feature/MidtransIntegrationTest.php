<?php

namespace Tests\Feature;

use App\Contracts\MidtransGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'fake-server-key-for-unit-test';

    private string $clientKey = 'fake-client-key-for-unit-test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        config([
            'midtrans.is_production' => false,
            'midtrans.merchant_id' => 'G000000000',
            'midtrans.client_key' => $this->clientKey,
            'midtrans.server_key' => $this->serverKey,
            'midtrans.verify_status_on_webhook' => true,
        ]);
    }

    private function createCustomer(string $email = 'midtrans-cust@example.test'): User
    {
        $user = new User([
            'name' => 'Customer Midtrans',
            'email' => $email,
            'password' => 'secret123',
        ]);
        $user->assignRole(UserRole::Customer);
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function getAdmin(): User
    {
        return User::query()->where('role', UserRole::Admin->value)->firstOrFail();
    }

    private function bindFakeGateway(array &$capturedParams, array &$remoteStatus): void
    {
        $this->app->instance(MidtransGateway::class, new class($capturedParams, $remoteStatus) implements MidtransGateway
        {
            public function __construct(
                private array &$capturedParams,
                private array &$remoteStatus
            ) {}

            public function createSnapTransaction(array $params): object
            {
                $this->capturedParams = $params;

                return (object) [
                    'token' => 'snap-token-'.uniqid(),
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/fake',
                ];
            }

            public function transactionStatus(string $orderId): array
            {
                return $this->remoteStatus;
            }
        });
    }

    private function makeSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey);
    }

    public function test_checkout_creates_midtrans_snap_with_db_price_and_hides_server_key(): void
    {
        $captured = [];
        $remote = [];
        $this->bindFakeGateway($captured, $remote);

        $customer = $this->createCustomer();
        $latte = Product::query()->where('name', 'Caffe Latte')->firstOrFail();
        $expectedTotal = (int) round((float) $latte->price * 2);

        $this->actingAs($customer)->post(route('cart.store', $latte), ['quantity' => 2]);
        $res = $this->actingAs($customer)->post(route('checkout.store'), [
            'payment_method' => 'midtrans',
            'total_price' => 1, // tampered browser input MUST be ignored
            'payment_status' => 'paid', // tampered status MUST be ignored
        ]);

        $order = Order::query()->where('user_id', $customer->id)->latest()->firstOrFail();
        $res->assertRedirect(route('orders.payment', $order));

        $this->assertSame(PaymentMethod::Midtrans, $order->payment_method);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->order_status);
        $this->assertSame($expectedTotal, $captured['transaction_details']['gross_amount']);
        $this->assertSame($order->order_number, $captured['transaction_details']['order_id']);
        $this->assertNotEmpty($order->midtrans_snap_token);

        // Payment page exposes client_key & sandbox snap.js, NEVER server_key
        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js')
            ->assertSee($this->clientKey)
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee('Cek Status Pembayaran')
            ->assertDontSee($this->serverKey)
            ->assertDontSee('QRIS ShopeePay')
            ->assertDontSee('Upload Bukti');
    }

    public function test_manual_qris_is_removed_from_checkout_and_rejected_on_submit(): void
    {
        $captured = [];
        $remote = [];
        $this->bindFakeGateway($captured, $remote);

        $customer = $this->createCustomer('no-manual-qris@example.test');
        $product = Product::query()->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);

        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('QRIS Midtrans')
            ->assertSee('Bayar di Kasir')
            ->assertDontSee('QRIS ShopeePay')
            ->assertDontSee('value="online"', false)
            ->assertDontSee('checkoutQrisPreview')
            ->assertDontSee('Saya Sudah Transfer');

        // Direct POST attempting legacy manual QRIS must be rejected
        $this->actingAs($customer)->post(route('checkout.store'), [
            'payment_method' => 'online',
        ])->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::query()->where('user_id', $customer->id)->count());
    }

    public function test_customer_and_browser_callback_cannot_spoof_paid_status(): void
    {
        $captured = [];
        $remote = [];
        $this->bindFakeGateway($captured, $remote);

        $customer = $this->createCustomer('spoof@example.test');
        $admin = $this->getAdmin();
        $product = Product::query()->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'payment_method' => 'midtrans',
            'payment_status' => 'paid',
            'total_price' => 100,
        ]);
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();
        $gross = number_format((float) $order->total_price, 2, '.', '');

        // Customer cannot call admin mark-paid endpoint
        $this->actingAs($customer)->patch(route('admin.orders.mark-paid', $order))->assertForbidden();

        // Admin also cannot manually mark a pending Midtrans order as paid without gateway verification
        $this->actingAs($admin)->patch(route('admin.orders.mark-paid', $order))
            ->assertSessionHasErrors('payment_status');
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // Removed manual proof upload endpoint returns 404/405
        $this->actingAs($customer)->post('/orders/'.$order->id.'/payment-proof')->assertStatus(404);

        // Customer calling refresh endpoint with forged browser payload while Midtrans API says pending stays pending
        $remote = [
            'order_id' => $order->midtrans_order_id,
            'transaction_id' => 'tx-still-pending',
            'status_code' => '201',
            'gross_amount' => $gross,
            'transaction_status' => 'pending',
            'payment_type' => 'qris',
        ];
        $this->actingAs($customer)->post(route('orders.midtrans.refresh', $order), [
            'transaction_status' => 'settlement',
            'payment_status' => 'paid',
            'status_code' => '200',
        ])->assertRedirect();

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);

        // Snap JS callback only triggers server-side refreshForm submit, never sends paid state directly
        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('refreshForm.submit()')
            ->assertDontSee("payment_status: 'paid'");
    }

    public function test_webhook_rejects_invalid_signature_and_gross_amount_mismatch(): void
    {
        $captured = [];
        $remote = [];
        $this->bindFakeGateway($captured, $remote);

        $customer = $this->createCustomer();
        $product = Product::query()->firstOrFail();
        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'midtrans']);
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        $gross = number_format((float) $order->total_price, 2, '.', '');

        // Invalid signature -> 403
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $order->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        // Non-string/array signature payload -> 403 without PHP error
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $order->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => ['invalid'],
        ])->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // Valid signature but tampered/mismatched gross amount from API -> 422
        $remote = [
            'order_id' => $order->midtrans_order_id,
            'transaction_id' => 'tx-mismatch-1',
            'status_code' => '200',
            'gross_amount' => '100.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ];

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $order->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $this->makeSignature($order->midtrans_order_id, '200', $gross),
        ])->assertStatus(422);

        // Valid signature but incomplete API status response -> 502 (never fall back to unverified webhook payload)
        $remote = ['status_code' => '404'];
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $order->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $this->makeSignature($order->midtrans_order_id, '200', $gross),
        ])->assertStatus(502);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_webhook_handles_all_midtrans_statuses_idempotently_without_changing_order_status(): void
    {
        $captured = [];
        $remote = [];
        $this->bindFakeGateway($captured, $remote);

        $customer = $this->createCustomer();
        $product = Product::query()->firstOrFail();
        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'midtrans']);
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        $gross = number_format((float) $order->total_price, 2, '.', '');
        $sendWebhook = function (string $txStatus, string $fraud = '', string $statusCode = '200', string $txId = 'tx-001') use (&$remote, $order, $gross) {
            $remote = array_filter([
                'order_id' => $order->midtrans_order_id,
                'transaction_id' => $txId,
                'status_code' => $statusCode,
                'gross_amount' => $gross,
                'transaction_status' => $txStatus,
                'fraud_status' => $fraud ?: null,
                'payment_type' => 'qris',
            ], fn ($v) => $v !== null);

            return $this->postJson(route('webhooks.midtrans'), [
                'order_id' => $order->midtrans_order_id,
                'status_code' => $statusCode,
                'gross_amount' => $gross,
                'transaction_status' => $txStatus,
                'fraud_status' => $fraud,
                'signature_key' => $this->makeSignature($order->midtrans_order_id, $statusCode, $gross),
            ]);
        };

        // 1. pending -> pending
        $sendWebhook('pending', '', '201')->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // 2. capture + challenge -> stays pending
        $sendWebhook('capture', 'challenge')->assertOk();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame('challenge', $order->fresh()->midtrans_fraud_status);

        // 3. capture + deny -> failed (never paid!)
        $sendWebhook('capture', 'deny', '202')->assertOk();
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);

        // 4. expire -> failed (order_status still pending!)
        $sendWebhook('expire', '', '202')->assertOk();
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->order_status);

        // 5. cancel -> failed
        $sendWebhook('cancel', '', '202')->assertOk();
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);

        // 6. deny -> failed
        $sendWebhook('deny', '', '202')->assertOk();
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);

        // 7. settlement -> paid (order_status MUST stay pending!)
        $sendWebhook('settlement', '', '200', 'tx-settled-99')->assertOk()->assertJsonPath('idempotent', false);
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->order_status);
        $this->assertSame('tx-settled-99', $order->midtrans_transaction_id);
        $firstPaidAt = $order->paid_at;
        $logsCount = ActivityLog::query()->where('action', 'midtrans.status_updated')->count();

        // 8. Duplicate settlement -> idempotent (no extra log, paid_at unchanged)
        $sendWebhook('settlement', '', '200', 'tx-settled-99')->assertOk()->assertJsonPath('idempotent', true);
        $this->assertSame($firstPaidAt->toDateTimeString(), $order->fresh()->paid_at->toDateTimeString());
        $this->assertSame($logsCount, ActivityLog::query()->where('action', 'midtrans.status_updated')->count());

        // 9. Stale expire after paid -> MUST NOT downgrade paid order
        $sendWebhook('expire', '', '202', 'tx-settled-99')->assertOk()->assertJsonPath('idempotent', true);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_capture_accept_maps_to_paid_and_retry_creates_unique_midtrans_order_id(): void
    {
        $captured = [];
        $remote = [];
        $this->bindFakeGateway($captured, $remote);

        $customer = $this->createCustomer('retry@example.test');
        $other = $this->createCustomer('other-retry@example.test');
        $admin = $this->getAdmin();
        $product = Product::query()->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'midtrans']);
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();
        $originalMidtransId = $order->midtrans_order_id;
        $gross = number_format((float) $order->total_price, 2, '.', '');

        // Simulate expired transaction
        $remote = [
            'order_id' => $originalMidtransId,
            'transaction_id' => 'tx-exp-1',
            'status_code' => '202',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'payment_type' => 'qris',
        ];
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $originalMidtransId,
            'status_code' => '202',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'signature_key' => $this->makeSignature($originalMidtransId, '202', $gross),
        ])->assertOk();

        // Other customer cannot retry or view
        $this->actingAs($other)->post(route('orders.midtrans.snap', $order))->assertForbidden();

        // Owner retries -> new unique midtrans_order_id generated
        $this->actingAs($customer)->post(route('orders.midtrans.snap', $order))->assertRedirect(route('orders.payment', $order));
        $order->refresh();
        $this->assertNotSame($originalMidtransId, $order->midtrans_order_id);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);

        // Late expire webhook for the OLD superseded attempt MUST NOT overwrite the active retry session
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $originalMidtransId,
            'status_code' => '202',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'signature_key' => $this->makeSignature($originalMidtransId, '202', $gross),
        ])->assertOk()->assertJsonPath('idempotent', true);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->midtrans_transaction_status);

        // capture + accept via admin manual sync -> paid
        $remote = [
            'order_id' => $order->midtrans_order_id,
            'transaction_id' => 'tx-cap-1',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
            'payment_type' => 'credit_card',
        ];
        $this->actingAs($admin)->post(route('admin.orders.midtrans.refresh', $order))->assertRedirect();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // Admin order detail & payment history display Midtrans info without manual approve/mark-paid buttons
        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('tx-cap-1')
            ->assertSee($order->midtrans_order_id)
            ->assertSee('QRIS Midtrans')
            ->assertDontSee('Tandai Lunas (Kasir)')
            ->assertDontSee('Approve');

        $this->actingAs($admin)->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('tx-cap-1')
            ->assertSee('Riwayat Pembayaran')
            ->assertDontSee('Approve');

        // Customer order history shows Midtrans channel & paid badge
        $this->actingAs($customer)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('QRIS Midtrans');
    }
}
