<?php

declare(strict_types=1);

namespace App\Services\Payment;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class MidtransService implements PaymentGateway
{
    public function charge(string $orderId, int $amount): array
    {
        $data = $this->client()->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
            'custom_expiry' => ['expiry_duration' => 15, 'unit' => 'minute'],
        ])->throw()->json();

        $url = collect($data['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;
        throw_unless($url, \RuntimeException::class, $data['status_message'] ?? 'QRIS gagal dibuat');

        return ['transaction_id' => $data['transaction_id'], 'qr_url' => $url];
    }

    public function status(string $orderId): array
    {
        return $this->client()->get("/v2/{$orderId}/status")->throw()->json();
    }

    public function verify(array $p): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! is_string($p[$key] ?? null)) {
                return false;
            }
        }

        $expected = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].config('donation.server_key'));

        return hash_equals($expected, $p['signature_key']);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('donation.base_url'))
            ->withBasicAuth((string) config('donation.server_key'), '')
            ->acceptJson()->timeout(10);
    }
}
