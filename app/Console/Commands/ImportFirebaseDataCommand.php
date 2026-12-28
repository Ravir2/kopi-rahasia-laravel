<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportFirebaseDataCommand extends Command
{
    protected $signature = 'firebase:import
        {--users= : Path file JSON export collection users}
        {--products= : Path file JSON export collection products}
        {--orders= : Path file JSON export collection orders}
        {--dry-run : Simulasi import tanpa menyimpan perubahan ke MySQL}';

    protected $description = 'Impor data export JSON dari Firebase Firestore (users, products, orders) ke MySQL secara aman dan idempoten.';

    public function handle(): int
    {
        $usersPath = $this->option('users');
        $productsPath = $this->option('products');
        $ordersPath = $this->option('orders');
        $dryRun = (bool) $this->option('dry-run');

        if (! $usersPath && ! $productsPath && ! $ordersPath) {
            $this->warn('Tidak ada file JSON yang ditentukan.');
            $this->line('Contoh penggunaan:');
            $this->line('  php artisan firebase:import --users=storage/app/firebase-import/users.json --products=storage/app/firebase-import/products.json --orders=storage/app/firebase-import/orders.json');
            $this->line('Tambahkan --dry-run untuk simulasi terlebih dahulu.');

            return self::INVALID;
        }

        $stats = [
            'users' => ['source' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'products' => ['source' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'orders' => ['source' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'order_items' => ['source' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
        ];

        $this->info($dryRun ? 'Menjalankan simulasi (DRY RUN)...' : 'Memulai impor data Firebase ke MySQL...');

        try {
            DB::beginTransaction();

            if ($usersPath) {
                $docs = $this->loadJsonDocuments((string) $usersPath, 'users');
                $this->importUsers($docs, $stats['users']);
            }

            if ($productsPath) {
                $docs = $this->loadJsonDocuments((string) $productsPath, 'products');
                $this->importProducts($docs, $stats['products']);
            }

            if ($ordersPath) {
                $docs = $this->loadJsonDocuments((string) $ordersPath, 'orders');
                $this->importOrders($docs, $stats['orders'], $stats['order_items']);
            }

            if ($dryRun) {
                DB::rollBack();
                $this->warn('DRY RUN selesai: seluruh perubahan di-rollback (tidak ada data yang disimpan).');
            } else {
                DB::commit();
                $this->info('Impor selesai dan transaksi berhasil di-commit.');

                app(ActivityLogger::class)->log(
                    action: 'firebase.imported',
                    description: 'Impor data JSON Firebase selesai dijalankan melalui CLI.',
                    properties: $stats,
                    userId: null
                );
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Impor gagal dan seluruh perubahan di-rollback: '.$e->getMessage());

            return self::FAILURE;
        }

        $rows = [];
        foreach ($stats as $entity => $row) {
            $rows[] = [$entity, $row['source'], $row['created'], $row['updated'], $row['skipped']];
        }
        $this->table(['Entitas', 'Sumber', 'Baru', 'Diperbarui', 'Dilewati'], $rows);

        if ($stats['users']['created'] > 0 && ! $dryRun) {
            $this->comment('Catatan Password: Akun baru hasil impor Firebase diberi password acak & flag password_reset_required=true karena hash scrypt Firebase Auth tidak kompatibel langsung dengan bcrypt Laravel.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadJsonDocuments(string $path, string $collectionKey): array
    {
        if (! is_file($path)) {
            throw new \RuntimeException("File JSON tidak ditemukan: {$path}");
        }

        $raw = file_get_contents($path);
        $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new \RuntimeException("Format JSON tidak valid pada file: {$path}");
        }

        // Unwrap {"users": {...}} or {"documents": [...]}
        if (isset($decoded[$collectionKey]) && is_array($decoded[$collectionKey])) {
            $decoded = $decoded[$collectionKey];
        }

        $normalized = [];

        if (array_is_list($decoded)) {
            foreach ($decoded as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $id = (string) ($item['id'] ?? $item['uid'] ?? $item['docId'] ?? "row_{$index}");
                $normalized[$id] = $item;
            }

            return $normalized;
        }

        foreach ($decoded as $key => $item) {
            if (! is_array($item)) {
                continue;
            }
            $normalized[(string) $key] = $item;
        }

        return $normalized;
    }

    /**
     * @param  array<string, array<string, mixed>>  $docs
     * @param  array{source: int, created: int, updated: int, skipped: int}  $stat
     */
    private function importUsers(array $docs, array &$stat): void
    {
        $stat['source'] = count($docs);

        foreach ($docs as $uid => $data) {
            $email = Str::lower(trim((string) ($data['email'] ?? '')));
            if ($email === '') {
                $stat['skipped']++;

                continue;
            }

            $name = trim((string) ($data['name'] ?? $email));
            $roleValue = strtolower(trim((string) ($data['role'] ?? 'customer')));
            $role = $roleValue === 'admin' ? UserRole::Admin : UserRole::Customer;
            $createdAt = $this->parseTimestamp($data['createdAt'] ?? null);

            $user = User::query()
                ->where('legacy_firebase_uid', $uid)
                ->orWhere('email', $email)
                ->first();

            if (! $user) {
                $user = new User([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make(Str::random(40)),
                ]);
                $user->legacy_firebase_uid = $uid;
                $user->assignRole($role);
                $user->password_reset_required = true;
                $user->is_active = true;
                if ($createdAt) {
                    $user->created_at = $createdAt;
                    $user->updated_at = $createdAt;
                }
                $user->save();
                $stat['created']++;
            } else {
                $user->legacy_firebase_uid = $user->legacy_firebase_uid ?: $uid;
                $user->name = $name;
                $user->assignRole($role);
                $user->save();
                $stat['updated']++;
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $docs
     * @param  array{source: int, created: int, updated: int, skipped: int}  $stat
     */
    private function importProducts(array $docs, array &$stat): void
    {
        $stat['source'] = count($docs);

        foreach ($docs as $docId => $data) {
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $stat['skipped']++;

                continue;
            }

            $price = max(0, (float) ($data['price'] ?? 0));
            $description = isset($data['description']) ? (string) $data['description'] : null;
            $rawImagePath = trim((string) ($data['imageUrl'] ?? $data['image_path'] ?? 'assets/images/latte.png'));
            $imagePath = $this->sanitizeImagePath($rawImagePath);
            $category = Str::contains(strtolower($name.' '.$imagePath), ['cake', 'pastry', 'bread'])
                ? 'pastry'
                : 'coffee';

            $existing = Product::withTrashed()->where('legacy_firebase_id', $docId)->first();

            if (! $existing) {
                Product::create([
                    'legacy_firebase_id' => $docId,
                    'name' => $name,
                    'slug' => Product::generateUniqueSlug($name),
                    'category' => $category,
                    'price' => $price,
                    'description' => $description,
                    'image_path' => $imagePath !== '' ? $imagePath : 'assets/images/latte.png',
                    'is_active' => true,
                    'is_featured' => false,
                ]);
                $stat['created']++;
            } else {
                $existing->update([
                    'name' => $name,
                    'price' => $price,
                    'description' => $description,
                    'image_path' => $imagePath !== '' ? $imagePath : $existing->image_path,
                ]);
                $stat['updated']++;
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $docs
     * @param  array{source: int, created: int, updated: int, skipped: int}  $stat
     * @param  array{source: int, created: int, updated: int, skipped: int}  $itemStat
     */
    private function importOrders(array $docs, array &$stat, array &$itemStat): void
    {
        $stat['source'] = count($docs);
        $userMap = User::query()->whereNotNull('legacy_firebase_uid')->pluck('id', 'legacy_firebase_uid')->all();
        $productMap = Product::withTrashed()->whereNotNull('legacy_firebase_id')->pluck('id', 'legacy_firebase_id')->all();

        foreach ($docs as $docId => $data) {
            $legacyUid = (string) ($data['userId'] ?? '');
            $userId = $userMap[$legacyUid] ?? null;

            if (! $userId) {
                $stat['skipped']++;

                continue;
            }

            $existingOrder = Order::query()->where('legacy_firebase_id', $docId)->first();
            $createdAt = $this->parseTimestamp($data['createdAt'] ?? null) ?? now();
            $paymentMethod = PaymentMethod::tryFrom(strtolower((string) ($data['paymentMethod'] ?? 'cashier'))) ?? PaymentMethod::Cashier;
            $paymentStatus = PaymentStatus::tryFrom(strtolower((string) ($data['paymentStatus'] ?? 'pending'))) ?? PaymentStatus::Pending;
            $orderStatus = OrderStatus::tryFrom(strtolower((string) ($data['status'] ?? 'pending'))) ?? OrderStatus::Pending;
            $totalPrice = max(0, (float) ($data['totalPrice'] ?? 0));
            $items = is_array($data['items'] ?? null) ? $data['items'] : [];
            $itemStat['source'] += count($items);

            if (! $existingOrder) {
                $orderNumber = 'KR-LEGACY-'.strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $docId) ?: Str::random(8), 0, 12));
                if (Order::query()->where('order_number', $orderNumber)->exists()) {
                    $orderNumber .= '-'.Str::upper(Str::random(4));
                }

                $order = new Order([
                    'order_number' => $orderNumber,
                    'legacy_firebase_id' => $docId,
                    'user_id' => $userId,
                    'total_price' => $totalPrice,
                    'payment_method' => $paymentMethod,
                    'payment_status' => $paymentStatus,
                    'order_status' => $orderStatus,
                    'paid_at' => $paymentStatus === PaymentStatus::Paid ? $createdAt : null,
                    'completed_at' => $orderStatus === OrderStatus::Completed ? $createdAt : null,
                    'cancelled_at' => $orderStatus === OrderStatus::Cancelled ? $createdAt : null,
                ]);
                $order->created_at = $createdAt;
                $order->updated_at = $createdAt;
                $order->save();

                foreach ($items as $item) {
                    if (! is_array($item)) {
                        $itemStat['skipped']++;

                        continue;
                    }
                    $legacyPid = (string) ($item['productId'] ?? '');
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = max(0, (float) ($item['productPrice'] ?? 0));
                    $order->items()->create([
                        'product_id' => $productMap[$legacyPid] ?? null,
                        'legacy_product_id' => $legacyPid !== '' ? $legacyPid : null,
                        'product_name' => (string) ($item['productName'] ?? 'Produk'),
                        'product_price' => $unitPrice,
                        'quantity' => $qty,
                        'subtotal' => $unitPrice * $qty,
                    ]);
                    $itemStat['created']++;
                }

                $stat['created']++;
            } else {
                $existingOrder->update([
                    'payment_status' => $paymentStatus,
                    'order_status' => $orderStatus,
                    'paid_at' => $paymentStatus === PaymentStatus::Paid ? ($existingOrder->paid_at ?? $createdAt) : $existingOrder->paid_at,
                ]);
                $itemStat['skipped'] += count($items);
                $stat['updated']++;
            }
        }
    }

    private function sanitizeImagePath(string $path): string
    {
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return 'assets/images/latte.png';
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));

            return $scheme === 'https' ? $path : 'assets/images/latte.png';
        }

        return ltrim($path, '/');
    }

    private function parseTimestamp(mixed $value): ?Carbon
    {
        if (is_array($value)) {
            if (isset($value['_seconds'])) {
                return Carbon::createFromTimestamp((int) $value['_seconds']);
            }
            if (isset($value['seconds'])) {
                return Carbon::createFromTimestamp((int) $value['seconds']);
            }
        }

        if (is_numeric($value)) {
            $int = (int) $value;

            return $int > 9999999999
                ? Carbon::createFromTimestampMs($int)
                : Carbon::createFromTimestamp($int);
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
