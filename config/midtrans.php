<?php

$isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [
    'is_production' => $isProduction,
    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),

    'is_sanitized' => true,
    'is_3ds' => true,

    /*
     * Optional override to restrict Snap channels.
     * Leave empty so Midtrans Sandbox automatically displays every channel
     * activated on the merchant account (including QRIS when enabled).
     */
    'enabled_payments' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MIDTRANS_ENABLED_PAYMENTS', ''))
    ))),

    /*
     * Defense-in-depth: after verifying SHA-512 signature_key on webhooks,
     * query Midtrans Transaction::status() API to confirm authoritative state.
     */
    'verify_status_on_webhook' => filter_var(env('MIDTRANS_VERIFY_STATUS_ON_WEBHOOK', true), FILTER_VALIDATE_BOOLEAN),

    'snap_js_url' => $isProduction
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',
];
