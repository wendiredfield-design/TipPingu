<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Services\DonationDiagnostics;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.enabled', true);
    }

    public function siteKey(): ?string
    {
        $key = config('services.turnstile.site_key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function isConfigured(): bool
    {
        $secret = config('services.turnstile.secret_key');

        return is_string($secret) && trim($secret) !== '';
    }

    /**
     * @return array<int, string>
     */
    private function expectedHostnames(): array
    {
        $hosts = [];
        $appUrl = (string) config('app.url', '');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $hosts[] = strtolower(rtrim($appHost, '.'));
        }

        $configured = config('services.turnstile.expected_hostnames', []);
        if (is_string($configured)) {
            $configured = array_map('trim', explode(',', $configured));
        }
        if (is_array($configured)) {
            foreach ($configured as $host) {
                if (is_string($host) && trim($host) !== '') {
                    $hosts[] = strtolower(rtrim(trim($host), '.'));
                }
            }
        }

        return array_values(array_unique($hosts));
    }

    /**
     * Enforce Turnstile verification whenever:
     * - Enabled AND secret key is configured (all environments, including tests with Http::fake()), OR
     * - Running in production while enabled (fail-closed if secret key is missing).
     */
    public function isEnforced(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        if ($this->isConfigured()) {
            return true;
        }

        return app()->environment('production');
    }

    /**
     * @return array{success: bool, message: ?string, error_codes: array<int, string>}
     */
    public function verify(?string $token, ?string $ip = null, ?string $expectedAction = null): array
    {
        if (! $this->isEnforced()) {
            if ($expectedAction === 'donate') {
                app(DonationDiagnostics::class)->record('donation.turnstile.skipped', ['category' => 'not_enforced']);
            }

            return [
                'success' => true,
                'message' => null,
                'error_codes' => [],
            ];
        }

        $secret = config('services.turnstile.secret_key');
        if (! is_string($secret) || trim($secret) === '') {
            Log::critical('turnstile.secret_key_missing');
            $this->logDonationFailure($expectedAction, 'missing_secret');

            return [
                'success' => false,
                'message' => 'Verifikasi keamanan CAPTCHA belum dikonfigurasi oleh administrator.',
                'error_codes' => ['missing-secret-key'],
            ];
        }

        $token = is_string($token) ? trim($token) : '';
        if ($token === '') {
            $this->logDonationFailure($expectedAction, 'missing_token');

            return [
                'success' => false,
                'message' => 'Silakan selesaikan verifikasi keamanan (CAPTCHA) terlebih dahulu.',
                'error_codes' => ['missing-input-response'],
            ];
        }

        if (strlen($token) > 2048) {
            $this->logDonationFailure($expectedAction, 'invalid_token');

            return [
                'success' => false,
                'message' => 'Token verifikasi CAPTCHA tidak valid.',
                'error_codes' => ['invalid-input-response'],
            ];
        }

        $payload = [
            'secret' => trim($secret),
            'response' => $token,
        ];

        if ($ip !== null && $ip !== '') {
            $payload['remoteip'] = $ip;
        }

        $verifyUrl = (string) config('services.turnstile.verify_url', 'https://challenges.cloudflare.com/turnstile/v0/siteverify');
        $urlParts = parse_url($verifyUrl);
        if (
            ! is_array($urlParts)
            || strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($urlParts['host'] ?? '')) !== 'challenges.cloudflare.com'
            || ($urlParts['path'] ?? null) !== '/turnstile/v0/siteverify'
            || isset($urlParts['user'])
            || isset($urlParts['pass'])
            || isset($urlParts['query'])
            || isset($urlParts['fragment'])
            || (isset($urlParts['port']) && $urlParts['port'] !== 443)
        ) {
            Log::critical('turnstile.invalid_verify_url');
            $this->logDonationFailure($expectedAction, 'provider_unavailable');

            return [
                'success' => false,
                'message' => 'Konfigurasi layanan verifikasi CAPTCHA tidak valid. Hubungi administrator.',
                'error_codes' => ['invalid-verify-url'],
            ];
        }

        $timeout = max(2, min(15, (int) config('services.turnstile.timeout', 5)));

        try {
            $response = Http::asForm()
                ->timeout($timeout)
                ->acceptJson()
                ->post($verifyUrl, $payload);

            $body = $response->json();
            $errorCodes = is_array($body) && is_array($body['error-codes'] ?? null)
                ? array_values(array_map('strval', $body['error-codes']))
                : [];

            if (! $response->ok()) {
                Log::warning('turnstile.verify_http_error', [
                    'status' => $response->status(),
                ]);
                $this->logDonationFailure($expectedAction, 'provider_unavailable');

                return [
                    'success' => false,
                    'message' => $this->failureMessage($errorCodes) ?? ($errorCodes === []
                        ? 'Gagal menghubungi layanan verifikasi CAPTCHA. Silakan coba lagi.'
                        : 'Layanan verifikasi CAPTCHA sedang tidak tersedia. Silakan coba sesaat lagi.'),
                    'error_codes' => $errorCodes ?: ['http-'.$response->status()],
                ];
            }

            $success = is_array($body) && ($body['success'] ?? false) === true;

            if (! $success) {
                Log::info('turnstile.verify_failed', ['category' => $this->failureCategory($errorCodes)]);
                $this->logDonationFailure($expectedAction, $this->failureCategory($errorCodes));

                return [
                    'success' => false,
                    'message' => $this->failureMessage($errorCodes) ?? 'Verifikasi keamanan CAPTCHA gagal. Silakan coba lagi.',
                    'error_codes' => $errorCodes,
                ];
            }

            if ($expectedAction !== null && (! is_string($body['action'] ?? null) || ! hash_equals($expectedAction, $body['action']))) {
                Log::warning('turnstile.action_mismatch');
                $this->logDonationFailure($expectedAction, 'action_mismatch');

                return [
                    'success' => false,
                    'message' => 'Verifikasi keamanan CAPTCHA tidak sesuai untuk formulir ini.',
                    'error_codes' => ['action-mismatch'],
                ];
            }

            $expectedHostnames = $this->expectedHostnames();
            $hostname = isset($body['hostname']) && is_string($body['hostname'])
                ? strtolower(rtrim(trim($body['hostname']), '.'))
                : null;
            $requestHost = strtolower(rtrim((string) request()->getHost(), '.'));
            if (
                $expectedHostnames === []
                || ! is_string($hostname)
                || ! in_array($hostname, $expectedHostnames, true)
                || ($requestHost !== '' && $hostname !== $requestHost)
            ) {
                Log::warning('turnstile.hostname_mismatch');
                $this->logDonationFailure($expectedAction, 'hostname_mismatch');

                return [
                    'success' => false,
                    'message' => 'Verifikasi keamanan CAPTCHA tidak valid untuk domain ini.',
                    'error_codes' => ['hostname-mismatch'],
                ];
            }

            // Cloudflare tokens are single-use; enforce replay protection locally as well.
            $replayKey = 'turnstile:used:'.hash('sha256', trim($secret)."\0".$token);
            if (! Cache::add($replayKey, true, 5)) {
                Log::warning('turnstile.token_reused');
                $this->logDonationFailure($expectedAction, 'token_expired_or_used');

                return [
                    'success' => false,
                    'message' => 'Verifikasi CAPTCHA sudah digunakan atau kedaluwarsa. Selesaikan ulang verifikasi.',
                    'error_codes' => ['timeout-or-duplicate'],
                ];
            }

            if ($expectedAction === 'donate') {
                app(DonationDiagnostics::class)->record('donation.turnstile.passed');
            }

            return [
                'success' => true,
                'message' => null,
                'error_codes' => [],
            ];
        } catch (\Throwable) {
            Log::warning('turnstile.verify_exception');
            $this->logDonationFailure($expectedAction, 'network_error');

            return [
                'success' => false,
                'message' => 'Layanan verifikasi CAPTCHA sedang tidak tersedia. Silakan coba sesaat lagi.',
                'error_codes' => ['network-error'],
            ];
        }
    }

    private function logDonationFailure(?string $expectedAction, string $category): void
    {
        if ($expectedAction === 'donate') {
            app(DonationDiagnostics::class)->record('donation.turnstile.failed', ['category' => $category]);
        }
    }

    private function failureCategory(array $errorCodes): string
    {
        if (in_array('timeout-or-duplicate', $errorCodes, true)) {
            return 'token_expired_or_used';
        }

        if (in_array('missing-input-response', $errorCodes, true)) {
            return 'missing_token';
        }

        if (in_array('invalid-input-response', $errorCodes, true)) {
            return 'invalid_token';
        }

        if (array_intersect(['invalid-input-secret', 'missing-input-secret'], $errorCodes) !== []) {
            return 'missing_secret';
        }

        return 'verification_failed';
    }

    private function failureMessage(array $errorCodes): ?string
    {
        if (array_intersect(['invalid-input-secret', 'missing-input-secret'], $errorCodes) !== []) {
            return 'Konfigurasi verifikasi CAPTCHA tidak valid. Hubungi administrator.';
        }

        if (in_array('timeout-or-duplicate', $errorCodes, true)) {
            return 'Verifikasi CAPTCHA kedaluwarsa atau sudah digunakan. Selesaikan ulang verifikasi.';
        }

        if (in_array('missing-input-response', $errorCodes, true)) {
            return 'Silakan selesaikan verifikasi keamanan (CAPTCHA) terlebih dahulu.';
        }

        if (array_intersect(['invalid-input-response', 'bad-request'], $errorCodes) !== []) {
            return 'Token verifikasi CAPTCHA tidak valid. Selesaikan ulang verifikasi.';
        }

        return null;
    }
}
