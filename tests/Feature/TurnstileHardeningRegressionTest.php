<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\User;
use App\Services\Security\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileHardeningRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'services.turnstile.timeout' => 5,
        ]);
    }

    private function seedUser(): User
    {
        $user = User::factory()->create([
            'email' => 'turnstile-harden@example.test',
            'password' => Hash::make('Password123'),
        ]);
        Creator::create([
            'user_id' => $user->id,
            'username' => 'turnstile_harden',
            'display_name' => 'Turnstile Harden',
        ]);

        return $user;
    }

    public function test_reused_turnstile_token_is_rejected_even_when_provider_returns_success(): void
    {
        $this->seedUser();
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'login',
                'hostname' => $hostname,
            ], 200),
        ]);

        $this->postJson('/api/login', [
            'email' => 'turnstile-harden@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => 'reused-token-1',
        ])->assertOk();

        $this->postJson('/api/login', [
            'email' => 'turnstile-harden@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => 'reused-token-1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response']);

        $this->postJson('/api/login', [
            'email' => 'turnstile-harden@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => 'fresh-token-2',
        ])->assertOk();
    }

    public function test_provider_error_codes_map_to_clear_fail_closed_messages_without_leaking_secret(): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::sequence()
                ->push(['success' => false, 'error-codes' => ['invalid-input-secret']], 200)
                ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']], 200)
                ->push(['success' => false, 'error-codes' => ['invalid-input-response']], 200)
                ->push(['success' => false, 'error-codes' => ['missing-input-response']], 200)
                ->push(['success' => false, 'error-codes' => ['internal-error']], 503)
                ->push(['success' => false, 'error-codes' => ['bad-request']], 400),
        ]);
        $service = app(TurnstileService::class);

        $cases = [
            ['Konfigurasi verifikasi CAPTCHA tidak valid', 'invalid-input-secret'],
            ['kedaluwarsa atau sudah digunakan', 'timeout-or-duplicate'],
            ['tidak valid', 'invalid-input-response'],
            ['selesaikan verifikasi keamanan', 'missing-input-response'],
            ['Layanan verifikasi CAPTCHA sedang tidak tersedia', 'internal-error'],
            ['tidak valid', 'bad-request'],
        ];

        foreach ($cases as [$expectedMessage, $expectedCode]) {
            $result = $service->verify($this->turnstileToken(), '127.0.0.1', 'donate');
            $this->assertFalse($result['success']);
            $this->assertStringContainsString($expectedMessage, (string) $result['message']);
            $this->assertContains($expectedCode, $result['error_codes']);
            $this->assertStringNotContainsString('test-secret-key', (string) $result['message']);
        }
    }

    public function test_network_timeout_and_invalid_verification_url_fail_closed(): void
    {
        Http::fake(fn () => throw new ConnectionException('Timed out'));
        $service = app(TurnstileService::class);
        $result = $service->verify($this->turnstileToken(), null, 'donate');
        $this->assertFalse($result['success']);
        $this->assertSame(['network-error'], $result['error_codes']);
        $this->assertStringContainsString('tidak tersedia', (string) $result['message']);

        config(['services.turnstile.verify_url' => 'https://evil.example.test/siteverify']);
        $result = $service->verify($this->turnstileToken(), null, 'donate');
        $this->assertFalse($result['success']);
        $this->assertSame(['invalid-verify-url'], $result['error_codes']);
    }

    public function test_hostname_mismatch_is_rejected_and_matching_hostname_passes(): void
    {
        $service = app(TurnstileService::class);
        $hostname = 'evil.example.test';
        Http::fake(function () use (&$hostname) {
            return Http::response([
                'success' => true,
                'hostname' => $hostname,
                'action' => 'donate',
            ], 200);
        });
        $result = $service->verify($this->turnstileToken(), null, 'donate');
        $this->assertFalse($result['success']);
        $this->assertSame(['hostname-mismatch'], $result['error_codes']);

        $hostname = request()->getHost();
        $result = $service->verify($this->turnstileToken(), null, 'donate');
        $this->assertTrue($result['success']);
    }

    public function test_captcha_is_enforced_in_production_and_cannot_be_disabled_by_request(): void
    {
        config(['services.turnstile.secret_key' => null]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertTrue(app(TurnstileService::class)->isEnforced());
        $this->postJson('/api/login', [
            'email' => 'prod@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => 'any-token',
        ])->assertUnprocessable()->assertJsonValidationErrors(['cf-turnstile-response']);

        $this->app->detectEnvironment(fn () => 'testing');
        config(['services.turnstile.secret_key' => 'test-secret-key']);
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'login',
                'hostname' => $hostname,
            ], 200),
        ]);
        $this->seedUser();
        $this->postJson('/api/login', [
            'email' => 'turnstile-harden@example.test',
            'password' => 'Password123',
            'turnstile_enabled' => '0',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertOk();
    }

    public function test_rendered_widgets_use_cloudflare_turnstile_and_never_expose_secret(): void
    {
        $this->seedUser();
        $login = $this->get('/login')->assertOk();
        $login->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertSee('data-sitekey="test-site-key"', false)
            ->assertSee('data-action="login"', false)
            ->assertDontSee('test-secret-key');

        $donate = $this->get('/u/turnstile_harden')->assertOk();
        $donate->assertSee('data-action="donate"', false)
            ->assertSee('window.turnstile.getResponse(turnstileWidgetId)', false)
            ->assertDontSee('test-secret-key');
    }
}
