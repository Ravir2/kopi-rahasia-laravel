<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Midtrans = 'midtrans';
    case Online = 'online';
    case Cashier = 'cashier';

    public function label(): string
    {
        return match ($this) {
            self::Midtrans => 'QRIS Midtrans (Snap)',
            self::Online => 'QRIS Manual (Legacy)',
            self::Cashier => 'Bayar di Kasir',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Midtrans => 'QRIS Midtrans',
            self::Online => 'QRIS Manual (Legacy)',
            self::Cashier => 'Kasir',
        };
    }

    public function isLegacy(): bool
    {
        return $this === self::Online;
    }

    /**
     * Payment methods available for new customer checkouts.
     *
     * @return list<self>
     */
    public static function availableForCheckout(): array
    {
        return [
            self::Midtrans,
            self::Cashier,
        ];
    }
}
