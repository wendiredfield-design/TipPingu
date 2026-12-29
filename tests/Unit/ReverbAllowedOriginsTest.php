<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ReverbAllowedOrigins;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReverbAllowedOriginsTest extends TestCase
{
    public function test_it_uses_the_app_url_host_when_no_allowlist_is_configured(): void
    {
        self::assertSame(
            ['tip.example.test'],
            ReverbAllowedOrigins::resolve(null, 'https://Tip.Example.Test:8443/dashboard'),
        );
    }

    public function test_it_normalizes_and_deduplicates_explicit_hosts(): void
    {
        self::assertSame(
            ['stream.example.test', '127.0.0.1', '[::1]'],
            ReverbAllowedOrigins::resolve(' Stream.Example.Test,127.0.0.1,[::1],stream.example.test ', 'https://fallback.example.test'),
        );
    }

    public function test_explicit_staging_production_and_local_hosts_do_not_depend_on_app_url(): void
    {
        $allowedOrigins = ReverbAllowedOrigins::resolve(
            'staging.example.test,production.example.test,localhost,127.0.0.1',
            null,
        );

        self::assertSame(
            ['staging.example.test', 'production.example.test', 'localhost', '127.0.0.1'],
            $allowedOrigins,
        );
        self::assertNotContains('unknown.example.test', $allowedOrigins);
    }

    #[DataProvider('invalidOriginLists')]
    public function test_it_rejects_wildcards_and_non_host_origin_values(string $origins): void
    {
        $this->expectException(InvalidArgumentException::class);

        ReverbAllowedOrigins::resolve($origins, 'https://fallback.example.test');
    }

    public static function invalidOriginLists(): array
    {
        return [
            'all origins' => ['*'],
            'wildcard host' => ['*.example.test'],
            'scheme' => ['https://example.test'],
            'malformed URL' => ['https://bad host.test'],
            'port' => ['example.test:8443'],
            'path' => ['example.test/path'],
            'empty entry' => ['example.test,'],
        ];
    }
}
