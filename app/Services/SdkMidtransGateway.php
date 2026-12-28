<?php

namespace App\Services;

use App\Contracts\MidtransGateway;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class SdkMidtransGateway implements MidtransGateway
{
    private function bootConfig(): void
    {
        $serverKey = (string) config('midtrans.server_key', '');
        if ($serverKey === '') {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi pada file .env.');
        }

        Config::$serverKey = $serverKey;
        Config::$clientKey = (string) config('midtrans.client_key', '');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);

        $curlOptions = is_array(Config::$curlOptions) ? Config::$curlOptions : [];
        $curlOptions[CURLOPT_CONNECTTIMEOUT] = 10;
        $curlOptions[CURLOPT_TIMEOUT] = 30;
        $curlOptions[CURLOPT_SSL_VERIFYPEER] = true;
        $curlOptions[CURLOPT_SSL_VERIFYHOST] = 2;
        Config::$curlOptions = $curlOptions;
    }

    public function createSnapTransaction(array $params): object
    {
        $this->bootConfig();

        return Snap::createTransaction($params);
    }

    public function transactionStatus(string $orderId): array
    {
        $this->bootConfig();
        $response = Transaction::status($orderId);

        if (is_array($response)) {
            return $response;
        }

        return json_decode(json_encode($response, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
