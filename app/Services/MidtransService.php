<?php

namespace App\Services;

use App\Contracts\MidtransGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransService
{
    public function __construct(
        private readonly MidtransGateway $gateway,
        private readonly ActivityLogger $logger
    ) {}

    public function isConfigured(): bool
    {
        return trim((string) config('midtrans.server_key', '')) !== ''
            && trim((string) config('midtrans.client_key', '')) !== '';
    }

    public function createSnapTransaction(Order $order, bool $forceNew = false): Order
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages([
                'payment_method' => 'Konfigurasi Midtrans Sandbox belum lengkap pada file .env.',
            ]);
        }

        if ($order->payment_method !== PaymentMethod::Midtrans) {
            throw ValidationException::withMessages([
                'midtrans' => 'Pesanan ini tidak menggunakan metode pembayaran Midtrans.',
            ]);
        }

        if ($order->isPaid()) {
            throw ValidationException::withMessages([
                'midtrans' => 'Pesanan ini sudah terverifikasi lunas.',
            ]);
        }

        if ($order->order_status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages([
                'midtrans' => 'Pesanan yang telah dibatalkan tidak dapat dibayar.',
            ]);
        }

        if (! $forceNew && filled($order->midtrans_snap_token) && ! $order->canRetryMidtrans()) {
            return $order;
        }

        $order->loadMissing(['user', 'items']);

        $midtransOrderId = $forceNew || filled($order->midtrans_order_id)
            ? $this->generateUniqueMidtransOrderId($order->order_number)
            : $order->order_number;

        $grossAmount = (int) round((float) $order->total_price);
        if ($grossAmount < 1) {
            throw ValidationException::withMessages([
                'midtrans' => 'Total nominal pesanan tidak valid untuk transaksi Midtrans.',
            ]);
        }

        $itemDetails = [];
        $itemsSum = 0;
        foreach ($order->items as $item) {
            $unitPrice = (int) round((float) $item->product_price);
            $qty = max(1, (int) $item->quantity);
            $itemsSum += $unitPrice * $qty;

            $itemDetails[] = [
                'id' => (string) ($item->product_id ?? $item->id),
                'price' => $unitPrice,
                'quantity' => $qty,
                'name' => Str::limit($item->product_name, 50, ''),
            ];
        }

        if ($itemsSum !== $grossAmount) {
            $itemDetails = [[
                'id' => 'ORDER-'.$order->id,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => Str::limit('Pesanan '.$order->order_number, 50, ''),
            ]];
        }

        $params = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => Str::limit($order->user?->name ?? 'Pelanggan', 50, ''),
                'email' => $order->user?->email ?? '',
                'phone' => $order->user?->phone ?? '',
            ],
        ];

        $enabledPayments = config('midtrans.enabled_payments', []);
        if (! empty($enabledPayments)) {
            $params['enabled_payments'] = $enabledPayments;
        }

        $snapResponse = $this->gateway->createSnapTransaction($params);

        $token = (string) ($snapResponse->token ?? '');
        $redirectUrl = $this->sanitizeRedirectUrl((string) ($snapResponse->redirect_url ?? ''));

        if ($token === '') {
            throw new \RuntimeException('Midtrans Snap tidak mengembalikan token transaksi.');
        }

        return DB::transaction(function () use ($order, $midtransOrderId, $token, $redirectUrl, $grossAmount, $forceNew): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            // Protect against a concurrent webhook settling or admin cancelling while Snap API was in flight.
            if ($locked->isPaid() || $locked->order_status === OrderStatus::Cancelled) {
                return $locked->fresh(['items', 'user']);
            }

            $locked->update([
                'midtrans_order_id' => $midtransOrderId,
                'midtrans_snap_token' => $token,
                'midtrans_redirect_url' => $redirectUrl ?: null,
                'midtrans_gross_amount' => $grossAmount,
                'midtrans_transaction_status' => 'pending',
                'midtrans_fraud_status' => null,
                'midtrans_expired_at' => null,
                'payment_status' => PaymentStatus::Pending,
            ]);

            $this->logger->log(
                action: $forceNew ? 'midtrans.snap_regenerated' : 'midtrans.snap_created',
                description: "Transaksi Midtrans Snap dibuat untuk pesanan {$locked->order_number} ({$midtransOrderId}).",
                subject: $locked,
                properties: [
                    'midtrans_order_id' => $midtransOrderId,
                    'gross_amount' => $grossAmount,
                ],
                userId: auth()->id() ?? $locked->user_id
            );

            return $locked->fresh(['items', 'user']);
        });
    }

    /**
     * Official Midtrans SHA-512 signature verification using constant-time comparison.
     * Formula: sha512(order_id + status_code + gross_amount + server_key)
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key', '');
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;

        if (
            $serverKey === ''
            || ! is_scalar($orderId)
            || ! is_scalar($statusCode)
            || ! is_scalar($grossAmount)
            || ! is_string($signatureKey)
        ) {
            return false;
        }

        $orderId = (string) $orderId;
        $statusCode = (string) $statusCode;
        $grossAmount = (string) $grossAmount;

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, strtolower($signatureKey));
    }

    /**
     * Handles Midtrans server-to-server webhook notification safely and idempotently.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status_code: int, message: string, idempotent?: bool, order_number?: string}
     */
    public function handleNotification(array $payload): array
    {
        if (! $this->verifySignature($payload)) {
            Log::warning('Midtrans webhook rejected: invalid signature.', [
                'order_id' => is_scalar($payload['order_id'] ?? null) ? (string) $payload['order_id'] : null,
                'status_code' => is_scalar($payload['status_code'] ?? null) ? (string) $payload['status_code'] : null,
            ]);

            return [
                'ok' => false,
                'status_code' => 403,
                'message' => 'Signature tidak valid.',
            ];
        }

        $midtransOrderId = (string) ($payload['order_id'] ?? '');
        $order = Order::query()
            ->where('midtrans_order_id', $midtransOrderId)
            ->orWhere('order_number', $midtransOrderId)
            ->first();

        if (! $order) {
            return [
                'ok' => false,
                'status_code' => 404,
                'message' => 'Pesanan tidak ditemukan.',
            ];
        }

        if (! $order->isMidtrans()) {
            Log::warning('Midtrans webhook rejected: order is not a Midtrans order.', [
                'order_number' => $order->order_number,
                'payment_method' => $order->payment_method->value,
            ]);

            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Pesanan tidak menggunakan metode pembayaran Midtrans.',
            ];
        }

        $authoritative = $payload;
        if (config('midtrans.verify_status_on_webhook', true)) {
            try {
                $remote = $this->gateway->transactionStatus($midtransOrderId);
            } catch (\Throwable $e) {
                Log::warning('Midtrans webhook deferred: failed verifying transaction status via API.', [
                    'order_number' => $order->order_number,
                    'midtrans_order_id' => $midtransOrderId,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'ok' => false,
                    'status_code' => 503,
                    'message' => 'Gagal memverifikasi status transaksi ke server Midtrans. Silakan coba ulang.',
                ];
            }

            if (
                empty($remote)
                || ! isset($remote['transaction_status'])
                || trim((string) $remote['transaction_status']) === ''
                || ! isset($remote['gross_amount'])
            ) {
                Log::warning('Midtrans webhook rejected: incomplete API status response.', [
                    'order_number' => $order->order_number,
                    'midtrans_order_id' => $midtransOrderId,
                ]);

                return [
                    'ok' => false,
                    'status_code' => 502,
                    'message' => 'Respons verifikasi status dari Midtrans tidak lengkap.',
                ];
            }

            $authoritative = array_merge($payload, $remote);

            if (isset($remote['order_id']) && (string) $remote['order_id'] !== $midtransOrderId) {
                Log::warning('Midtrans webhook rejected: remote order_id mismatch.', [
                    'order_number' => $order->order_number,
                    'expected_midtrans_order_id' => $midtransOrderId,
                    'remote_order_id' => is_scalar($remote['order_id']) ? (string) $remote['order_id'] : null,
                ]);

                return [
                    'ok' => false,
                    'status_code' => 422,
                    'message' => 'ID transaksi Midtrans tidak cocok.',
                ];
            }
        }

        if (isset($authoritative['currency']) && strtoupper(trim((string) $authoritative['currency'])) !== 'IDR') {
            Log::warning('Midtrans webhook rejected: unexpected currency.', [
                'order_number' => $order->order_number,
                'currency' => is_scalar($authoritative['currency']) ? (string) $authoritative['currency'] : null,
            ]);

            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Mata uang transaksi Midtrans tidak sesuai (wajib IDR).',
            ];
        }

        if (! isset($authoritative['gross_amount']) || ! is_numeric($authoritative['gross_amount'])) {
            Log::warning('Midtrans webhook rejected: missing gross amount.', [
                'order_number' => $order->order_number,
            ]);

            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Nominal transaksi Midtrans tidak tersedia.',
            ];
        }

        $reportedGross = (float) $authoritative['gross_amount'];
        $expectedGross = (float) $order->total_price;
        if (abs($reportedGross - $expectedGross) > 0.01) {
            Log::warning('Midtrans webhook rejected: gross amount mismatch.', [
                'order_number' => $order->order_number,
                'expected' => $expectedGross,
                'received' => $reportedGross,
            ]);

            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Nominal transaksi tidak sesuai dengan total pesanan.',
            ];
        }

        // Ignore stale non-paid notifications for superseded retry order IDs.
        $incomingTxStatus = strtolower(trim((string) ($authoritative['transaction_status'] ?? '')));
        $incomingFraudStatus = strtolower(trim((string) ($authoritative['fraud_status'] ?? '')));
        $incomingMapped = $this->mapPaymentStatus($incomingTxStatus, $incomingFraudStatus);

        if (
            filled($order->midtrans_order_id)
            && $order->midtrans_order_id !== $midtransOrderId
            && $incomingMapped !== PaymentStatus::Paid
        ) {
            Log::info('Midtrans webhook ignored: stale attempt notification.', [
                'order_number' => $order->order_number,
                'current_midtrans_order_id' => $order->midtrans_order_id,
                'received_midtrans_order_id' => $midtransOrderId,
                'transaction_status' => $incomingTxStatus,
            ]);

            return [
                'ok' => true,
                'status_code' => 200,
                'message' => 'Notifikasi percobaan transaksi lama diabaikan.',
                'idempotent' => true,
                'order_number' => $order->order_number,
            ];
        }

        $isStalePaidAttempt = filled($order->midtrans_order_id)
            && $order->midtrans_order_id !== $midtransOrderId
            && $incomingMapped === PaymentStatus::Paid;

        if ($isStalePaidAttempt) {
            Log::warning('Midtrans reconciliation alert: settlement received for superseded retry attempt.', [
                'order_number' => $order->order_number,
                'current_midtrans_order_id' => $order->midtrans_order_id,
                'paid_midtrans_order_id' => $midtransOrderId,
                'transaction_id' => $authoritative['transaction_id'] ?? null,
            ]);
        }

        $result = $this->applyStatusUpdate($order, $authoritative, $isStalePaidAttempt ? 'webhook_stale_paid_attempt' : 'webhook');

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => $result['idempotent']
                ? 'Notifikasi sudah diproses sebelumnya (idempotent).'
                : 'Status pembayaran berhasil diperbarui.',
            'idempotent' => $result['idempotent'],
            'order_number' => $order->order_number,
        ];
    }

    /**
     * Queries Midtrans Transaction::status() directly on the backend.
     * Useful when developing locally without a public webhook tunnel or reconciling pending orders.
     */
    public function syncOrderStatus(Order $order, ?User $actor = null): array
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages([
                'midtrans' => 'Konfigurasi Midtrans Sandbox belum lengkap pada file .env.',
            ]);
        }

        if (! $order->isMidtrans()) {
            throw ValidationException::withMessages([
                'midtrans' => 'Pesanan ini tidak menggunakan metode pembayaran Midtrans.',
            ]);
        }

        if (blank($order->midtrans_order_id)) {
            throw ValidationException::withMessages([
                'midtrans' => 'Transaksi Midtrans belum dibuat untuk pesanan ini.',
            ]);
        }

        $remote = $this->gateway->transactionStatus((string) $order->midtrans_order_id);

        if (
            empty($remote)
            || ! isset($remote['transaction_status'])
            || trim((string) $remote['transaction_status']) === ''
            || ! isset($remote['gross_amount'])
            || ! is_numeric($remote['gross_amount'])
        ) {
            throw ValidationException::withMessages([
                'midtrans' => 'Respons status dari Midtrans belum lengkap. Silakan coba beberapa saat lagi.',
            ]);
        }

        if (isset($remote['order_id']) && (string) $remote['order_id'] !== (string) $order->midtrans_order_id) {
            throw ValidationException::withMessages([
                'midtrans' => 'ID transaksi dari Midtrans tidak cocok dengan pesanan ini.',
            ]);
        }

        if (isset($remote['currency']) && strtoupper(trim((string) $remote['currency'])) !== 'IDR') {
            throw ValidationException::withMessages([
                'midtrans' => 'Mata uang transaksi dari Midtrans tidak sesuai (wajib IDR).',
            ]);
        }

        $reportedGross = (float) $remote['gross_amount'];
        if (abs($reportedGross - (float) $order->total_price) > 0.01) {
            throw ValidationException::withMessages([
                'midtrans' => 'Nominal dari Midtrans tidak cocok dengan total pesanan database.',
            ]);
        }

        return $this->applyStatusUpdate($order, $remote, 'manual_sync', $actor?->id);
    }

    /**
     * Maps Midtrans transaction_status & fraud_status to internal PaymentStatus WITHOUT altering order_status.
     *
     * @param  array<string, mixed>  $data
     * @return array{order: Order, idempotent: bool}
     */
    private function applyStatusUpdate(Order $order, array $data, string $source, ?int $actorUserId = null): array
    {
        $txStatus = strtolower(trim((string) ($data['transaction_status'] ?? '')));
        $fraudStatus = strtolower(trim((string) ($data['fraud_status'] ?? '')));
        $paymentType = isset($data['payment_type']) ? strtolower(trim((string) $data['payment_type'])) : null;
        $txId = isset($data['transaction_id']) ? (string) $data['transaction_id'] : null;
        $expiryTime = $this->parseDate($data['expiry_time'] ?? null);
        $settlementTime = $this->parseDate($data['settlement_time'] ?? null);
        $sanitizedPayload = $this->sanitizePayload($data);

        return DB::transaction(function () use ($order, $txStatus, $fraudStatus, $paymentType, $txId, $expiryTime, $settlementTime, $sanitizedPayload, $source, $actorUserId): array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            $mappedPaymentStatus = $this->mapPaymentStatus($txStatus, $fraudStatus);

            // Never downgrade an already-paid order due to late/duplicate notifications.
            if ($locked->payment_status === PaymentStatus::Paid && $mappedPaymentStatus !== PaymentStatus::Paid) {
                $locked->update([
                    'midtrans_notified_at' => now(),
                ]);

                return ['order' => $locked, 'idempotent' => true];
            }

            $isDuplicate = $locked->midtrans_transaction_status === $txStatus
                && $locked->midtrans_fraud_status === ($fraudStatus !== '' ? $fraudStatus : null)
                && $locked->payment_status === $mappedPaymentStatus
                && $locked->midtrans_transaction_id === ($txId ?: $locked->midtrans_transaction_id);

            if ($isDuplicate) {
                return ['order' => $locked, 'idempotent' => true];
            }

            $previousPaymentStatus = $locked->payment_status->value;
            $update = [
                'midtrans_transaction_id' => $txId ?: $locked->midtrans_transaction_id,
                'midtrans_payment_type' => $paymentType ?: $locked->midtrans_payment_type,
                'midtrans_transaction_status' => $txStatus !== '' ? $txStatus : $locked->midtrans_transaction_status,
                'midtrans_fraud_status' => $fraudStatus !== '' ? $fraudStatus : null,
                'midtrans_expired_at' => $expiryTime ?? $locked->midtrans_expired_at,
                'midtrans_payload' => $sanitizedPayload,
                'midtrans_notified_at' => now(),
                'payment_status' => $mappedPaymentStatus,
            ];

            if ($mappedPaymentStatus === PaymentStatus::Paid && ! $locked->paid_at) {
                $update['paid_at'] = $settlementTime ?? now();
            }

            $locked->update($update);

            $this->logger->log(
                action: 'midtrans.status_updated',
                description: "Status Midtrans pesanan {$locked->order_number} diperbarui ({$source}): {$txStatus}".($fraudStatus ? " / {$fraudStatus}" : '')." -> payment_status={$mappedPaymentStatus->value}.",
                subject: $locked,
                properties: [
                    'source' => $source,
                    'transaction_id' => $txId,
                    'transaction_status' => $txStatus,
                    'fraud_status' => $fraudStatus ?: null,
                    'payment_type' => $paymentType,
                    'from_payment_status' => $previousPaymentStatus,
                    'to_payment_status' => $mappedPaymentStatus->value,
                ],
                userId: $actorUserId
            );

            return ['order' => $locked->fresh(), 'idempotent' => false];
        });
    }

    public function mapPaymentStatus(string $transactionStatus, string $fraudStatus = ''): PaymentStatus
    {
        return match ($transactionStatus) {
            'settlement' => PaymentStatus::Paid,
            'capture' => match ($fraudStatus) {
                'accept', '' => PaymentStatus::Paid,
                'challenge' => PaymentStatus::Pending,
                'deny' => PaymentStatus::Failed,
                default => PaymentStatus::Pending,
            },
            'pending' => PaymentStatus::Pending,
            'expire', 'cancel', 'deny' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };
    }

    private function generateUniqueMidtransOrderId(string $orderNumber): string
    {
        $suffix = '-R'.now()->format('His').Str::upper(Str::random(3));

        return Str::limit($orderNumber, 50 - strlen($suffix), '').$suffix;
    }

    /**
     * Restricts stored Midtrans redirect URLs strictly to HTTPS official Midtrans hosts.
     */
    private function sanitizeRedirectUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $allowedHosts = ['app.sandbox.midtrans.com', 'app.midtrans.com'];

        if ($scheme !== 'https' || ! in_array($host, $allowedHosts, true)) {
            Log::warning('Midtrans redirect URL rejected by host/scheme allowlist.', [
                'scheme' => $scheme,
                'host' => $host,
            ]);

            return null;
        }

        return $url;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, config('app.timezone', 'Asia/Jakarta'));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $data): array
    {
        $allowedKeys = [
            'order_id',
            'transaction_id',
            'transaction_status',
            'payment_type',
            'fraud_status',
            'status_code',
            'status_message',
            'gross_amount',
            'currency',
            'transaction_time',
            'settlement_time',
            'expiry_time',
            'acquirer',
            'store',
            'va_numbers',
            'permata_va_number',
            'bill_key',
            'biller_code',
        ];

        $clean = [];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $data)) {
                $clean[$key] = $data[$key];
            }
        }

        return $clean;
    }
}
