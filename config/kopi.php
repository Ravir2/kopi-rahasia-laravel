<?php

return [
    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Admin Kopi Rahasia'),
        'email' => env('SEED_ADMIN_EMAIL', 'admin@kopirahasia.test'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

    /*
     * Optional trusted reverse proxies (comma-separated IPs/CIDRs, e.g. load balancer/Cloudflare).
     * Leave empty when no reverse proxy sits in front of the app.
     */
    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', ''))
    ))),

    'categories' => [
        'coffee' => 'Kopi',
        'non-coffee' => 'Non-Kopi',
        'pastry' => 'Pastry & Cake',
        'other' => 'Lainnya',
    ],

    /*
     * 10 legacy product images copied from Flutter caffeeshop_app/assets/images/
     */
    'legacy_product_images' => [
        'assets/images/latte.png' => 'Caffe Latte',
        'assets/images/brown_sugar.png' => 'Brown Sugar Latte',
        'assets/images/caramel_machiatto.png' => 'Caramel Macchiato',
        'assets/images/Ice_Americano.png' => 'Ice Americano',
        'assets/images/cappuccino.png' => 'Cappuccino',
        'assets/images/hazelnut.png' => 'Hazelnut Latte',
        'assets/images/vanilla_latte.png' => 'Vanilla Latte',
        'assets/images/mocha_latte.png' => 'Mocha Latte',
        'assets/images/cake1.png' => 'Signature Cake Slice',
        'assets/images/cake2.png' => 'Chocolate Dessert Cake',
    ],

    'upload' => [
        'product_image_max_kb' => 2048,
        'allowed_image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],
];
