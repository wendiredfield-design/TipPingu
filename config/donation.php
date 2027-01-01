<?php

declare(strict_types=1);

$clientKey = env('MIDTRANS_CLIENT_KEY');
$serverKey = env('MIDTRANS_SERVER_KEY');
$paymentMethods = [
    'qris' => ['label' => 'QRIS', 'payment_type' => 'qris', 'group' => 'QRIS', 'fee_rate' => (string) env('QRIS_MDR_RATE', '0.007')],
    'bank_bca' => ['label' => 'BCA Virtual Account', 'payment_type' => 'bank_transfer', 'bank' => 'bca', 'group' => 'Virtual Account'],
    'bank_bni' => ['label' => 'BNI Virtual Account', 'payment_type' => 'bank_transfer', 'bank' => 'bni', 'group' => 'Virtual Account'],
    'bank_bri' => ['label' => 'BRI Virtual Account', 'payment_type' => 'bank_transfer', 'bank' => 'bri', 'group' => 'Virtual Account'],
    'bank_mandiri' => ['label' => 'Mandiri Bill Payment', 'payment_type' => 'echannel', 'group' => 'Virtual Account'],
    'bank_cimb' => ['label' => 'CIMB Niaga Virtual Account', 'payment_type' => 'bank_transfer', 'bank' => 'cimb', 'group' => 'Virtual Account'],
    'bank_danamon' => ['label' => 'Danamon Virtual Account', 'payment_type' => 'bank_transfer', 'bank' => 'danamon', 'group' => 'Virtual Account'],
    'bank_permata' => ['label' => 'Permata Virtual Account', 'payment_type' => 'bank_transfer', 'bank' => 'permata', 'group' => 'Virtual Account'],
    'gopay' => ['label' => 'GoPay', 'payment_type' => 'gopay', 'group' => 'E-Wallet'],
    'shopeepay' => ['label' => 'ShopeePay', 'payment_type' => 'shopeepay', 'group' => 'E-Wallet'],
    'dana' => [
        'label' => 'DANA',
        'payment_type' => 'dana',
        'group' => 'E-Wallet',
        'integration' => 'snap',
        'snap_payment_type' => 'dana',
        'expiry_seconds' => 900,
    ],
    'ovo' => [
        'label' => 'OVO',
        'payment_type' => 'ovo',
        'group' => 'E-Wallet',
        'integration' => 'snap',
        'snap_payment_type' => 'ovo',
        'expiry_seconds' => 65,
    ],
    'credit_card' => ['label' => 'Kartu Kredit/Debit', 'payment_type' => 'credit_card', 'group' => 'Kartu'],
    'alfamart' => ['label' => 'Alfamart', 'payment_type' => 'cstore', 'store' => 'alfamart', 'group' => 'Gerai'],
    'indomaret' => ['label' => 'Indomaret', 'payment_type' => 'cstore', 'store' => 'indomaret', 'group' => 'Gerai'],
];

if (
    ! is_string($clientKey)
    || trim($clientKey) === ''
    || ! is_string($serverKey)
    || trim($serverKey) === ''
    || ! (bool) env('MIDTRANS_DANA_ENABLED', false)
) {
    unset($paymentMethods['dana']);
}

if (
    ! is_string($clientKey)
    || trim($clientKey) === ''
    || ! is_string($serverKey)
    || trim($serverKey) === ''
    || ! (bool) env('MIDTRANS_OVO_ENABLED', false)
) {
    unset($paymentMethods['ovo']);
}

return [
    'mdr_rate' => (string) env('QRIS_MDR_RATE', '0.007'),
    'server_key' => $serverKey,
    'client_key' => $clientKey,
    'base_url' => rtrim((string) env('MIDTRANS_BASE_URL', 'https://api.sandbox.midtrans.com'), '/'),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    'currency' => 'IDR',
    'allowed_payment_types' => array_values(array_unique(array_column($paymentMethods, 'payment_type'))),
    'payment_methods' => $paymentMethods,
    'min_amount_global' => (int) env('DONATION_MIN_AMOUNT', 100),
    'mediashare_min_amount' => (int) env('MEDIASHARE_MIN_AMOUNT', 100),
    'max_amount_global' => (int) env('DONATION_MAX_AMOUNT', 1_000_000_000_000),
    'expiry_minutes' => (int) env('DONATION_EXPIRY_MINUTES', 15),
    'min_payout' => (int) env('PAYOUT_MIN_AMOUNT', 50_000),
    'payout_admin_fee' => (string) env('PAYOUT_ADMIN_FEE', '2500.00'),
    'token_ttl_hours' => (int) env('SANCTUM_TOKEN_TTL_HOURS', 24),
    'media_max_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 10240),
    'media_disk' => (string) env('MEDIA_STORAGE_DISK', 'local'),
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
