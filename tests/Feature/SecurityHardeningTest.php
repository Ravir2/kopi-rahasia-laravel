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
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'fake-server-key-for-security-test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        config([
            'midtrans.is_production' => false,
            'midtrans.merchant_id' => 'G000000000',
            'midtrans.client_key' => 'fake-client-key-for-security-test',
            'midtrans.server_key' => $this->serverKey,
            'midtrans.verify_status_on_webhook' => true,
        ]);
    }

    private function createCustomer(string $email = 'sec-customer@example.test', string $password = 'StrongPass123'): User
    {
        $user = new User([
            'name' => 'Sec Customer',
            'email' => $email,
            'password' => $password,
        ]);
        $user->assignRole(UserRole::Customer);
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function createAdmin(string $email = 'sec-admin2@example.test', string $password = 'StrongAdmin123'): User
    {
        $user = new User([
            'name' => 'Second Admin',
            'email' => $email,
            'password' => $password,
        ]);
        $user->assignRole(UserRole::Admin);
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function getSeededAdmin(): User
    {
        return User::query()->where('role', UserRole::Admin->value)->firstOrFail();
    }

    public function test_security_headers_are_present_and_hsts_only_on_https(): void
    {
        $res = $this->get('/');
        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->assertHeaderMissing('Strict-Transport-Security');

        $csp = (string) $res->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString('https://app.sandbox.midtrans.com', $csp);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $csp);

        $httpsRes = $this->get('https://localhost/');
        $httpsRes->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_admin_seeder_fails_closed_without_strong_env_password(): void
    {
        User::query()->where('role', UserRole::Admin->value)->delete();

        config(['kopi.admin.password' => '']);
        $this->expectException(\RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }

    public function test_excel_export_neutralizes_formula_injection(): void
    {
        $admin = $this->getSeededAdmin();
        $evilUser = $this->createCustomer('formula@example.test');
        $evilUser->update(['name' => '=1+1']);

        $product = Product::query()->firstOrFail();
        $product->update(['name' => '+CMD_PRODUCT']);

        $order = Order::create([
            'order_number' => 'KR-SEC-EXCEL-001',
            'user_id' => $evilUser->id,
            'total_price' => 25000,
            'payment_method' => PaymentMethod::Cashier,
            'payment_status' => PaymentStatus::Paid,
            'order_status' => OrderStatus::Completed,
            'paid_at' => now(),
            'completed_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export.excel', ['period' => 'monthly']));
        $response->assertOk();
        $xlsxBytes = $response->streamedContent();

        $tmpFile = tempnam(sys_get_temp_dir(), 'kr_xlsx_');
        file_put_contents($tmpFile, $xlsxBytes);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $customerCell = $spreadsheet->getSheet(0)->getCell('D8');
            $productCell = $spreadsheet->getSheet(1)->getCell('B4');

            $this->assertSame(DataType::TYPE_STRING, $customerCell->getDataType());
            $this->assertSame("'=1+1", $customerCell->getValue());
            $this->assertSame(DataType::TYPE_STRING, $productCell->getDataType());
            $this->assertSame("'+CMD_PRODUCT", $productCell->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_failed_login_rate_limit_and_forbidden_access_are_logged_without_passwords(): void
    {
        $customer = $this->createCustomer('logtest@example.test', 'SuperSecret99');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $customer->email,
                'password' => 'WrongPass999',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt triggers login throttle
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'WrongPass999',
        ])->assertSessionHasErrors('email');

        $this->assertGreaterThanOrEqual(5, ActivityLog::query()->where('action', 'auth.login_failed')->count());
        $this->assertSame(1, ActivityLog::query()->where('action', 'auth.login_throttled')->count());

        // Customer probing admin route produces security.forbidden log
        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'security.forbidden',
            'user_id' => $customer->id,
        ]);

        // Passwords MUST never appear in activity_logs
        $allDescriptions = ActivityLog::query()->pluck('description')->implode(' ');
        $allProps = ActivityLog::query()->pluck('properties')->map(fn ($p) => json_encode($p))->implode(' ');
        $this->assertStringNotContainsString('WrongPass999', $allDescriptions.$allProps);
        $this->assertStringNotContainsString('SuperSecret99', $allDescriptions.$allProps);
    }

    public function test_password_policy_requires_8_chars_and_rotates_token_and_revokes_other_sessions(): void
    {
        // Registration rejects < 8 chars and invalid phone
        $this->post('/register', [
            'name' => 'Short Pass',
            'email' => 'short@example.test',
            'phone' => 'abc<script>',
            'password' => '123456',
            'password_confirmation' => '123456',
        ])->assertSessionHasErrors(['password', 'phone']);

        $user = $this->createCustomer('pwchange@example.test', 'OldPass123');
        $user->forceFill(['remember_token' => 'old-remember-token-xyz'])->save();

        // Simulate database session store with another active device session
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'other-device-session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'OtherBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Password change rejects < 8 chars
        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'OldPass123',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertSessionHasErrors('password');

        // Valid password change rotates remember_token and deletes other DB session
        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'OldPass123',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertRedirect();

        $this->assertNotSame('old-remember-token-xyz', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-id']);
    }

    public function test_admin_guards_last_active_admin_and_revokes_token_on_deactivate_or_demote(): void
    {
        $admin1 = $this->getSeededAdmin();
        $admin2 = $this->createAdmin('admin2@example.test');
        $admin2->forceFill(['remember_token' => 'admin2-token-abc'])->save();

        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'admin2-session',
            'user_id' => $admin2->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'AdminBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Demoting admin2 while admin1 stays active succeeds and revokes admin2 session/token
        $this->actingAs($admin1)->patch(route('admin.users.role', $admin2), [
            'role' => UserRole::Customer->value,
        ])->assertRedirect();

        $this->assertSame(UserRole::Customer, $admin2->fresh()->role);
        $this->assertNotSame('admin2-token-abc', $admin2->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'admin2-session']);

        // Deactivating admin2 revokes remember_token
        $prevToken = $admin2->fresh()->remember_token;
        $this->actingAs($admin1)->patch(route('admin.users.toggle', $admin2))->assertRedirect();
        $this->assertFalse($admin2->fresh()->is_active);
        $this->assertNotSame($prevToken, $admin2->fresh()->remember_token);
    }

    public function test_storage_local_signed_routes_are_disabled_and_chartjs_has_sri(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));

        $admin = $this->getSeededAdmin();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF"', false)
            ->assertSee('crossorigin="anonymous"', false);

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF"', false)
            ->assertSee('crossorigin="anonymous"', false);
    }

    public function test_midtrans_rejects_bad_redirect_url_wrong_currency_mismatched_order_id_and_logs_stale_paid(): void
    {
        $remote = [];
        $fakeRedirect = 'javascript:alert(1)';
        $this->app->instance(MidtransGateway::class, new class($remote, $fakeRedirect) implements MidtransGateway
        {
            public function __construct(
                private array &$remote,
                private string &$fakeRedirect
            ) {}

            public function createSnapTransaction(array $params): object
            {
                return (object) [
                    'token' => 'snap-token-sec-'.Str::random(6),
                    'redirect_url' => $this->fakeRedirect,
                ];
            }

            public function transactionStatus(string $orderId): array
            {
                return $this->remote;
            }
        });

        $customer = $this->createCustomer('midtrans-sec@example.test');
        $product = Product::query()->firstOrFail();

        $this->actingAs($customer)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'midtrans']);
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();
        $origOrderId = $order->midtrans_order_id;
        $gross = number_format((float) $order->total_price, 2, '.', '');

        // Dangerous redirect_url rejected and never rendered
        $this->assertNull($order->midtrans_redirect_url);
        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false);

        $sig = fn (string $oid, string $code) => hash('sha512', $oid.$code.$gross.$this->serverKey);

        // Wrong remote order_id rejected (422)
        $remote = [
            'order_id' => 'SOME-OTHER-ORDER',
            'transaction_id' => 'tx-wrong-oid',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'currency' => 'IDR',
        ];
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $origOrderId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $sig($origOrderId, '200'),
        ])->assertStatus(422);

        // Non-IDR currency rejected (422)
        $remote = [
            'order_id' => $origOrderId,
            'transaction_id' => 'tx-usd',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'currency' => 'USD',
        ];
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $origOrderId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $sig($origOrderId, '200'),
        ])->assertStatus(422);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // Expire original attempt, retry to create new midtrans_order_id, then settle old attempt -> logs reconciliation alert
        $remote = [
            'order_id' => $origOrderId,
            'transaction_id' => 'tx-exp-sec',
            'status_code' => '202',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'currency' => 'IDR',
        ];
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $origOrderId,
            'status_code' => '202',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'signature_key' => $sig($origOrderId, '202'),
        ])->assertOk();

        $fakeRedirect = 'https://app.sandbox.midtrans.com/snap/v2/vtweb/safe-token';
        $this->actingAs($customer)->post(route('orders.midtrans.snap', $order))->assertRedirect();
        $order->refresh();
        $this->assertSame($fakeRedirect, $order->midtrans_redirect_url);
        $this->assertNotSame($origOrderId, $order->midtrans_order_id);

        // Settlement arrives for superseded original attempt -> marked paid AND logged as webhook_stale_paid_attempt
        $remote = [
            'order_id' => $origOrderId,
            'transaction_id' => 'tx-late-settled',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'currency' => 'IDR',
        ];
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $origOrderId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $sig($origOrderId, '200'),
        ])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertTrue(
            ActivityLog::query()
                ->where('action', 'midtrans.status_updated')
                ->where('description', 'like', '%webhook_stale_paid_attempt%')
                ->exists()
        );
    }
}
