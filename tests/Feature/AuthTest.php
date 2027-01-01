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

class AuthTest extends TestCase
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
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake(function (ClientRequest $request) use ($hostname) {
            $action = str_starts_with((string) $request['response'], 'register-') ? 'register' : 'login';

            return Http::response(['success' => true, 'action' => $action, 'hostname' => $hostname], 200);
        });
    }

    public function test_creator_can_register_and_receives_scoped_expiring_token(): void
    {
        $res = $this->postJson('/api/register', [
            'name' => 'Kreator Baru',
            'username' => 'kreator_baru',
            'email' => 'baru@gmail.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken('register'),
        ]);

        $res->assertCreated()
            ->assertJsonStructure(['token', 'expires_in_hours', 'creator' => ['id', 'username', 'donate_url', 'overlay_url']]);

        $user = User::where('email', 'baru@gmail.com')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertNotNull($user->creator);

        $tokenRecord = $user->tokens()->firstOrFail();
        $this->assertNotNull($tokenRecord->expires_at);
        $this->assertContains('creator:read', $tokenRecord->abilities);
        $this->assertContains('creator:overlay', $tokenRecord->abilities);
        $this->assertContains('creator:payout', $tokenRecord->abilities);
        $this->assertNotContains('admin:payout', $tokenRecord->abilities);
    }

    public function test_login_logout_and_token_revocation(): void
    {
        $user = User::factory()->create([
            'email' => 'demo@example.test',
            'password' => Hash::make('Secret123'),
        ]);
        Creator::create([
            'user_id' => $user->id,
            'username' => 'demo',
            'display_name' => 'Demo Creator',
        ]);

        // Bad password
        $this->postJson('/api/login', [
            'email' => 'demo@example.test',
            'password' => 'WrongPassword',
            'cf-turnstile-response' => $this->turnstileToken('login'),
        ])->assertUnauthorized();

        // Good password
        $login = $this->postJson('/api/login', [
            'email' => 'demo@example.test',
            'password' => 'Secret123',
            'cf-turnstile-response' => $this->turnstileToken('login'),
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/creator/me')
            ->assertOk()
            ->assertJsonPath('creator.username', 'demo');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // Token revoked in DB
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_expired_sanctum_token_is_rejected(): void
    {
        $user = User::factory()->create();
        Creator::create([
            'user_id' => $user->id,
            'username' => 'expiring',
            'display_name' => 'Expiring Creator',
        ]);

        $token = $user->createToken('old', ['creator:read'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/creator/me')->assertUnauthorized();
    }

    public function test_protected_creator_endpoints_require_authentication(): void
    {
        $this->getJson('/api/creator/me')->assertUnauthorized();
        $this->getJson('/api/creator/donations')->assertUnauthorized();
        $this->getJson('/api/creator/wallet')->assertUnauthorized();
        $this->getJson('/api/creator/payouts')->assertUnauthorized();
        $this->postJson('/api/creator/payouts', [])->assertUnauthorized();
        $this->postJson('/api/creator/overlay/skip')->assertUnauthorized();
        $this->postJson('/api/creator/overlay/replay/1')->assertUnauthorized();
        $this->postJson('/api/creator/overlay/regenerate-token')->assertUnauthorized();
        $this->getJson('/api/admin/payouts')->assertUnauthorized();
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'nobody@example.test',
                'password' => 'WrongPass1',
                'cf-turnstile-response' => $this->turnstileToken('login'),
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => 'nobody@example.test',
            'password' => 'WrongPass1',
            'cf-turnstile-response' => $this->turnstileToken('login'),
        ])->assertTooManyRequests();
    }

    public function test_sanctum_global_expiration_applies_to_tokens_created_without_explicit_expiry(): void
    {
        $user = User::factory()->create();
        Creator::create([
            'user_id' => $user->id,
            'username' => 'global_ttl',
            'display_name' => 'Global TTL',
        ]);

        // Ensure config/sanctum.php expiration is 24 hours (1440 minutes)
        $this->assertSame(1440, (int) config('sanctum.expiration'));

        $token = $user->createToken('direct')->plainTextToken;
        $this->travel(25)->hours();

        $this->withToken($token)->getJson('/api/creator/me')->assertUnauthorized();
    }

    public function test_broadcasting_auth_route_has_throttle_middleware(): void
    {
        $route = collect(app('router')->getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === 'api/broadcasting/auth');

        $this->assertNotNull($route);
        $this->assertContains('throttle:30,1,broadcast_auth', $route->gatherMiddleware());
    }

    public function test_register_username_uniqueness_is_case_insensitive(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Kreator Satu',
            'username' => 'Demo_User',
            'email' => 'satu@gmail.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken('register'),
        ])->assertCreated()
            ->assertJsonPath('creator.username', 'demo_user');

        $this->postJson('/api/register', [
            'name' => 'Kreator Dua',
            'username' => 'DEMO_USER',
            'email' => 'dua@gmail.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken('register'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);

        // Non-@gmail.com email must be rejected
        $this->postJson('/api/register', [
            'name' => 'Non Gmail',
            'username' => 'nongmail_user',
            'email' => 'user@yahoo.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'cf-turnstile-response' => $this->turnstileToken('register'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
