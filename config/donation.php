<?php

declare(strict_types=1);


return [
    'mdr_rate' => env('QRIS_MDR_RATE', '0.007'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'base_url' => env('MIDTRANS_BASE_URL', 'https://api.sandbox.midtrans.com'),
];
