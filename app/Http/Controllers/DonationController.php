<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateDonation;
use App\Enums\DonationStatus;
use App\Http\Requests\StoreDonationRequest;
use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\WebhookLog;
use App\Services\DonationDiagnostics;
use App\Services\Payment\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DonationController
{
    public function estimate(Request $request, string $username): JsonResponse
    {
        $creator = Creator::where('username', $username)->firstOrFail();
        $minGlobal = (int) config('donation.min_amount_global', 100);
        $maxGlobal = (int) config('donation.max_amount_global', 1_000_000_000_000);
        $mediaType = (string) $request->query('media_type', 'video_link');
        $minAmount = in_array($mediaType, ['video_link', 'voice_note'], true)
            ? max($minGlobal, (int) config('donation.mediashare_min_amount', 100))
            : max($minGlobal, (int) $creator->min_amount);

        $data = $request->validate([
            'amount' => ['required', 'integer', "min:{$minAmount}", "max:{$maxGlobal}"],
            'payment_method' => ['sometimes', 'required', 'string', 'in:'.implode(',', array_keys(config('donation.payment_methods', [])))],
            'media_type' => ['sometimes', 'string', 'in:text,video_link,music,voice_note'],
        ]);

        $estimate = CreateDonation::estimateFee($creator, (int) $data['amount'], $data['payment_method'] ?? 'qris');
        $estimate['media_duration'] = CreateDonation::estimateMediaDuration(
            $creator,
            (int) $data['amount'],
            (string) ($data['media_type'] ?? 'video_link'),
        );

        return response()->json($estimate);
    }

    public function store(StoreDonationRequest $request, CreateDonation $action, DonationDiagnostics $diagnostics): JsonResponse
    {
        $idempotencyKey = $this->extractIdempotencyKey($request);
        $diagnostics->record('donation.validation.passed');
        $audioFile = $request->hasFile('audio_file')
            ? $request->file('audio_file')
            : ($request->hasFile('media_file') ? $request->file('media_file') : null);
        $d = $action->handle($request->validated(), $idempotencyKey, $audioFile);

        return response()->json([
            'order_id' => $d->order_id,
            'status' => $d->status->value,
            'requested_amount' => (int) $d->requested_amount,
            'gross_amount' => (int) $d->gross_amount,
            'fee_amount' => (string) $d->fee_amount,
            'net_amount' => (string) $d->net_amount,
            'fee_bearer' => $d->fee_bearer?->value ?? 'creator',
            'payment_type' => $d->payment_type,
            'payment_details' => $d->payment_details,
            'media' => $d->formattedMedia(60),
            'payment_url_or_qr' => $d->payment_url_or_qr,
            'expires_at' => $d->expires_at?->toIso8601String(),
        ], 201);
    }

    public function show(string $orderId): JsonResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9\-_]{1,64}$/', $orderId) === 1, 404);

        $d = Donation::with('creator:id,username,display_name')
            ->where('order_id', $orderId)
            ->firstOrFail();

        if ($d->status === DonationStatus::Pending) {
            $this->refreshFromMidtrans($d);
        }

        return response()->json([
            'order_id' => $d->order_id,
            'creator_username' => $d->creator->username,
            'creator_display_name' => $d->creator->display_name,
            'donor_name' => $d->donor_name,
            'requested_amount' => (int) $d->requested_amount,
            'gross_amount' => (int) $d->gross_amount,
            'fee_bearer' => $d->fee_bearer?->value ?? 'creator',
            'status' => $d->status->value,
            'payment_type' => $d->payment_type,
            'payment_details' => $d->status->value === 'pending' ? $d->payment_details : null,
            'payment_url_or_qr' => $d->status->value === 'pending' ? $d->payment_url_or_qr : null,
            'expires_at' => $d->expires_at?->toIso8601String(),
            'paid_at' => $d->paid_at?->toIso8601String(),
        ]);
    }

    public function webhook(Request $request, PaymentGateway $gateway): JsonResponse
    {
        $payload = $request->only([
            'order_id',
            'transaction_id',
            'status_code',
            'gross_amount',
            'signature_key',
            'transaction_status',
            'fraud_status',
            'payment_type',
            'currency',
            'transaction_time',
            'settlement_time',
        ]);

        $orderId = is_string($payload['order_id'] ?? null) ? substr(trim($payload['order_id']), 0, 64) : null;
        $loggedPayload = $this->redactWebhookPayload($payload);

        if (! $gateway->isConfigured()) {
            Log::error('midtrans.webhook.rejected', ['order_id' => $orderId, 'reason' => 'server_key_not_configured']);
            WebhookLog::create([
                'provider' => 'midtrans',
                'order_id' => $orderId,
                'signature_valid' => false,
                'http_status' => 403,
                'payload' => $loggedPayload,
                'error_message' => 'MIDTRANS_SERVER_KEY is empty or not configured.',
            ]);

            return response()->json(['message' => 'Webhook rejected: gateway not configured'], 403);
        }

        $context = [
            'order_id' => $orderId,
            'transaction_status' => $this->logValue($payload['transaction_status'] ?? null),
            'status_code' => $this->logValue($payload['status_code'] ?? null),
            'payment_type' => $this->logValue($payload['payment_type'] ?? null),
        ];
        Log::info('midtrans.webhook.received', $context);

        $valid = $gateway->verify($payload);
        $orderExists = $valid && $orderId !== null && Donation::where('order_id', $orderId)->exists();
        $errorMessage = null;
        $httpStatus = $valid ? 200 : 403;

        if (! $valid) {
            $errorMessage = 'Invalid signature or payload format';
        } elseif (! $orderExists) {
            $errorMessage = 'Unknown order_id';
        }

        $log = WebhookLog::create([
            'provider' => 'midtrans',
            'order_id' => $orderId,
            'signature_valid' => $valid,
            'http_status' => $httpStatus,
            'payload' => $loggedPayload,
            'error_message' => $errorMessage,
        ]);

        if (! $valid) {
            Log::warning('midtrans.webhook.rejected', $context + ['reason' => 'invalid_signature_or_payload']);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        if (! $orderExists) {
            Log::warning('midtrans.webhook.ignored', $context + ['reason' => 'unknown_order_id']);

            return response()->json(['message' => 'Ignored'], 200);
        }

        ProcessPaidDonation::dispatch($orderId);
        $log->update(['processed_at' => now()]);
        Log::info('midtrans.webhook.processed', $context + [
            'donation_status' => Donation::where('order_id', $orderId)->first()?->status->value,
        ]);

        return response()->json(['message' => 'OK']);
    }

    /**
     * Fallback for a late or missing webhook: ask Midtrans (server-side Get Status).
     * Limited to one check per order every 10 seconds.
     */
    private function refreshFromMidtrans(Donation $donation): void
    {
        try {
            if (! Cache::add("donation:statuscheck:{$donation->order_id}", true, 3)) {
                return;
            }

            ProcessPaidDonation::dispatchSync($donation->order_id);
            $donation->refresh();
        } catch (\Throwable $e) {
            Log::warning('donation.status_check_failed', [
                'order_id' => $donation->order_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function logValue(mixed $value): ?string
    {
        return is_string($value) ? mb_substr($value, 0, 40) : null;
    }

    private function redactWebhookPayload(array $payload): array
    {
        if (isset($payload['signature_key']) && is_string($payload['signature_key']) && $payload['signature_key'] !== '') {
            $payload['signature_key'] = '[REDACTED:sha256:'.substr(hash('sha256', $payload['signature_key']), 0, 12).']';
        }

        return $payload;
    }

    private function extractIdempotencyKey(Request $request): ?string
    {
        $raw = $request->header('Idempotency-Key');
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $key = trim($raw);
        if (! preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $key)) {
            abort(422, 'Format Idempotency-Key tidak valid (8-64 karakter alfanumerik, -, _).');
        }

        return $key;
    }
}
