<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProofStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class KopiRahasiaFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createCustomer(string $email = 'customer@example.test', string $password = 'secret123'): User
    {
        $user = new User([
            'name' => 'Pelanggan Test',
            'email' => $email,
            'password' => $password,
        ]);
        $user->assignRole(UserRole::Customer);
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function getSeededAdmin(): User
    {
        return User::query()->where('role', UserRole::Admin->value)->firstOrFail();
    }

    public function test_landing_catalog_and_product_detail_render_successfully(): void
    {
        $product = Product::query()->firstOrFail();

        $this->get('/')->assertOk()->assertSee('Kopi Rahasia')->assertSee($product->name);
        $this->get('/menu')->assertOk()->assertSee($product->name);
        $this->get(route('products.show', $product))->assertOk()->assertSee($product->name);
    }

    public function test_public_registration_always_creates_customer_and_ignores_role_injection(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Kopi',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin', // attempted escalation
        ]);

        $response->assertRedirect(route('home'));

        $user = User::query()->where('email', 'budi@example.test')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_login_redirects_customer_and_admin_according_to_role(): void
    {
        $customer = $this->createCustomer();
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->post('/logout')->assertRedirect(route('landing'));

        $admin = $this->getSeededAdmin();
        $this->post('/login', [
            'email' => $admin->email,
            'password' => config('kopi.admin.password'),
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_role_based_access_control_blocks_customer_from_admin_routes(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/admin/products')->assertForbidden();
        $this->actingAs($customer)->get('/admin/orders')->assertForbidden();
        $this->actingAs($customer)->get('/admin/payments')->assertForbidden();
        $this->actingAs($customer)->get('/admin/reports')->assertForbidden();
        $this->actingAs($customer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
        $this->actingAs($customer)->get('/admin/activity-logs')->assertForbidden();

        // Guest redirected to login
        auth()->logout();
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/cart')->assertRedirect(route('login'));
    }

    public function test_admin_can_crud_product_and_upload_image(): void
    {
        Storage::fake('public');
        $admin = $this->getSeededAdmin();

        // Reject invalid file extension
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Bad Product',
            'category' => 'coffee',
            'price' => 20000,
            'image' => $badFile,
        ])->assertSessionHasErrors('image');

        // Create with valid uploaded image
        $img = UploadedFile::fake()->image('espresso.png', 400, 400);
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Espresso Double',
            'category' => 'coffee',
            'price' => 22000,
            'description' => 'Double shot espresso.',
            'image' => $img,
            'is_active' => 1,
            'is_featured' => 1,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', 'Espresso Double')->firstOrFail();
        $this->assertTrue(Storage::disk('public')->exists($product->image_path));

        // Update product
        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Espresso Single',
            'category' => 'coffee',
            'price' => 19000,
            'description' => 'Updated desc.',
            'is_active' => 1,
            'is_featured' => 0,
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Espresso Single', $product->name);
        $this->assertEquals(19000.0, (float) $product->price);

        // Toggle & soft delete
        $this->actingAs($admin)->patch(route('admin.products.toggle', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_cart_checkout_and_server_side_price_calculation(): void
    {
        $customer = $this->createCustomer();
        $latte = Product::query()->where('name', 'Caffe Latte')->firstOrFail();
        $cake = Product::query()->where('name', 'Signature Cake Slice')->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $latte), ['quantity' => 2])->assertRedirect();
        $this->actingAs($customer)->post(route('cart.store', $cake), ['quantity' => 1])->assertRedirect();
        $this->actingAs($customer)->get(route('cart.index'))->assertOk()->assertSee('Caffe Latte');

        // Attempt price tampering in checkout request (cashier)
        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'payment_method' => 'cashier',
            'total_price' => 1, // MUST be ignored!
            'notes' => 'Less sugar',
        ]);

        $order = Order::query()->where('user_id', $customer->id)->latest()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        $expectedTotal = ((float) $latte->price * 2) + (float) $cake->price;
        $this->assertEquals($expectedTotal, (float) $order->total_price);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->order_status);
        $this->assertCount(2, $order->items);
        $this->assertEmpty(session('kopi_cart', []));
    }

    public function test_inactive_product_is_removed_from_cart(): void
    {
        $customer = $this->createCustomer();
        $product = Product::query()->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $product->update(['is_active' => false]);

        $this->actingAs($customer)->get(route('cart.index'))->assertOk()->assertSee('Keranjang Anda Masih Kosong');
        $this->assertEmpty(session('kopi_cart', []));
    }

    public function test_legacy_online_order_and_proof_archive_remain_viewable_read_only(): void
    {
        Storage::fake('local');

        $customer = $this->createCustomer('legacy-owner@example.test');
        $otherCustomer = $this->createCustomer('legacy-other@example.test');
        $admin = $this->getSeededAdmin();
        $product = Product::query()->firstOrFail();

        $legacyOrder = Order::create([
            'order_number' => 'KR-LEGACY-ONLINE-001',
            'user_id' => $customer->id,
            'total_price' => $product->price,
            'payment_method' => PaymentMethod::Online,
            'payment_status' => PaymentStatus::Pending,
            'order_status' => OrderStatus::Cancelled,
        ]);
        $legacyOrder->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => $product->price,
            'quantity' => 1,
            'subtotal' => $product->price,
        ]);

        $storedProof = UploadedFile::fake()->image('legacy-proof.png', 300, 400)->storeAs('payment-proofs/'.$legacyOrder->id, 'legacy.png', 'local');
        $proof = PaymentProof::create([
            'order_id' => $legacyOrder->id,
            'user_id' => $customer->id,
            'file_path' => $storedProof,
            'original_name' => 'legacy-proof.png',
            'mime_type' => 'image/png',
            'file_size' => 12345,
            'status' => PaymentProofStatus::Pending,
        ]);

        // Visiting /payment for legacy order redirects cleanly to detail page without manual QRIS upload UI
        $this->actingAs($customer)->get(route('orders.payment', $legacyOrder))
            ->assertRedirect(route('orders.show', $legacyOrder));

        // Owner & admin can still view historical order and read-only proof archive
        $this->actingAs($customer)->get(route('orders.show', $legacyOrder))
            ->assertOk()
            ->assertSee('KR-LEGACY-ONLINE-001')
            ->assertSee('legacy-proof.png')
            ->assertDontSee('Upload Ulang Bukti');

        $this->actingAs($customer)->get(route('payment-proofs.file', $proof))->assertOk();
        $this->actingAs($otherCustomer)->get(route('orders.show', $legacyOrder))->assertForbidden();
        $this->actingAs($otherCustomer)->get(route('payment-proofs.file', $proof))->assertForbidden();

        // Admin order detail & payment history show legacy record read-only with NO approve/reject or mark-paid actions
        $this->actingAs($admin)->get(route('admin.orders.show', $legacyOrder))
            ->assertOk()
            ->assertSee('KR-LEGACY-ONLINE-001')
            ->assertSee('QRIS Manual (Legacy)')
            ->assertDontSee('admin/payments/'.$proof->id.'/approve')
            ->assertDontSee('Tandai Lunas (Kasir)');

        $this->actingAs($admin)->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('KR-LEGACY-ONLINE-001')
            ->assertSee('Arsip Bukti Pembayaran QRIS Manual (Read-Only)')
            ->assertDontSee('admin/payments/'.$proof->id.'/approve');

        $this->actingAs($admin)->get(route('payment-proofs.file', $proof))->assertOk();

        // Old manual approve/reject & mark-paid bypass routes are blocked
        $this->actingAs($admin)->post('/admin/payments/'.$proof->id.'/approve')->assertStatus(404);
        $this->actingAs($admin)->post('/admin/payments/'.$proof->id.'/reject')->assertStatus(404);
        $this->actingAs($admin)->patch(route('admin.orders.mark-paid', $legacyOrder))
            ->assertSessionHasErrors('payment_status');
    }

    public function test_order_status_transition_validation_prevents_invalid_jumps(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->getSeededAdmin();
        $product = Product::query()->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cashier']);
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        // Cannot jump pending -> completed directly
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'order_status' => OrderStatus::Completed->value,
        ])->assertSessionHasErrors('order_status');

        // Valid: pending -> preparing
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'order_status' => OrderStatus::Preparing->value,
        ])->assertRedirect();
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->order_status);

        // Cannot complete unpaid order
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'order_status' => OrderStatus::Completed->value,
        ])->assertSessionHasErrors('order_status');

        // Mark cashier paid then complete
        $this->actingAs($admin)->patch(route('admin.orders.mark-paid', $order))->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'order_status' => OrderStatus::Completed->value,
        ])->assertRedirect();
        $this->assertSame(OrderStatus::Completed, $order->fresh()->order_status);

        // Cannot change completed order back to cancelled
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'order_status' => OrderStatus::Cancelled->value,
        ])->assertSessionHasErrors('order_status');
    }

    public function test_reports_count_only_paid_orders_and_export_excel_and_pdf(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->getSeededAdmin();
        $product = Product::query()->firstOrFail();

        // Paid order
        $paidOrder = Order::create([
            'order_number' => 'KR-TEST-PAID-001',
            'user_id' => $customer->id,
            'total_price' => 50000,
            'payment_method' => PaymentMethod::Cashier,
            'payment_status' => PaymentStatus::Paid,
            'order_status' => OrderStatus::Completed,
            'paid_at' => now(),
            'completed_at' => now(),
        ]);
        $paidOrder->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 25000,
            'quantity' => 2,
            'subtotal' => 50000,
        ]);

        // Unpaid order (MUST NOT be included in revenue)
        Order::create([
            'order_number' => 'KR-TEST-UNPAID-001',
            'user_id' => $customer->id,
            'total_price' => 99999,
            'payment_method' => PaymentMethod::Online,
            'payment_status' => PaymentStatus::Pending,
            'order_status' => OrderStatus::Pending,
        ]);

        $reportRes = $this->actingAs($admin)->get(route('admin.reports.index', ['period' => 'monthly']));
        $reportRes->assertOk()
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 99.999');

        // Excel export returns XLSX zip signature (PK)
        $excelRes = $this->actingAs($admin)->get(route('admin.reports.export.excel', ['period' => 'monthly']));
        $excelRes->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelRes->headers->get('Content-Type'));
        $excelBytes = $excelRes->streamedContent();
        $this->assertStringStartsWith('PK', $excelBytes);

        // PDF export returns PDF magic header
        $pdfRes = $this->actingAs($admin)->get(route('admin.reports.export.pdf', ['period' => 'monthly']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', (string) $pdfRes->getContent());
    }

    public function test_admin_settings_users_and_activity_logs_exclude_manual_qris(): void
    {
        $admin = $this->getSeededAdmin();
        $customer = $this->createCustomer();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Menunggu Pembayaran Midtrans');
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk()->assertSee('Riwayat Pembayaran');
        $this->actingAs($admin)->get(route('admin.activity-logs.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($customer->email);

        // Admin settings page must NOT show manual QRIS upload or bank account fields
        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Informasi Umum Coffee Shop')
            ->assertDontSee('name="qris_image"', false)
            ->assertDontSee('QRIS ShopeePay')
            ->assertDontSee('bank_account_number');

        // Admin cannot disable self
        $this->actingAs($admin)->patch(route('admin.users.toggle', $admin))->assertSessionHas('error');

        // Update store settings; legacy payment keys cannot be injected via settings update
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => [
                'shop_name' => 'Kopi Rahasia Nusantara',
                'qris_enabled' => '1',
                'qris_payload' => 'INJECTED-QRIS',
            ],
        ])->assertRedirect();

        $this->assertSame('Kopi Rahasia Nusantara', Setting::getValue('shop_name'));
        $this->assertNull(Setting::getValue('qris_payload'));
        $this->assertNull(Setting::getValue('qris_enabled'));
    }

    public function test_customer_order_history_isolation_profile_and_inactive_login_guard(): void
    {
        $alice = $this->createCustomer('alice@example.test', 'alice123');
        $bob = $this->createCustomer('bob@example.test', 'bob123');
        $product = Product::query()->firstOrFail();

        $this->actingAs($alice)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($alice)->post(route('checkout.store'), ['payment_method' => 'cashier']);
        $aliceOrder = Order::query()->where('user_id', $alice->id)->firstOrFail();

        $this->actingAs($bob)->post(route('cart.store', $product), ['quantity' => 2]);
        $this->actingAs($bob)->post(route('checkout.store'), ['payment_method' => 'cashier']);
        $bobOrder = Order::query()->where('user_id', $bob->id)->firstOrFail();

        // Bob only sees Bob's order in history
        $this->actingAs($bob)->get(route('orders.index'))
            ->assertOk()
            ->assertSee($bobOrder->order_number)
            ->assertDontSee($aliceOrder->order_number);

        // Update profile & password
        $this->actingAs($bob)->put(route('profile.update'), [
            'name' => 'Bob Kopi Baru',
            'phone' => '08111111111',
        ])->assertRedirect();
        $this->assertSame('Bob Kopi Baru', $bob->fresh()->name);

        $this->actingAs($bob)->put(route('profile.password'), [
            'current_password' => 'salah123',
            'password' => 'baru1234',
            'password_confirmation' => 'baru1234',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($bob)->put(route('profile.password'), [
            'current_password' => 'bob123',
            'password' => 'baru1234',
            'password_confirmation' => 'baru1234',
        ])->assertRedirect();

        // Inactive user cannot login
        $bob->is_active = false;
        $bob->save();
        auth()->logout();

        $this->post('/login', [
            'email' => 'bob@example.test',
            'password' => 'baru1234',
        ])->assertSessionHasErrors('email');
    }

    public function test_firebase_import_command_supports_dry_run_and_idempotent_import(): void
    {
        $tmpDir = storage_path('framework/testing/firebase_'.Str::random(6));
        mkdir($tmpDir, 0777, true);

        $usersJson = $tmpDir.'/users.json';
        $productsJson = $tmpDir.'/products.json';
        $ordersJson = $tmpDir.'/orders.json';

        file_put_contents($usersJson, json_encode([
            'fb_user_1' => ['name' => 'Migrated User', 'email' => 'migrated@example.test', 'role' => 'customer'],
        ]));
        file_put_contents($productsJson, json_encode([
            'fb_prod_1' => ['name' => 'Migrated Latte', 'price' => 27000, 'description' => 'From Firestore', 'imageUrl' => 'assets/images/latte.png'],
        ]));
        file_put_contents($ordersJson, json_encode([
            'fb_ord_1' => [
                'userId' => 'fb_user_1',
                'totalPrice' => 54000,
                'paymentMethod' => 'cashier',
                'paymentStatus' => 'paid',
                'status' => 'completed',
                'createdAt' => ['_seconds' => time()],
                'items' => [
                    ['productId' => 'fb_prod_1', 'productName' => 'Migrated Latte', 'quantity' => 2, 'productPrice' => 27000],
                ],
            ],
        ]));

        try {
            // Dry run must leave DB untouched
            $this->artisan('firebase:import', [
                '--users' => $usersJson,
                '--products' => $productsJson,
                '--orders' => $ordersJson,
                '--dry-run' => true,
            ])->assertExitCode(0);

            $this->assertDatabaseMissing('users', ['legacy_firebase_uid' => 'fb_user_1']);
            $this->assertDatabaseMissing('products', ['legacy_firebase_id' => 'fb_prod_1']);
            $this->assertDatabaseMissing('orders', ['legacy_firebase_id' => 'fb_ord_1']);

            // Real import runs cleanly
            $this->artisan('firebase:import', [
                '--users' => $usersJson,
                '--products' => $productsJson,
                '--orders' => $ordersJson,
            ])->assertExitCode(0);

            $user = User::query()->where('legacy_firebase_uid', 'fb_user_1')->firstOrFail();
            $this->assertTrue($user->password_reset_required);
            $this->assertDatabaseHas('products', ['legacy_firebase_id' => 'fb_prod_1']);
            $this->assertDatabaseHas('orders', ['legacy_firebase_id' => 'fb_ord_1', 'user_id' => $user->id]);

            // Re-running import must NOT duplicate orders
            $this->artisan('firebase:import', [
                '--users' => $usersJson,
                '--products' => $productsJson,
                '--orders' => $ordersJson,
            ])->assertExitCode(0);

            $this->assertSame(1, Order::query()->where('legacy_firebase_id', 'fb_ord_1')->count());
        } finally {
            @unlink($usersJson);
            @unlink($productsJson);
            @unlink($ordersJson);
            @rmdir($tmpDir);
        }
    }
}
