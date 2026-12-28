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

    public function charge(string $orderId, int $amount): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        if ($amount <= 0) {
            throw new \InvalidArgumentException('Nominal transaksi harus lebih dari 0.');
        }

        $expiry = max(5, min(1440, (int) config('donation.expiry_minutes', 15)));

        $response = $this->client()->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'custom_expiry' => [
                'expiry_duration' => $expiry,
                'unit' => 'minute',
            ],
        ])->throw();

        $data = $response->json();
        $url = collect($data['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;
        $transactionId = $data['transaction_id'] ?? null;

        if (! is_string($url) || $url === '' || ! is_string($transactionId) || $transactionId === '') {
            throw new \RuntimeException($data['status_message'] ?? 'QRIS gagal dibuat');
        }

        return [
            'transaction_id' => $transactionId,
            'qr_url' => $url,
            'payment_type' => is_string($data['payment_type'] ?? null) ? $data['payment_type'] : 'qris',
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

        return $this->client()->get("/v2/{$orderId}/status")->throw()->json();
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
        return Http::baseUrl((string) config('donation.base_url'))
            ->withBasicAuth((string) config('donation.server_key'), '')
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->retry(2, 200, throw: false);
    }
}
