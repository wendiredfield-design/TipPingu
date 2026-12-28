<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateDonation;
use App\Http\Requests\StoreDonationRequest;
use App\Jobs\ProcessPaidDonation;
use App\Models\WebhookLog;
use App\Services\Payment\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DonationController
{
    public function store(StoreDonationRequest $request, CreateDonation $action): JsonResponse
    {
        $d = $action->handle($request->validated());

        return response()->json([
            'order_id' => $d->order_id,
            'status' => $d->status->value,
            'payment_url_or_qr' => $d->payment_url_or_qr,
            'expires_at' => $d->expires_at->toIso8601String(),
        ], 201);
    }

    public function webhook(Request $request, PaymentGateway $gateway): JsonResponse
    {
        $payload = $request->all();
        $valid = $gateway->verify($payload);
        $orderId = is_string($payload['order_id'] ?? null) ? substr($payload['order_id'], 0, 64) : null;

        $log = WebhookLog::create([
            'provider' => 'midtrans',
            'order_id' => $orderId,
            'signature_valid' => $valid,
            'http_status' => $valid ? 200 : 403,
            'payload' => $payload,
        ]);

        if (! $valid) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        ProcessPaidDonation::dispatch($orderId);
        $log->update(['processed_at' => now()]);

        return response()->json(['message' => 'OK']);
    }
}
