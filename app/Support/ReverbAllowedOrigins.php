<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class ReverbAllowedOrigins
{
    /**
     * @return list<string>
     */
    public static function resolve(mixed $configuredOrigins, mixed $appUrl): array
    {
        if ($configuredOrigins !== null && ! is_string($configuredOrigins)) {
            throw new InvalidArgumentException('REVERB_ALLOWED_ORIGINS must be a comma-separated string of hostnames or IP addresses.');
        }

        $hasConfiguredOrigins = is_string($configuredOrigins) && trim($configuredOrigins) !== '';

        if ($hasConfiguredOrigins) {
            $origins = explode(',', $configuredOrigins);
        } else {
            if (! is_string($appUrl) || trim($appUrl) === '') {
                throw new InvalidArgumentException('APP_URL must contain a valid hostname or IP address when REVERB_ALLOWED_ORIGINS is not configured.');
            }

            $origins = [parse_url($appUrl, PHP_URL_HOST)];
        }

        $normalizedOrigins = [];

        foreach ($origins as $origin) {
            if (! is_string($origin)) {
                throw new InvalidArgumentException('REVERB_ALLOWED_ORIGINS must contain valid hostnames or IP addresses.');
            }

            $host = self::normalizeHost(trim($origin));

            if ($host === null) {
                throw new InvalidArgumentException('REVERB_ALLOWED_ORIGINS must contain hostnames or IP addresses only, without schemes, ports, paths, or wildcards.');
            }

            $normalizedOrigins[$host] = $host;
        }

        return array_values($normalizedOrigins);
    }

    private static function normalizeHost(string $host): ?string
    {
        if ($host === '' || str_contains($host, '*')) {
            return null;
        }

        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $address = substr($host, 1, -1);

            return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
                ? '['.strtolower($address).']'
                : null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $host;
        }

        if (strlen($host) > 253) {
            return null;
        }

        foreach (explode('.', $host) as $label) {
            if (preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/i', $label) !== 1) {
                return null;
            }
        }

        return strtolower($host);
    }
}
