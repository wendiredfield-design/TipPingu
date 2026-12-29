<?php

declare(strict_types=1);

namespace App\Services\Payment;

interface PaymentGateway
{
    public function isConfigured(): bool;

    public function charge(string $orderId, int $amount, string $method, ?string $cardToken = null): array;

    public function createSnapTransaction(string $orderId, int $amount, string $method, string $donorName): array;

    public function status(string $orderId): array;

    public function verify(array $payload): bool;
}
