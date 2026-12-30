<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DonationDiagnostics
{
    public const CORRELATION_ATTRIBUTE = 'donation_correlation_id';

    private const EVENTS = [
        'donation.submit.received' => 'info',
        'donation.submit.failed' => 'warning',
        'donation.validation.failed' => 'warning',
        'donation.validation.passed' => 'info',
        'donation.turnstile.failed' => 'warning',
        'donation.turnstile.passed' => 'info',
        'donation.turnstile.skipped' => 'info',
        'donation.gateway.failed' => 'error',
        'donation.gateway.requested' => 'info',
        'donation.gateway.succeeded' => 'info',
        'donation.gateway.skipped' => 'info',
    ];

    private const CATEGORIES = [
        'action_mismatch',
        'gateway_error',
        'hostname_mismatch',
        'idempotent_replay',
        'internal_error',
        'invalid_token',
        'missing_secret',
        'missing_token',
        'network_error',
        'not_enforced',
        'provider_unavailable',
        'rate_limited',
        'request_error',
        'status_unavailable',
        'token_expired_or_used',
        'unavailable',
        'validation',
        'verification_failed',
        'csrf',
        'gateway',
    ];

    public function record(string $event, array $context = []): void
    {
        if (! isset(self::EVENTS[$event])) {
            throw new \InvalidArgumentException('Unsupported donation diagnostic event.');
        }

        $safeContext = [];
        $correlationId = request()->attributes->get(self::CORRELATION_ATTRIBUTE);
        if (is_string($correlationId) && Str::isUuid($correlationId)) {
            $safeContext['correlation_id'] = $correlationId;
        }

        if (isset($context['category']) && in_array($context['category'], self::CATEGORIES, true)) {
            $safeContext['category'] = $context['category'];
        }

        if (isset($context['fields']) && is_array($context['fields'])) {
            $safeContext['fields'] = array_values(array_filter(
                $context['fields'],
                static fn (mixed $field): bool => is_string($field)
                    && preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $field) === 1,
            ));
        }

        if (isset($context['payment_method']) && is_string($context['payment_method'])
            && preg_match('/^[a-z][a-z0-9_-]{0,31}$/', $context['payment_method']) === 1) {
            $safeContext['payment_method'] = $context['payment_method'];
        }

        if (isset($context['integration']) && in_array($context['integration'], ['core', 'snap'], true)) {
            $safeContext['integration'] = $context['integration'];
        }

        if (isset($context['operation']) && in_array($context['operation'], ['create', 'status_reconciliation'], true)) {
            $safeContext['operation'] = $context['operation'];
        }

        if (isset($context['status']) && is_int($context['status']) && $context['status'] >= 100 && $context['status'] <= 599) {
            $safeContext['status'] = $context['status'];
        }

        if (isset($context['exception_class']) && is_string($context['exception_class'])
            && is_a($context['exception_class'], \Throwable::class, true)) {
            $safeContext['exception_class'] = $context['exception_class'];
        }

        Log::log(self::EVENTS[$event], $event, $safeContext);
    }
}
