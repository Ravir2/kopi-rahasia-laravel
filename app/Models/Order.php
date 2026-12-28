<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'legacy_firebase_id',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'midtrans_payment_type',
        'midtrans_transaction_status',
        'midtrans_fraud_status',
        'midtrans_snap_token',
        'midtrans_redirect_url',
        'midtrans_gross_amount',
        'midtrans_expired_at',
        'midtrans_payload',
        'midtrans_notified_at',
        'user_id',
        'total_price',
        'payment_method',
        'payment_status',
        'order_status',
        'notes',
        'admin_notes',
        'paid_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'midtrans_gross_amount' => 'decimal:2',
            'midtrans_expired_at' => 'datetime',
            'midtrans_notified_at' => 'datetime',
            'midtrans_payload' => 'array',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'order_status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function paymentProofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest();
    }

    public function latestPaymentProof(): HasOne
    {
        return $this->hasOne(PaymentProof::class)->latestOfMany();
    }

    public function isMidtrans(): bool
    {
        return $this->payment_method === PaymentMethod::Midtrans;
    }

    public function canPayWithMidtrans(): bool
    {
        return $this->payment_method === PaymentMethod::Midtrans
            && $this->payment_status !== PaymentStatus::Paid
            && $this->order_status !== OrderStatus::Cancelled;
    }

    public function canRetryMidtrans(): bool
    {
        return $this->canPayWithMidtrans()
            && in_array($this->midtrans_transaction_status, ['expire', 'cancel', 'deny'], true);
    }

    public function canCancelByCustomer(): bool
    {
        return $this->order_status === OrderStatus::Pending
            && $this->payment_status !== PaymentStatus::Paid;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function midtransStatusMessage(): ?string
    {
        if (! $this->isMidtrans()) {
            return null;
        }

        return match ($this->midtrans_transaction_status) {
            'settlement' => 'Pembayaran QRIS Midtrans telah berhasil diverifikasi.',
            'capture' => match ($this->midtrans_fraud_status) {
                'challenge' => 'Pembayaran sedang ditinjau oleh sistem keamanan Midtrans (challenge).',
                'deny' => 'Transaksi pembayaran ditolak oleh sistem keamanan penyedia pembayaran. Silakan buat transaksi pembayaran baru.',
                default => 'Pembayaran melalui Midtrans berhasil diverifikasi.',
            },
            'pending' => 'Pembayaran belum diselesaikan. Silakan klik "Lanjutkan Pembayaran" untuk membayar QRIS melalui halaman Midtrans.',
            'expire' => 'Batas waktu pembayaran Midtrans telah kedaluwarsa. Anda dapat membuat transaksi pembayaran baru.',
            'cancel' => 'Transaksi pembayaran Midtrans telah dibatalkan. Anda dapat membuat transaksi pembayaran baru.',
            'deny' => 'Transaksi pembayaran ditolak oleh penyedia pembayaran. Silakan buat transaksi pembayaran baru.',
            default => $this->payment_status === PaymentStatus::Pending
                ? 'Menunggu pembayaran melalui halaman Midtrans Snap.'
                : null,
        };
    }

    public function midtransPaymentTypeLabel(): ?string
    {
        if (! $this->midtrans_payment_type) {
            return null;
        }

        return match (strtolower($this->midtrans_payment_type)) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'bank_transfer' => 'Virtual Account / Bank Transfer',
            'echannel' => 'Mandiri Bill Payment',
            'permata' => 'Permata Virtual Account',
            'credit_card' => 'Kartu Kredit / Debit',
            'cstore' => 'Gerai Retail (Indomaret / Alfamart)',
            default => strtoupper(str_replace('_', ' ', $this->midtrans_payment_type)),
        };
    }
}
