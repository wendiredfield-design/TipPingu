<?php

declare(strict_types=1);

namespace App\Services\Security;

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
            $hosts[] = strtolower($appHost);
        }

        $configured = config('services.turnstile.expected_hostnames', []);
        if (is_string($configured)) {
            $configured = array_map('trim', explode(',', $configured));
        }
        if (is_array($configured)) {
            foreach ($configured as $host) {
                if (is_string($host) && trim($host) !== '') {
                    $hosts[] = strtolower(trim($host));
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
            return [
                'success' => true,
                'message' => null,
                'error_codes' => [],
            ];
        }

        $secret = config('services.turnstile.secret_key');
        if (! is_string($secret) || trim($secret) === '') {
            Log::critical('turnstile.secret_key_missing');

            return [
                'success' => false,
                'message' => 'Verifikasi keamanan CAPTCHA belum dikonfigurasi oleh administrator.',
                'error_codes' => ['missing-secret-key'],
            ];
        }

        $token = is_string($token) ? trim($token) : '';
        if ($token === '') {
            return [
                'success' => false,
                'message' => 'Silakan selesaikan verifikasi keamanan (CAPTCHA) terlebih dahulu.',
                'error_codes' => ['missing-input-response'],
            ];
        }

        if (strlen($token) > 2048) {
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
        $timeout = max(2, min(15, (int) config('services.turnstile.timeout', 5)));

        try {
            $response = Http::asForm()
                ->timeout($timeout)
                ->acceptJson()
                ->post($verifyUrl, $payload);

            if (! $response->ok()) {
                Log::warning('turnstile.verify_http_error', ['status' => $response->status()]);

                return [
                    'success' => false,
                    'message' => 'Gagal menghubungi layanan verifikasi CAPTCHA. Silakan coba lagi.',
                    'error_codes' => ['http-'.$response->status()],
                ];
            }

            $body = $response->json();
            $success = is_array($body) && ($body['success'] ?? false) === true;
            $errorCodes = is_array($body['error-codes'] ?? null)
                ? array_values(array_map('strval', $body['error-codes']))
                : [];

            if (! $success) {
                Log::info('turnstile.verify_failed', [
                    'ip' => $ip,
                    'error_codes' => $errorCodes,
                ]);

                return [
                    'success' => false,
                    'message' => 'Verifikasi keamanan CAPTCHA gagal atau kedaluwarsa. Silakan coba lagi.',
                    'error_codes' => $errorCodes,
                ];
            }

            if ($expectedAction !== null && (! is_string($body['action'] ?? null) || ! hash_equals($expectedAction, $body['action']))) {
                Log::warning('turnstile.action_mismatch', [
                    'expected' => $expectedAction,
                    'received' => is_string($body['action'] ?? null) ? $body['action'] : null,
                    'ip' => $ip,
                ]);

                return [
                    'success' => false,
                    'message' => 'Verifikasi keamanan CAPTCHA tidak sesuai untuk formulir ini.',
                    'error_codes' => ['action-mismatch'],
                ];
            }

            $expectedHostnames = $this->expectedHostnames();
            $hostname = $body['hostname'] ?? null;
            if (
                $expectedHostnames === []
                || ! is_string($hostname)
                || trim($hostname) === ''
                || ! in_array(strtolower($hostname), $expectedHostnames, true)
            ) {
                $receivedHostname = is_string($hostname) ? strtolower($hostname) : null;
                Log::warning('turnstile.hostname_mismatch', [
                    'expected' => $expectedHostnames,
                    'received' => $receivedHostname,
                    'ip' => $ip,
                ]);

                return [
                    'success' => false,
                    'message' => 'Verifikasi keamanan CAPTCHA tidak valid untuk domain ini.',
                    'error_codes' => ['hostname-mismatch'],
                ];
            }

            return [
                'success' => true,
                'message' => null,
                'error_codes' => [],
            ];
        } catch (\Throwable $e) {
            Log::warning('turnstile.verify_exception', [
                'error' => $e->getMessage(),
                'ip' => $ip,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan verifikasi CAPTCHA sedang tidak tersedia. Silakan coba sesaat lagi.',
                'error_codes' => ['network-error'],
            ];
        }
    }
}
