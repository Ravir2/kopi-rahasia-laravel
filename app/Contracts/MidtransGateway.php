<?php

namespace App\Contracts;

interface MidtransGateway
{
    /**
     * Creates a Midtrans Snap transaction using the SDK.
     *
     * @param  array<string, mixed>  $params
     * @return object{token: string, redirect_url: string}
     */
    public function createSnapTransaction(array $params): object;

    /**
     * Retrieves authoritative transaction status from Midtrans API.
     *
     * @return array<string, mixed>
     */
    public function transactionStatus(string $orderId): array;
}
