<?php

declare(strict_types=1);

return [
    'mdr_rate' => (string) env('QRIS_MDR_RATE', '0.007'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'base_url' => rtrim((string) env('MIDTRANS_BASE_URL', 'https://api.sandbox.midtrans.com'), '/'),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    'currency' => 'IDR',
    'allowed_payment_types' => [
        'qris',
        'other_qris',
        'gopay',
        'shopeepay',
        'bank_transfer',
        'echannel',
        'cstore',
        'credit_card',
    ],
    'min_amount_global' => (int) env('DONATION_MIN_AMOUNT', 1000),
    'max_amount_global' => (int) env('DONATION_MAX_AMOUNT', 10_000_000),
    'expiry_minutes' => (int) env('DONATION_EXPIRY_MINUTES', 15),
    'min_payout' => (int) env('PAYOUT_MIN_AMOUNT', 50_000),
    'payout_admin_fee' => (string) env('PAYOUT_ADMIN_FEE', '2500.00'),
    'token_ttl_hours' => (int) env('SANCTUM_TOKEN_TTL_HOURS', 24),
    'banks' => [
        'bca' => 'BCA',
        'bni' => 'BNI',
        'bri' => 'BRI',
        'mandiri' => 'Mandiri',
        'bsi' => 'BSI',
        'cimb' => 'CIMB Niaga',
        'permata' => 'Permata',
        'seabank' => 'SeaBank',
        'jago' => 'Bank Jago',
        'dana' => 'DANA',
        'ovo' => 'OVO',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
    ],
];
