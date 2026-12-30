<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileSecurityTest extends TestCase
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
        ]);
    }

    public function test_login_requires_valid_turnstile_token_when_configured(): void
    {
        $user = User::factory()->create([
            'email' => 'turnstile@example.test',
            'password' => Hash::make('Password123'),
        ]);
        Creator::create([
            'user_id' => $user->id,
            'username' => 'turnstile_user',
            'display_name' => 'Turnstile User',
        ]);

        // Missing token -> 422
        $this->postJson('/api/login', [
            'email' => 'turnstile@example.test',
            'password' => 'Password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response']);

        // Failed Cloudflare verification -> 422
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $this->postJson('/api/login', [
            'email' => 'turnstile@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => 'bad-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response']);
    }

    public function test_login_and_register_succeed_when_turnstile_passes(): void
    {
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake(function (ClientRequest $request) use ($hostname) {
            $action = str_starts_with((string) $request['response'], 'register-') ? 'register' : 'login';

            return Http::response(['success' => true, 'action' => $action, 'hostname' => $hostname], 200);
        });

        $this->postJson('/api/register', [
            'name' => 'Aman User',
            'username' => 'aman_user',
            'email' => 'aman@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken('register'),
        ])->assertCreated();

        $this->postJson('/api/login', [
            'email' => 'aman@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken('login'),
        ])->assertOk()
            ->assertJsonStructure(['token']);

        Http::assertSentCount(2);
    }

    public function test_turnstile_rejects_action_mismatch(): void
    {
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'some_other_form',
                'hostname' => $hostname,
            ], 200),
        ]);

        $this->postJson('/api/register', [
            'name' => 'Mismatch User',
            'username' => 'mismatch_user',
            'email' => 'mismatch@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response']);
    }

    public function test_turnstile_fails_closed_in_production_without_secret_key(): void
    {
        config(['services.turnstile.secret_key' => null]);
        $this->app->detectEnvironment(fn () => 'production');

        $this->postJson('/api/login', [
            'email' => 'prod@example.test',
            'password' => 'Password123',
            'cf-turnstile-response' => 'any-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response']);
    }

    public function test_turnstile_secret_key_never_appears_in_rendered_html(): void
    {
        $secret = 'super-secret-turnstile-key-xyz987';
        config(['services.turnstile.secret_key' => $secret]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('test-site-key')
            ->assertDontSee($secret);

        $this->get('/register')
            ->assertOk()
            ->assertSee('test-site-key')
            ->assertDontSee($secret);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('test-site-key')
            ->assertDontSee($secret);
    }
}
