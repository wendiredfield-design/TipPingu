<?php

declare(strict_types=1);

namespace App\Services\Payment;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class MidtransService implements PaymentGateway
{
    public function isConfigured(): bool
    {
        $key = config('donation.server_key');

        return is_string($key) && trim($key) !== '';
    }

    public function charge(string $orderId, int $amount, string $method, ?string $cardToken = null): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        if ($amount <= 0) {
            throw new \InvalidArgumentException('Nominal transaksi harus lebih dari 0.');
        }

        $expiry = max(5, min(1440, (int) config('donation.expiry_minutes', 15)));
        $methods = config('donation.payment_methods', []);
        $selected = $methods[$method] ?? null;
        if (! is_array($selected) || ! is_string($selected['payment_type'] ?? null)) {
            throw new \InvalidArgumentException('Metode pembayaran tidak didukung.');
        }

        $paymentType = $selected['payment_type'];
        $payload = [
            'payment_type' => $paymentType,
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'custom_expiry' => [
                'expiry_duration' => $expiry,
                'unit' => 'minute',
            ],
        ];

        if ($paymentType === 'bank_transfer') {
            $payload['bank_transfer'] = ['bank' => $selected['bank']];
        } elseif ($paymentType === 'echannel') {
            $payload['echannel'] = [
                'bill_info1' => 'Pembayaran donasi',
                'bill_info2' => $orderId,
            ];
        } elseif ($paymentType === 'gopay') {
            $payload['gopay'] = ['enable_callback' => true, 'callback_url' => url('/donasi/'.$orderId)];
        } elseif ($paymentType === 'shopeepay') {
            $payload['shopeepay'] = ['callback_url' => url('/donasi/'.$orderId)];
        } elseif ($paymentType === 'cstore') {
            $payload['cstore'] = ['store' => $selected['store']];
        } elseif ($paymentType === 'credit_card') {
            if (! is_string($cardToken) || trim($cardToken) === '') {
                throw new \InvalidArgumentException('Token kartu tidak valid.');
            }
            $payload['credit_card'] = [
                'token_id' => $cardToken,
                'authentication' => true,
            ];
        }

        $response = $this->client()->post('/v2/charge', $payload)->throw();

        $data = $response->json();
        $actions = collect($data['actions'] ?? [])
            ->filter(fn ($action): bool => is_array($action)
                && is_string($action['name'] ?? null)
                && is_string($action['url'] ?? null)
                && $action['url'] !== '')
            ->map(fn (array $action): array => ['name' => $action['name'], 'url' => $action['url']])
            ->values()
            ->all();
        if (is_string($data['redirect_url'] ?? null) && $data['redirect_url'] !== '') {
            $actions[] = ['name' => 'redirect_url', 'url' => $data['redirect_url']];
        }
        $qrUrl = collect($actions)->firstWhere('name', 'generate-qr-code')['url'] ?? null;
        $redirectUrl = collect($actions)->first(
            fn (array $action): bool => in_array($action['name'], ['deeplink-redirect', 'web_redirect', 'redirect_url'], true)
        )['url'] ?? null;
        $url = $paymentType === 'gopay' ? $qrUrl : ($qrUrl ?? $redirectUrl);
        $transactionId = $data['transaction_id'] ?? null;

        if (! is_string($transactionId) || $transactionId === '') {
            throw new \RuntimeException($data['status_message'] ?? 'Transaksi Midtrans gagal dibuat.');
        }

        $details = [
            'method' => $method,
            'payment_type' => $paymentType,
            'actions' => $actions,
        ];
        if (isset($data['va_numbers'][0]) && is_array($data['va_numbers'][0])) {
            $details['va_number'] = $data['va_numbers'][0]['va_number'] ?? null;
            $details['bank'] = $data['va_numbers'][0]['bank'] ?? null;
        }
        foreach (['permata_va_number', 'bill_key', 'biller_code', 'payment_code', 'store', 'transaction_status', 'fraud_status'] as $key) {
            if (isset($data[$key]) && is_scalar($data[$key])) {
                $details[$key] = (string) $data[$key];
            }
        }

        return [
            'transaction_id' => $transactionId,
            'qr_url' => is_string($url) ? $url : null,
            'payment_type' => is_string($data['payment_type'] ?? null) ? $data['payment_type'] : $paymentType,
            'details' => $details,
        ];
    }

    public function createSnapTransaction(string $orderId, int $amount, string $method, string $donorName): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $clientKey = config('donation.client_key');
        if (! is_string($clientKey) || trim($clientKey) === '') {
            throw new \RuntimeException('MIDTRANS_CLIENT_KEY belum dikonfigurasi untuk Snap.');
        }

        $this->assertEnvironmentMatchesBaseUrl();

        if ($amount <= 0) {
            throw new \InvalidArgumentException('Nominal transaksi harus lebih dari 0.');
        }

        $selected = config("donation.payment_methods.{$method}");
        if (
            ! is_array($selected)
            || ($selected['integration'] ?? null) !== 'snap'
            || ! is_string($selected['snap_payment_type'] ?? null)
            || ! in_array($selected['snap_payment_type'], ['dana', 'ovo'], true)
            || ($selected['payment_type'] ?? null) !== $selected['snap_payment_type']
        ) {
            throw new \InvalidArgumentException('Metode pembayaran Snap tidak didukung.');
        }

        $baseUrl = (bool) config('donation.is_production', false)
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
        $response = Http::baseUrl($baseUrl)
            ->withBasicAuth((string) config('donation.server_key'), '')
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->retry(2, 200, throw: false)
            ->post('/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $amount,
                ],
                'enabled_payments' => [$selected['snap_payment_type']],
                'callbacks' => ['finish' => url('/donasi/'.$orderId)],
                'customer_details' => [
                    'first_name' => $donorName,
                ],
            ])
            ->throw();

        $data = $response->json();
        $token = is_array($data) && is_string($data['token'] ?? null) ? trim($data['token']) : '';
        if ($token === '' || strlen($token) > 256 || preg_match('/^[A-Za-z0-9\-_]{8,}$/', $token) !== 1) {
            throw new \RuntimeException('Midtrans tidak mengembalikan token pembayaran Snap yang valid.');
        }

        $redirectUrl = $data['redirect_url'] ?? null;
        $parts = is_string($redirectUrl) ? parse_url($redirectUrl) : false;
        $expectedHost = (bool) config('donation.is_production', false)
            ? 'app.midtrans.com'
            : 'app.sandbox.midtrans.com';
        if (
            ! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== $expectedHost
            || ! str_starts_with((string) ($parts['path'] ?? ''), '/snap/v2/vtweb/')
        ) {
            $redirectUrl = null;
        }

        return [
            'token' => $data['token'],
            'redirect_url' => $redirectUrl,
        ];
    }

    public function status(string $orderId): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        if (trim($orderId) === '' || ! preg_match('/^[A-Za-z0-9\-_]{1,64}$/', $orderId)) {
            throw new \InvalidArgumentException('Format order_id tidak valid.');
        }

        $response = $this->client()->get("/v2/{$orderId}/status");
        if ($response->status() === 404) {
            return ['status_code' => '404', 'transaction_status' => 'not_found', 'not_found' => true];
        }

        $data = $response->throw()->json();
        if (is_array($data) && (string) ($data['status_code'] ?? '') === '404') {
            return [
                ...$data,
                'status_code' => '404',
                'transaction_status' => is_string($data['transaction_status'] ?? null) ? $data['transaction_status'] : 'not_found',
                'not_found' => true,
            ];
        }

        return is_array($data) ? $data : [];
    }

    public function verify(array $p): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! is_string($p[$key] ?? null) || trim($p[$key]) === '') {
                return false;
            }
        }

        if (! preg_match('/^\d{3}$/', $p['status_code'])) {
            return false;
        }

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $p['gross_amount'])) {
            return false;
        }

        if (strlen($p['signature_key']) !== 128 || ! ctype_xdigit($p['signature_key'])) {
            return false;
        }

        if (isset($p['currency']) && (! is_string($p['currency']) || strtoupper($p['currency']) !== strtoupper((string) config('donation.currency', 'IDR')))) {
            return false;
        }

        $serverKey = (string) config('donation.server_key');
        $expected = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].$serverKey);

        return hash_equals($expected, strtolower($p['signature_key']));
    }

    private function client(): PendingRequest
    {
        $baseUrl = (string) config('donation.base_url');
        $this->assertEnvironmentMatchesBaseUrl($baseUrl);

        return Http::baseUrl($baseUrl)
            ->withBasicAuth((string) config('donation.server_key'), '')
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->retry(2, 200, throw: false);
    }

    public const SANDBOX_HOST = 'api.sandbox.midtrans.com';

    public const PRODUCTION_HOST = 'api.midtrans.com';

    public function assertEnvironmentMatchesBaseUrl(?string $baseUrl = null): void
    {
        $url = rtrim($baseUrl ?? (string) config('donation.base_url'), '/');
        $parts = parse_url($url);

        if (! is_array($parts)) {
            throw new \RuntimeException('MIDTRANS_BASE_URL tidak valid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = $parts['port'] ?? null;
        $isProduction = (bool) config('donation.is_production', false);

        if (
            $scheme !== 'https'
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || ($port !== null && $port !== 443)
        ) {
            throw new \RuntimeException('MIDTRANS_BASE_URL harus menggunakan HTTPS tanpa kredensial, query, fragment, atau port non-standar.');
        }

        $allowedHost = $isProduction ? self::PRODUCTION_HOST : self::SANDBOX_HOST;
        $oppositeHost = $isProduction ? self::SANDBOX_HOST : self::PRODUCTION_HOST;

        if ($host === $oppositeHost) {
            throw new \RuntimeException(
                $isProduction
                    ? 'Mode production tidak boleh menggunakan URL Midtrans sandbox.'
                    : 'Mode non-production tidak boleh menggunakan URL Midtrans production.'
            );
        }

        if ($host !== $allowedHost) {
            throw new \RuntimeException("MIDTRANS_BASE_URL tidak diizinkan. Host wajib: {$allowedHost}.");
        }
    }
}
